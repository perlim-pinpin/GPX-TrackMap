<?php

/**
 * @package      Perlimpinpin TrackMap
 * @copyright    Copyright (c) 2026 Perlimpin.fr All rights reserved
 * @license      GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Perlimpinpin\Plugin\Content\Gpxtm\Helper;

// Empêche l'accès direct au fichier
\defined('_JEXEC') or die;

/**
 * Convertit KML, KMZ, TCX, TRK, PLT, GeoJSON et GeoPackage en GPX (traces et waypoints).
 * Le moteur de la carte ne lit que du GPX : les autres formats sont convertis à l'envoi (ou à l'affichage).
 * Les erreurs sont signalées par une \RuntimeException dont le message est une clé de langue.
 */
final class Converter
{
	// Extensions convertibles (en plus de .gpx)
	public const EXT = ['kml', 'kmz', 'tcx', 'trk', 'plt', 'wpt', 'geojson', 'json', 'gpkg'];

	// Garde-fous : taille décompressée d'un KMZ, nombre de points et de lignes lues
	private const MAX_UNZIPPED = 30 * 1048576;
	private const MAX_POINTS   = 500000;

	// Version du format produit : un GPX converti par une version plus ancienne est refait automatiquement
	public const CONV_VERSION = 3;

	private int $points = 0;

	/** @var array<int, array{name: string, segs: array}> */
	private array $tracks = [];

	/** @var array<int, array{lat: float, lon: float, ele: ?float, name: string, desc: string}> */
	private array $wpts = [];

	// Vrai si le nom de fichier a une extension convertible
	public static function isConvertible(string $name): bool
	{
		return \in_array(strtolower(pathinfo($name, PATHINFO_EXTENSION)), self::EXT, true);
	}

	// Lit le fichier $path (de format $ext) et renvoie le texte GPX
	public static function toGpx(string $path, string $ext): string
	{
		$c   = new self();
		$ext = strtolower($ext);

		switch ($ext) {
			case 'kml':
				$c->readKml((string) file_get_contents($path));
				break;
			case 'kmz':
				$c->readKml(self::unzipKml($path));
				break;
			case 'tcx':
				$c->readTcx((string) file_get_contents($path));
				break;
			case 'trk':
			case 'plt':
				$c->readTrk((string) file_get_contents($path));
				break;
			case 'wpt':
				$c->readWpt((string) file_get_contents($path));
				break;
			case 'geojson':
			case 'json':
				$c->readGeoJson((string) file_get_contents($path));
				break;
			case 'gpkg':
				$c->readGeoPackage($path);
				break;
			default:
				throw new \RuntimeException('GPXTM_UP_ERR_EXT');
		}

		if (empty($c->tracks) && empty($c->wpts)) {
			throw new \RuntimeException('GPXTM_UP_ERR_EMPTY');
		}

		return $c->buildGpx();
	}

	// ---------- Modèle commun ----------

	private function addPoint(array &$seg, float $lat, float $lon, ?float $ele = null, ?string $time = null): void
	{
		if ($lat < -90 || $lat > 90 || $lon < -180 || $lon > 180 || ++$this->points > self::MAX_POINTS) {
			if ($this->points > self::MAX_POINTS) {
				throw new \RuntimeException('GPXTM_UP_ERR_SIZE');
			}
			return;
		}
		$seg[] = [$lat, $lon, $ele, $time];
	}

	private function addTrack(string $name, array $seg): void
	{
		if (\count($seg) >= 2) {
			$this->tracks[] = ['name' => $name, 'segs' => [$seg]];
		}
	}

	private function addWpt(float $lat, float $lon, ?float $ele, string $name, string $desc): void
	{
		if ($lat >= -90 && $lat <= 90 && $lon >= -180 && $lon <= 180 && \count($this->wpts) < 10000) {
			$this->wpts[] = ['lat' => $lat, 'lon' => $lon, 'ele' => $ele, 'name' => $name, 'desc' => $desc];
		}
	}

	// Texte GPX produit (XMLWriter échappe tout le texte)
	private function buildGpx(): string
	{
		$w = new \XMLWriter();
		$w->openMemory();
		$w->setIndent(true);
		$w->startDocument('1.0', 'UTF-8');
		$w->startElement('gpx');
		$w->writeAttribute('version', '1.1');
		$w->writeAttribute('creator', 'GPX-TrackMap conv' . self::CONV_VERSION);
		$w->writeAttribute('xmlns', 'http://www.topografix.com/GPX/1/1');

		foreach ($this->wpts as $p) {
			$w->startElement('wpt');
			$w->writeAttribute('lat', self::num($p['lat']));
			$w->writeAttribute('lon', self::num($p['lon']));
			if ($p['ele'] !== null) {
				$w->writeElement('ele', self::num($p['ele']));
			}
			if ($p['name'] !== '') {
				$w->writeElement('name', $p['name']);
			}
			if ($p['desc'] !== '') {
				$w->writeElement('desc', $p['desc']);
			}
			$w->endElement();
		}

		foreach ($this->tracks as $t) {
			$w->startElement('trk');
			if ($t['name'] !== '') {
				$w->writeElement('name', $t['name']);
			}
			foreach ($t['segs'] as $seg) {
				$w->startElement('trkseg');
				foreach ($seg as [$lat, $lon, $ele, $time]) {
					$w->startElement('trkpt');
					$w->writeAttribute('lat', self::num($lat));
					$w->writeAttribute('lon', self::num($lon));
					if ($ele !== null) {
						$w->writeElement('ele', self::num($ele));
					}
					if ($time !== null) {
						$w->writeElement('time', $time);
					}
					$w->endElement();
				}
				$w->endElement();
			}
			$w->endElement();
		}

		$w->endElement();

		return $w->outputMemory();
	}

	private static function num(float $v): string
	{
		return rtrim(rtrim(sprintf('%.7F', $v), '0'), '.') ?: '0';
	}

	// Date ISO 8601 au format GPX (UTC), ou null
	private static function isoTime(string $t): ?string
	{
		$t = trim($t);
		if ($t === '' || strtotime($t) === false) {
			return null;
		}

		return gmdate('Y-m-d\TH:i:s\Z', (int) strtotime($t));
	}

	// ---------- KML / KMZ ----------

	// Contenu du fichier .kml d'une archive KMZ (doc.kml de préférence)
	private static function unzipKml(string $path): string
	{
		$zip = new \ZipArchive();
		if ($zip->open($path) !== true) {
			throw new \RuntimeException('GPXTM_UP_ERR_INVALID');
		}

		$found = null;
		for ($i = 0; $i < $zip->numFiles; $i++) {
			$name = (string) $zip->getNameIndex($i);
			if (strtolower(substr($name, -4)) === '.kml' && ($found === null || strtolower(basename($name)) === 'doc.kml')) {
				$found = $i;
			}
		}

		$stat = $found !== null ? $zip->statIndex($found) : false;
		if ($stat === false || $stat['size'] > self::MAX_UNZIPPED) {
			$zip->close();
			throw new \RuntimeException($stat === false ? 'GPXTM_UP_ERR_INVALID' : 'GPXTM_UP_ERR_SIZE');
		}

		$data = (string) $zip->getFromIndex($found);
		$zip->close();

		return $data;
	}

	private function xml(string $text): \SimpleXMLElement
	{
		// Les déclarations d'entités n'ont pas leur place dans ces fichiers
		if ($text === '' || stripos($text, '<!ENTITY') !== false) {
			throw new \RuntimeException('GPXTM_UP_ERR_INVALID');
		}

		$previous = libxml_use_internal_errors(true);
		$xml      = simplexml_load_string($text, 'SimpleXMLElement', LIBXML_NONET);
		libxml_clear_errors();
		libxml_use_internal_errors($previous);

		if ($xml === false) {
			throw new \RuntimeException('GPXTM_UP_ERR_INVALID');
		}

		return $xml;
	}

	// Liste de coordonnées KML « lon,lat[,alt] » séparées par des espaces
	private function kmlLine(string $coords): array
	{
		$seg = [];
		foreach (preg_split('/\s+/', trim($coords)) ?: [] as $c) {
			$p = explode(',', $c);
			if (\count($p) >= 2 && is_numeric($p[0]) && is_numeric($p[1])) {
				$this->addPoint($seg, (float) $p[1], (float) $p[0], isset($p[2]) && is_numeric($p[2]) ? (float) $p[2] : null);
			}
		}

		return $seg;
	}

	private function readKml(string $text): void
	{
		$xml = $this->xml($text);
		$ln  = static fn (string $n): string => './/*[local-name()="' . $n . '"]';
		$pts = [];

		foreach ($xml->xpath($ln('Placemark')) ?: [] as $pm) {
			$name = trim((string) (($pm->xpath('./*[local-name()="name"]') ?: [''])[0]));
			$desc = trim(strip_tags((string) (($pm->xpath('./*[local-name()="description"]') ?: [''])[0])));

			foreach ($pm->xpath($ln('LineString') . '/*[local-name()="coordinates"]') ?: [] as $c) {
				$this->addTrack($name, $this->kmlLine((string) $c));
			}

			// Trace horodatée (extension Google gx:Track) : éléments « when » puis « coord » (lon lat alt séparés par des espaces)
			foreach ($pm->xpath($ln('Track')) ?: [] as $tr) {
				$when = [];
				foreach ($tr->xpath('./*[local-name()="when"]') ?: [] as $w) {
					$when[] = self::isoTime((string) $w);
				}
				$seg = [];
				foreach ($tr->xpath('./*[local-name()="coord"]') ?: [] as $i => $c) {
					$p = preg_split('/\s+/', trim((string) $c)) ?: [];
					if (\count($p) >= 2 && is_numeric($p[0]) && is_numeric($p[1])) {
						$this->addPoint($seg, (float) $p[1], (float) $p[0], isset($p[2]) && is_numeric($p[2]) ? (float) $p[2] : null, $when[$i] ?? null);
					}
				}
				$this->addTrack($name, $seg);
			}

			foreach ($pm->xpath($ln('Point') . '/*[local-name()="coordinates"]') ?: [] as $c) {
				$p = explode(',', trim((string) $c));
				if (\count($p) >= 2 && is_numeric($p[0]) && is_numeric($p[1])) {
					$pts[] = [(float) $p[1], (float) $p[0], isset($p[2]) && is_numeric($p[2]) ? (float) $p[2] : null, $name, $desc];
				}
			}
		}

		// Beaucoup de Point : ce sont les points enregistrés de la trace (export Garmin), pas des repères.
		// Sans autre trace, on les relie en une trace ; sinon on les ignore. Peu de Point : de vrais repères.
		if (\count($pts) > 25) {
			if (empty($this->tracks)) {
				$seg = [];
				foreach ($pts as [$lat, $lon, $ele]) {
					$this->addPoint($seg, $lat, $lon, $ele);
				}
				$this->addTrack('', $seg);
			}
		} else {
			foreach ($pts as [$lat, $lon, $ele, $n, $d]) {
				// repère sans nom mais avec une courte description (export Géoportail) : la description sert d'intitulé
				if ($n === '' && $d !== '' && mb_strlen($d) <= 80 && strpos($d, "\n") === false) {
					$n = $d;
				}
				$this->addWpt($lat, $lon, $ele, $n, $d);
			}
		}
	}

	// ---------- TCX (Garmin Training Center) ----------

	// Point GPS d'un Trackpoint ou CoursePoint TCX : [lat, lon, alt, heure] ou null (point sans GPS)
	private static function tcxPoint(\SimpleXMLElement $e): ?array
	{
		$v = static fn (\SimpleXMLElement $x, string $n): string => trim((string) (($x->xpath('.//*[local-name()="' . $n . '"]') ?: [''])[0]));

		$lat = $v($e, 'LatitudeDegrees');
		$lon = $v($e, 'LongitudeDegrees');
		if (!is_numeric($lat) || !is_numeric($lon)) {
			return null;
		}
		$alt = $v($e, 'AltitudeMeters');

		return [(float) $lat, (float) $lon, is_numeric($alt) ? (float) $alt : null, self::isoTime($v($e, 'Time'))];
	}

	private function tcxSegment(\SimpleXMLElement $track): array
	{
		$seg = [];
		foreach ($track->xpath('./*[local-name()="Trackpoint"]') ?: [] as $tp) {
			$p = self::tcxPoint($tp);
			if ($p !== null) {
				$this->addPoint($seg, $p[0], $p[1], $p[2], $p[3]);
			}
		}

		return $seg;
	}

	private function readTcx(string $text): void
	{
		$xml = $this->xml($text);
		$ln  = static fn (string $n): string => './/*[local-name()="' . $n . '"]';
		$val = static fn (\SimpleXMLElement $e, string $n): string => trim((string) (($e->xpath('./*[local-name()="' . $n . '"]') ?: [''])[0]));

		// Activités : chaque « Track » (un par tour ou par pause) devient un segment d'une même trace
		foreach ($xml->xpath($ln('Activity')) ?: [] as $act) {
			$segs = [];
			foreach ($act->xpath($ln('Track')) ?: [] as $tr) {
				$seg = $this->tcxSegment($tr);
				if (\count($seg) >= 2) {
					$segs[] = $seg;
				}
			}
			if ($segs) {
				$this->tracks[] = ['name' => $val($act, 'Id'), 'segs' => $segs];
			}
		}

		// Parcours (Courses) : trace puis points de passage nommés
		foreach ($xml->xpath($ln('Course')) ?: [] as $course) {
			$seg = [];
			foreach ($course->xpath('./*[local-name()="Track"]') ?: [] as $tr) {
				array_push($seg, ...$this->tcxSegment($tr));
			}
			$this->addTrack($val($course, 'Name'), $seg);

			foreach ($course->xpath('./*[local-name()="CoursePoint"]') ?: [] as $cp) {
				$p = self::tcxPoint($cp);
				if ($p !== null) {
					$this->addWpt($p[0], $p[1], $p[2], $val($cp, 'Name'), $val($cp, 'Notes'));
				}
			}
		}
	}

	// ---------- TRK / PLT : le contenu décide du format (l'extension .trk est utilisée par plusieurs appareils) ----------

	// Fichier de waypoints .wpt : CompeGPS (« W  nom A 43.40ºN 2.91ºE date heure altitude ») ou OziExplorer (CSV)
	private function readWpt(string $text): void
	{
		if (strncmp($text, \chr(239) . \chr(187) . \chr(191), 3) === 0) {
			$text = substr($text, 3);
		} elseif (strncmp($text, \chr(255) . \chr(254), 2) === 0 || strncmp($text, \chr(254) . \chr(255), 2) === 0) {
			$text = (string) mb_convert_encoding($text, 'UTF-8', 'UTF-16');
		}

		// fichier en ANSI (le signe degré est alors un seul octet) : converti en UTF-8
		if (!mb_check_encoding($text, 'UTF-8')) {
			$text = (string) mb_convert_encoding($text, 'UTF-8', 'Windows-1252');
		}

		$lines = preg_split('/\r\n|\r|\n/', $text) ?: [];

		if (isset($lines[0]) && stripos($lines[0], 'OziExplorer Waypoint') !== false) {
			// OziExplorer : 4 lignes d'en-tête, puis numéro, nom, latitude, longitude, date, symbole, ..., commentaire (10), ..., altitude en pieds (14)
			foreach (\array_slice($lines, 4) as $line) {
				$f = str_getcsv($line, ',', '"', '');
				if (\count($f) < 4 || !is_numeric($f[2]) || !is_numeric($f[3])) {
					continue;
				}
				$ele = (isset($f[14]) && is_numeric($f[14]) && (float) $f[14] > -700) ? round((float) $f[14] * 0.3048, 1) : null;
				$this->addWpt((float) $f[2], (float) $f[3], $ele, trim($f[1]), trim($f[10] ?? ''));
			}
			return;
		}

		foreach ($lines as $line) {
			if (!preg_match('/^W\s+(.+?)\s+[A-Za-z]\s+(-?[0-9.]+)[^\sNS0-9]{0,4}\s*([NS])\s+(-?[0-9.]+)[^\sEW0-9]{0,4}\s*([EW])(?:\s+(.*))?$/u', $line, $m)) {
				continue;
			}
			$lat = (float) $m[2] * ($m[3] === 'S' ? -1 : 1);
			$lon = (float) $m[4] * ($m[5] === 'W' ? -1 : 1);
			$rest = preg_split('/\s+/', trim($m[6] ?? '')) ?: [];
			// date, heure, altitude
			$ele = (isset($rest[2]) && is_numeric($rest[2]) && (float) $rest[2] > -9000 && (float) $rest[2] < 100000) ? round((float) $rest[2], 1) : null;
			$this->addWpt($lat, $lon, $ele, trim(str_replace('_', ' ', $m[1])), '');
		}
	}

	private function readTrk(string $text): void
	{
		// Encodages courants : BOM UTF-8 retiré, UTF-16 converti
		if (strncmp($text, \chr(239) . \chr(187) . \chr(191), 3) === 0) {
			$text = substr($text, 3);
		} elseif (strncmp($text, \chr(255) . \chr(254), 2) === 0 || strncmp($text, \chr(254) . \chr(255), 2) === 0) {
			$text = (string) mb_convert_encoding($text, 'UTF-8', 'UTF-16');
		}

		$head = ltrim(substr($text, 0, 2000));

		if ($head !== '' && ($head[0] === '<' || stripos($head, '<gpx') !== false)) {
			// Fichier XML : GPX, KML ou TCX portant une autre extension
			if (stripos($head, '<gpx') !== false) {
				$this->readGpxXml($text);
			} elseif (stripos($head, '<kml') !== false) {
				$this->readKml($text);
			} elseif (stripos($head, 'TrainingCenterDatabase') !== false) {
				$this->readTcx($text);
			} else {
				throw new \RuntimeException('GPXTM_UP_ERR_INVALID');
			}
		} elseif ($head !== '' && ($head[0] === '{' || $head[0] === '[')) {
			$this->readGeoJson($text);
		} elseif (stripos($head, 'OziExplorer') === 0) {
			$this->readPlt($text);
		} elseif (strpos($text, '$PMGNTRK') !== false) {
			$this->readMagellan($text);
		} elseif (preg_match('/^T\s+[AV]\s+[\d.]+\D{1,4}[NS]\s/m', $text)) {
			$this->readGarminText($text);
		} else {
			throw new \RuntimeException('GPXTM_UP_ERR_INVALID');
		}
	}

	// GPX déjà valide : traces, routes et waypoints repris
	private function readGpxXml(string $text): void
	{
		$xml = $this->xml($text);
		$ln  = static fn (string $n): string => './/*[local-name()="' . $n . '"]';
		$v   = static fn (\SimpleXMLElement $e, string $n): string => trim((string) (($e->xpath('./*[local-name()="' . $n . '"]') ?: [''])[0]));

		foreach ($xml->xpath($ln('trk')) ?: [] as $trk) {
			$segs = [];
			foreach ($trk->xpath('./*[local-name()="trkseg"]') ?: [] as $sg) {
				$seg = [];
				foreach ($sg->xpath('./*[local-name()="trkpt"]') ?: [] as $pt) {
					$ele = $v($pt, 'ele');
					$this->addPoint($seg, (float) $pt['lat'], (float) $pt['lon'], is_numeric($ele) ? (float) $ele : null, self::isoTime($v($pt, 'time')));
				}
				if (\count($seg) >= 2) {
					$segs[] = $seg;
				}
			}
			if ($segs) {
				$this->tracks[] = ['name' => $v($trk, 'name'), 'segs' => $segs];
			}
		}

		foreach ($xml->xpath($ln('rte')) ?: [] as $rte) {
			$seg = [];
			foreach ($rte->xpath('./*[local-name()="rtept"]') ?: [] as $pt) {
				$this->addPoint($seg, (float) $pt['lat'], (float) $pt['lon']);
			}
			$this->addTrack($v($rte, 'name'), $seg);
		}

		foreach ($xml->xpath($ln('wpt')) ?: [] as $pt) {
			$ele = $v($pt, 'ele');
			$this->addWpt((float) $pt['lat'], (float) $pt['lon'], is_numeric($ele) ? (float) $ele : null, $v($pt, 'name'), $v($pt, 'desc'));
		}
	}

	// OziExplorer .plt : 6 lignes d'en-tête puis « lat, lon, code, altitude (pieds), jours, date, heure »
	private function readPlt(string $text): void
	{
		$lines = preg_split('/\r\n|\r|\n/', $text) ?: [];
		$seg   = [];

		foreach (\array_slice($lines, 6) as $l) {
			$f = array_map('trim', explode(',', $l));
			if (\count($f) < 2 || !is_numeric($f[0]) || !is_numeric($f[1])) {
				continue;
			}
			$ele  = isset($f[3]) && is_numeric($f[3]) && (float) $f[3] > -777 ? (float) $f[3] * 0.3048 : null;
			$time = isset($f[4]) && is_numeric($f[4]) ? gmdate('Y-m-d\TH:i:s\Z', (int) round(((float) $f[4] - 25569) * 86400)) : null;
			$this->addPoint($seg, (float) $f[0], (float) $f[1], $ele, $time);
		}

		$this->addTrack(trim($lines[3] ?? '') !== '' ? '' : '', $seg);
	}

	// Magellan : lignes « $PMGNTRK,ddmm.mmm,N,dddmm.mmm,E,altitude,M,hhmmss.ss,A,nom,ddmmyy*xx »
	private function readMagellan(string $text): void
	{
		$seg  = [];
		$name = '';

		foreach (preg_split('/\r\n|\r|\n/', $text) ?: [] as $l) {
			if (strpos($l, '$PMGNTRK') !== 0) {
				continue;
			}
			$f = explode(',', (string) preg_replace('/\*[0-9A-Fa-f]{2}\s*$/', '', trim($l)));
			if (\count($f) < 5 || !is_numeric($f[1]) || !is_numeric($f[3])) {
				continue;
			}
			$lat = self::nmeaDeg((float) $f[1], 2) * (strtoupper($f[2]) === 'S' ? -1 : 1);
			$lon = self::nmeaDeg((float) $f[3], 3) * (strtoupper($f[4]) === 'W' ? -1 : 1);
			$ele = isset($f[5]) && is_numeric($f[5]) ? (float) $f[5] * (strtoupper($f[6] ?? 'M') === 'F' ? 0.3048 : 1) : null;
			$this->addPoint($seg, $lat, $lon, $ele);
			$name = $name !== '' ? $name : trim($f[9] ?? '');
		}

		$this->addTrack($name, $seg);
	}

	// Export texte Garmin (.trk) : « T  A 43.5846ºN 3.4157ºE 06-DEC-26 08:14:01.000 s 126.6 … » ; une ligne « n » ou un point « V » ouvre un nouveau segment
	private function readGarminText(string $text): void
	{
		$months = ['JAN' => 1, 'FEB' => 2, 'MAR' => 3, 'APR' => 4, 'MAY' => 5, 'JUN' => 6, 'JUL' => 7, 'AUG' => 8, 'SEP' => 9, 'OCT' => 10, 'NOV' => 11, 'DEC' => 12];
		$segs   = [];
		$seg    = [];

		foreach (preg_split('/\r\n|\r|\n/', $text) ?: [] as $l) {
			if (preg_match('/^T\s+([AV])\s+([\d.]+)\D{1,4}([NS])\s+([\d.]+)\D{1,4}([EW])\s+(?:(\d\d)-([A-Za-z]{3})-(\d\d)\s+(\d\d:\d\d:\d\d)(?:\.\d+)?\s+\S+\s+)?(-?[\d.]+)?/', $l, $m)) {
				if ($m[1] === 'V' && \count($seg) >= 2) {
					$segs[] = $seg;
					$seg    = [];
				}
				$lat  = (float) $m[2] * ($m[3] === 'S' ? -1 : 1);
				$lon  = (float) $m[4] * ($m[5] === 'W' ? -1 : 1);
				$ele  = isset($m[10]) && is_numeric($m[10]) && (float) $m[10] > -1000 ? (float) $m[10] : null;
				$time = null;
				if (!empty($m[6]) && isset($months[strtoupper($m[7])])) {
					$time = sprintf('20%02d-%02d-%02dT%sZ', (int) $m[8], $months[strtoupper($m[7])], (int) $m[6], $m[9]);
				}
				$this->addPoint($seg, $lat, $lon, $ele, $time);
			}
		}

		if (\count($seg) >= 2) {
			$segs[] = $seg;
		}
		if ($segs) {
			$this->tracks[] = ['name' => '', 'segs' => $segs];
		}
	}

	// Degrés décimaux depuis le format NMEA (ddmm.mmm ou dddmm.mmm)
	private static function nmeaDeg(float $v, int $degDigits): float
	{
		$div = 10 ** 2;
		$deg = floor($v / $div);

		return $deg + ($v - $deg * $div) / 60;
	}

	// ---------- GeoJSON ----------

	private function readGeoJson(string $text): void
	{
		$data = json_decode($text, true);

		if (!\is_array($data)) {
			throw new \RuntimeException('GPXTM_UP_ERR_INVALID');
		}

		$this->geoJsonNode($data, [], 0);
	}

	private function geoJsonNode(array $node, array $props, int $depth): void
	{
		if ($depth > 8) {
			return;
		}

		switch ($node['type'] ?? '') {
			case 'FeatureCollection':
				foreach ((array) ($node['features'] ?? []) as $f) {
					if (\is_array($f)) {
						$this->geoJsonNode($f, [], $depth + 1);
					}
				}
				break;
			case 'Feature':
				if (\is_array($node['geometry'] ?? null)) {
					$this->geoJsonNode($node['geometry'], (array) ($node['properties'] ?? []), $depth + 1);
				}
				break;
			case 'GeometryCollection':
				foreach ((array) ($node['geometries'] ?? []) as $g) {
					if (\is_array($g)) {
						$this->geoJsonNode($g, $props, $depth + 1);
					}
				}
				break;
			case 'LineString':
				$this->geoJsonLine((array) ($node['coordinates'] ?? []), $props);
				break;
			case 'MultiLineString':
				foreach ((array) ($node['coordinates'] ?? []) as $line) {
					$this->geoJsonLine((array) $line, $props);
				}
				break;
			case 'Point':
				$this->geoJsonPoint((array) ($node['coordinates'] ?? []), $props);
				break;
			case 'MultiPoint':
				foreach ((array) ($node['coordinates'] ?? []) as $pt) {
					$this->geoJsonPoint((array) $pt, $props);
				}
				break;
		}
	}

	private static function propName(array $props): string
	{
		foreach (['name', 'Name', 'NAME', 'title'] as $k) {
			if (isset($props[$k]) && \is_scalar($props[$k])) {
				return trim((string) $props[$k]);
			}
		}

		return '';
	}

	private function geoJsonLine(array $coords, array $props): void
	{
		$times = (array) ($props['coordinateProperties']['times'] ?? []);
		$seg   = [];

		foreach ($coords as $i => $c) {
			if (\is_array($c) && isset($c[0], $c[1]) && is_numeric($c[0]) && is_numeric($c[1])) {
				$this->addPoint($seg, (float) $c[1], (float) $c[0], isset($c[2]) && is_numeric($c[2]) ? (float) $c[2] : null, isset($times[$i]) && \is_string($times[$i]) ? self::isoTime($times[$i]) : null);
			}
		}

		$this->addTrack(self::propName($props), $seg);
	}

	private function geoJsonPoint(array $c, array $props): void
	{
		if (isset($c[0], $c[1]) && is_numeric($c[0]) && is_numeric($c[1])) {
			$desc = isset($props['description']) && \is_scalar($props['description']) ? trim(strip_tags((string) $props['description'])) : '';
			$this->addWpt((float) $c[1], (float) $c[0], isset($c[2]) && is_numeric($c[2]) ? (float) $c[2] : null, self::propName($props), $desc);
		}
	}

	// ---------- GeoPackage (SQLite + géométries WKB) ----------

	private function readGeoPackage(string $path): void
	{
		if (!\extension_loaded('pdo_sqlite')) {
			throw new \RuntimeException('GPXTM_UP_ERR_GPKG');
		}

		$head = (string) file_get_contents($path, false, null, 0, 16);
		if (strncmp($head, "SQLite format 3\0", 16) !== 0) {
			throw new \RuntimeException('GPXTM_UP_ERR_INVALID');
		}

		try {
			$db = new \PDO('sqlite:' . $path, null, null, [\PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION]);
			$db->exec('PRAGMA query_only = 1');
			$db->exec('PRAGMA trusted_schema = 0'); // un fichier envoyé n'est pas fiable : pas de fonctions ni de déclencheurs de son schéma
			$cols = $db->query('SELECT table_name, column_name FROM gpkg_geometry_columns')->fetchAll(\PDO::FETCH_NUM);

			foreach ($cols as [$table, $geomCol]) {
				// Noms de table et de colonne issus du fichier : on les protège avant de les utiliser dans la requête
				$q    = static fn (string $id): string => '"' . str_replace('"', '""', $id) . '"';
				$info = $db->query('PRAGMA table_info(' . $q((string) $table) . ')')->fetchAll(\PDO::FETCH_ASSOC);
				$nameCol = '';
				foreach ($info as $col) {
					if (\in_array(strtolower((string) $col['name']), ['name', 'title', 'nom'], true)) {
						$nameCol = (string) $col['name'];
						break;
					}
				}

				$sql = 'SELECT ' . $q((string) $geomCol) . ($nameCol !== '' ? ', ' . $q($nameCol) : ", ''") . ' FROM ' . $q((string) $table) . ' LIMIT 100000';

				foreach ($db->query($sql)->fetchAll(\PDO::FETCH_NUM) as [$blob, $name]) {
					if (\is_string($blob)) {
						$this->gpkgGeometry($blob, trim((string) $name));
					}
				}
			}
		} catch (\PDOException $e) {
			throw new \RuntimeException('GPXTM_UP_ERR_INVALID');
		}
	}

	// En-tête GeoPackage (« GP », version, drapeaux, SRS, enveloppe) puis géométrie WKB
	private function gpkgGeometry(string $blob, string $name): void
	{
		if (\strlen($blob) < 8 || substr($blob, 0, 2) !== 'GP') {
			return;
		}

		$flags = \ord($blob[3]);
		if ($flags & 0x10) {
			return; // géométrie vide
		}

		$le    = (bool) ($flags & 1);
		$srs   = self::uint32($blob, 4, $le);
		$srs   = $srs >= 2147483648 ? $srs - 4294967296 : $srs;
		$env   = [0, 32, 48, 48, 64][($flags >> 1) & 7] ?? 0;

		// Seul le WGS 84 (EPSG:4326) est repris tel quel ; un autre système demanderait une reprojection
		if (!\in_array($srs, [4326, 0, -1], true)) {
			throw new \RuntimeException('GPXTM_UP_ERR_SRS');
		}

		$off = 8 + $env;
		$this->wkb($blob, $off, $name, 0);
	}

	// Entier 32 bits non signé lu octet par octet (petit ou grand boutiste)
	private static function uint32(string $b, int $o, bool $le): int
	{
		$v = 0;
		for ($i = 0; $i < 4; $i++) {
			$byte = \ord($b[$o + ($le ? 3 - $i : $i)] ?? "\0");
			$v    = ($v << 8) | $byte;
		}

		return $v;
	}

	// Nombre à virgule 64 bits (IEEE 754) décodé à la main : signe, exposant (11 bits) et mantisse (52 bits)
	private static function float64(string $b, int $o, bool $le): float
	{
		$hi = self::uint32($b, $le ? $o + 4 : $o, $le);
		$lo = self::uint32($b, $le ? $o : $o + 4, $le);
		$e  = ($hi >> 20) & 0x7FF;

		if ($e === 2047) {
			return 0.0; // infini ou « pas un nombre » : ignoré
		}

		$m = ($hi & 0xFFFFF) * 4294967296.0 + $lo;
		$v = $e === 0 ? $m * (2.0 ** -1074) : (1.0 + $m / 4503599627370496.0) * (2.0 ** ($e - 1023));

		return ($hi >> 31) ? -$v : $v;
	}

	// Lecture récursive d'une géométrie WKB (point, ligne, multi-géométries ; les polygones sont lus puis ignorés)
	private function wkb(string $b, int &$o, string $name, int $depth): void
	{
		if ($depth > 6 || $o + 5 > \strlen($b)) {
			return;
		}

		$le = \ord($b[$o]) === 1;
		$t  = self::uint32($b, $o + 1, $le);
		$o += 5;

		$z = false;
		$m = false;
		if ($t & 0x80000000) {
			$z = true;
		}
		if ($t & 0x40000000) {
			$m = true;
		}
		$t &= 0x0FFFFFFF;
		if ($t >= 1000) {
			$z = $z || \in_array(intdiv($t, 1000), [1, 3], true);
			$m = $m || \in_array(intdiv($t, 1000), [2, 3], true);
			$t %= 1000;
		}
		$n = 2 + ($z ? 1 : 0) + ($m ? 1 : 0);

		$point = function () use ($b, &$o, $le, $n, $z): ?array {
			if ($o + 8 * $n > \strlen($b)) {
				$o = \strlen($b);
				return null;
			}
			$v = [];
			for ($k = 0; $k < $n; $k++) {
				$v[] = self::float64($b, $o + 8 * $k, $le);
			}
			$o += 8 * $n;

			return [$v[1], $v[0], $z ? $v[2] : null];
		};
		$count = function () use ($b, &$o, $le): int {
			$c  = $o + 4 <= \strlen($b) ? self::uint32($b, $o, $le) : 0;
			$o += 4;

			return (int) min($c, self::MAX_POINTS);
		};

		switch ($t) {
			case 1:
				$p = $point();
				if ($p !== null) {
					$this->addWpt($p[0], $p[1], $p[2], $name, '');
				}
				break;
			case 2:
				$seg = [];
				for ($i = $count(); $i > 0 && $o < \strlen($b); $i--) {
					$p = $point();
					if ($p !== null) {
						$this->addPoint($seg, $p[0], $p[1], $p[2]);
					}
				}
				$this->addTrack($name, $seg);
				break;
			case 3: // polygone : anneaux lus pour avancer, non conservés
				for ($r = $count(); $r > 0 && $o < \strlen($b); $r--) {
					$o += 8 * $n * $count();
				}
				break;
			case 4:
			case 5:
			case 6:
			case 7:
				for ($i = $count(); $i > 0 && $o < \strlen($b); $i--) {
					$this->wkb($b, $o, $name, $depth + 1);
				}
				break;
		}
	}
}
