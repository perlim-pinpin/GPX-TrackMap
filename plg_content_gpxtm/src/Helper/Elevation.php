<?php

/**
 * @package      Perlimpinpin TrackMap
 * @copyright    Copyright (c) 2026 Perlimpin.fr All rights reserved
 * @license      GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Perlimpinpin\Plugin\Content\Gpxtm\Helper;

// Empêche l'accès direct au fichier
\defined('_JEXEC') or die;

use Joomla\Http\HttpFactory;

/**
 * Altitudes du terrain (IGN) pour la correction facultative « eleign ».
 *
 * Les altitudes sont demandées UNE SEULE FOIS par le serveur du site au service d'altimétrie de l'IGN, puis rangées
 * dans un fichier « fichier.gpx.ign.json ». Ce fichier est placé dans un dossier « ign » créé dans le dossier racine des
 * fichiers GPX (réglage « gpxpath », par exemple /images/gpxtracks/), puis le chemin de l'appel est suivi :
 * pour l'appel « 2026/fichier.gpx », le fichier est « ign/2026/fichier.gpx.ign.json » (sous-dossier 2026 créé au besoin) ;
 * pour « fichier.gpx » seul, « ign/fichier.gpx.ign.json ». Les affichages suivants (et tous les visiteurs) relisent ce
 * fichier : ni le serveur ni le visiteur n'interrogent plus l'IGN. Le fichier est refait seulement si le fichier GPX
 * change. Supprimer le fichier .ign.json force un nouveau calcul.
 */
final class Elevation
{
	public const SUFFIX   = '.ign.json';
	public const FOLDER   = 'ign';
	private const URL      = 'https://data.geopf.fr/altimetrie/1.0/calcul/alti/rest/elevation.json';
	private const RESOURCE = 'ign_rge_alti_wld';
	private const RETRY    = 3600;  // secondes avant de réessayer après un échec
	private const MAXTIME  = 25;    // secondes au plus pour tout le calcul

	/** Cause du dernier échec de ensure() : NOFILE, MKDIR, NOTWRITABLE, NOTRACK, HTTP, RETRY (vide si tout va bien) */
	public static string $reason = '';

	/** Détail de la cause (code HTTP, message d'erreur, chemin, minutes avant le prochain essai) */
	public static string $detail = '';

	/**
	 * Chemin du fichier d'altitudes (relatif au dossier racine des fichiers GPX) pour un fichier appelé « 2026/fichier.gpx » :
	 * « ign/2026/fichier.gpx.ign.json ». Même règle dans le moteur JavaScript.
	 */
	public static function cacheRelative(string $call): string
	{
		$parts = array_values(array_filter(explode('/', str_replace('\\', '/', $call)), static fn ($p) => $p !== '' && $p !== '.' && $p !== '..'));

		return self::FOLDER . '/' . ($parts ? implode('/', $parts) : 'trace.gpx') . self::SUFFIX;
	}

	/**
	 * S'assure que le fichier d'altitudes existe et correspond au fichier GPX.
	 *
	 * @param   string  $gpxFile    Chemin complet du fichier GPX
	 * @param   string  $cacheFile  Chemin complet du fichier d'altitudes (voir cacheRelative)
	 *
	 * @return  boolean  true si les altitudes du terrain sont disponibles
	 */
	public static function ensure(string $gpxFile, string $cacheFile): bool
	{
		self::$reason = '';
		self::$detail = '';

		if (!is_file($gpxFile)) {
			return self::fail('NOFILE', $gpxFile);
		}

		$cache = $cacheFile;
		$sig   = (string) filemtime($gpxFile) . '-' . (string) filesize($gpxFile);

		if (is_file($cache)) {
			$data = json_decode((string) file_get_contents($cache), true);

			if (\is_array($data) && ($data['sig'] ?? '') === $sig) {
				if (isset($data['tracks'])) {
					return true;
				}

				// Échec récent : on ne réessaie pas à chaque affichage de la page
				if (isset($data['fail']) && time() - (int) $data['fail'] < self::RETRY) {
					return self::fail('RETRY', (string) ceil((self::RETRY - (time() - (int) $data['fail'])) / 60) . ' min ; ' . (string) ($data['reason'] ?? '') . ' ' . (string) ($data['detail'] ?? ''));
				}
			}
		}

		// Dossier « ign » et sous-dossiers de l'appel créés au besoin
		$cacheDir = \dirname($cache);

		if (!is_dir($cacheDir) && !@mkdir($cacheDir, 0755, true) && !is_dir($cacheDir)) {
			return self::fail('MKDIR', $cacheDir);
		}

		if (!is_writable($cacheDir)) {
			return self::fail('NOTWRITABLE', $cacheDir);
		}

		$tracks = self::readTracks($gpxFile);

		if ($tracks === []) {
			return self::fail('NOTRACK', $gpxFile);
		}

		$deadline = microtime(true) + self::MAXTIME;
		$result   = [];

		foreach ($tracks as $pts) {
			$z = self::trackElevations($pts, $deadline);

			if ($z === null) {
				@file_put_contents($cache, json_encode(['v' => 1, 'sig' => $sig, 'fail' => time(), 'reason' => 'HTTP', 'detail' => self::$detail]), LOCK_EX);

				return self::fail('HTTP', self::$detail);
			}

			$result[] = $z;
		}

		if (!@file_put_contents($cache, json_encode(['v' => 1, 'sig' => $sig, 'tracks' => $result]), LOCK_EX)) {
			return self::fail('NOTWRITABLE', $cache);
		}

		return true;
	}

	// Mémorise la cause d'un échec (affichée aux administrateurs) et renvoie false
	private static function fail(string $reason, string $detail): bool
	{
		self::$reason = $reason;
		self::$detail = $detail;

		return false;
	}

	/**
	 * Points de chaque trace (même règles que le moteur JavaScript : points valides, traces de 2 points ou plus).
	 *
	 * @return  array  Liste de traces ; chaque trace est une liste de [lat, lon]
	 */
	private static function readTracks(string $gpxFile): array
	{
		// Les déclarations d'entités n'ont pas leur place dans un fichier GPX
		if (stripos((string) @file_get_contents($gpxFile), '<!ENTITY') !== false) {
			return [];
		}

		$xml = @simplexml_load_file($gpxFile, 'SimpleXMLElement', LIBXML_NONET | LIBXML_NOCDATA);

		if ($xml === false) {
			return [];
		}

		$tracks = [];

		foreach ((array) $xml->xpath("//*[local-name()='trk']") as $trk) {
			$pts = [];

			foreach ((array) $trk->xpath(".//*[local-name()='trkpt']") as $p) {
				$lat = (string) $p['lat'];
				$lon = (string) $p['lon'];

				if (is_numeric($lat) && is_numeric($lon)) {
					$pts[] = [(float) $lat, (float) $lon];
				}
			}

			if (\count($pts) > 1) {
				$tracks[] = $pts;
			}
		}

		return $tracks;
	}

	// Distance en km entre deux points
	private static function haversine(array $a, array $b): float
	{
		$dLat = deg2rad($b[0] - $a[0]);
		$dLon = deg2rad($b[1] - $a[1]);
		$h    = sin($dLat / 2) ** 2 + cos(deg2rad($a[0])) * cos(deg2rad($b[0])) * sin($dLon / 2) ** 2;

		return 12742 * asin(min(1.0, sqrt($h)));
	}

	/**
	 * Altitudes du terrain pour tous les points d'une trace : le service est interrogé pour des points échantillonnés
	 * (au moins tous les 30 m, 700 au plus), les autres points sont interpolés.
	 *
	 * @return  array|null  Une altitude par point, ou null en cas d'échec
	 */
	private static function trackElevations(array $pts, float $deadline): ?array
	{
		$n     = \count($pts);
		$x     = [0.0];

		for ($i = 1; $i < $n; $i++) {
			$x[$i] = $x[$i - 1] + self::haversine($pts[$i - 1], $pts[$i]);
		}

		$step = max(0.03, $x[$n - 1] / 700);
		$idx  = [0];
		$last = 0.0;

		for ($i = 1; $i < $n - 1; $i++) {
			if ($x[$i] - $last >= $step) {
				$idx[] = $i;
				$last  = $x[$i];
			}
		}

		$idx[] = $n - 1;
		$z     = [];

		foreach (array_chunk($idx, 200) as $batch) {
			if (microtime(true) > $deadline) {
				self::$detail = 'timeout';

				return null;
			}

			$lon = implode(',', array_map(static fn ($k) => number_format($pts[$k][1], 6, '.', ''), $batch));
			$lat = implode(',', array_map(static fn ($k) => number_format($pts[$k][0], 6, '.', ''), $batch));
			$url = self::URL . '?lon=' . rawurlencode($lon) . '&lat=' . rawurlencode($lat)
				. '&resource=' . self::RESOURCE . '&delimiter=' . rawurlencode(',') . '&zonly=true';

			try {
				$http     = (new HttpFactory())->getHttp(['timeout' => 10]);
				$response = $http->get($url, [], 10);

				if ($response->getStatusCode() !== 200) {
					self::$detail = 'HTTP ' . $response->getStatusCode();

					return null;
				}

				$json = json_decode((string) $response->getBody(), true);
			} catch (\Throwable $e) {
				self::$detail = substr($e->getMessage(), 0, 160);

				return null;
			}

			$list = \is_array($json) ? ($json['elevations'] ?? null) : null;

			if (!\is_array($list) || \count($list) !== \count($batch)) {
				self::$detail = 'réponse inattendue';

				return null;
			}

			foreach ($list as $v) {
				$h   = \is_array($v) ? ($v['z'] ?? null) : $v;
				$z[] = is_numeric($h) && $h > -1000 ? (float) $h : null;
			}

			// L'IGN accepte 5 requêtes par seconde au plus
			usleep(250000);
		}

		$known = [];

		foreach ($z as $k => $h) {
			if ($h !== null) {
				$known[] = $k;
			}
		}

		if (\count($known) < 2) {
			self::$detail = 'altitudes absentes de la réponse';

			return null;
		}

		$out = [];
		$j   = 0;

		for ($i = 0; $i < $n; $i++) {
			while ($j < \count($known) - 2 && $x[$idx[$known[$j + 1]]] < $x[$i]) {
				$j++;
			}

			$a  = $known[$j];
			$b  = $known[$j + 1];
			$xa = $x[$idx[$a]];
			$xb = $x[$idx[$b]];
			$t  = $xb > $xa ? max(0.0, min(1.0, ($x[$i] - $xa) / ($xb - $xa))) : 0.0;

			$out[] = round($z[$a] + ($z[$b] - $z[$a]) * $t, 1);
		}

		return $out;
	}
}
