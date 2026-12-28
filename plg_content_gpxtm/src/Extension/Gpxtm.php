<?php

/**
 * @version      2.40.1
 * @package      Perlimpinpin TrackMap
 * @author       Perlimpinpin - https://www.perlimpinpin.fr
 * @copyright    Copyright (c) 2026 Perlimpin.fr All rights reserved
 * @license      GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Perlimpinpin\Plugin\Content\Gpxtm\Extension;

// Empêche l'accès direct au fichier
\defined('_JEXEC') or die;

use Joomla\CMS\Document\HtmlDocument;
use Joomla\CMS\Event\Content\ContentPrepareEvent;
use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\CMS\Language\LanguageFactoryInterface;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Session\Session;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\CMS\Uri\Uri;
use Joomla\Event\SubscriberInterface;
use Joomla\Filesystem\File;
use Joomla\Filesystem\Folder;
use Joomla\Filesystem\Path;
use Joomla\Registry\Registry;
use Perlimpinpin\Plugin\Content\Gpxtm\Helper\Converter;
use Perlimpinpin\Plugin\Content\Gpxtm\Helper\Elevation;
use Perlimpinpin\Plugin\Content\Gpxtm\Helper\Variables;

final class Gpxtm extends CMSPlugin implements SubscriberInterface
{
	// Nom de la balise par défaut : {trackmap}...{/trackmap} ; l'ancienne balise {gpxtrackmap}...{/gpxtrackmap} reste acceptée (réglage « Accepter aussi »)
	private const TAG_DEFAULT = 'trackmap';
	private const TAG_LEGACY  = 'gpxtrackmap';

	// Noms refusés pour la balise choisie : balises de Joomla et d'autres plugins (la balise de la galerie, par exemple)
	private const TAG_RESERVED = ['gallery', 'up', 'loadmodule', 'loadmoduleid', 'loadposition', 'readmore', 'pagebreak', 'emailcloak', 'field', 'fields', 'sigplus'];

	// Expression régulière pour repérer les balises du plugin (voir buildTagRegex), ses noms et son état de départ
	private static string $tagRegex = '/(?|\{trackmap(?![a-z0-9_-]).*?\}(.*?)\{\/trackmap\}|\{gpxtrackmap.*?\}(.*?)\{\/gpxtrackmap\})/is';

	/** @var string[] */
	private static array $tagNames = ['trackmap', 'gpxtrackmap'];

	// Paramètres autorisés côté PHP (en plus des variables du moteur JavaScript, voir Helper/Variables.php)
	// Carte de photos (photomap=1) : nombre maximal de photos lues par dossier
	private const PHOTOMAP_MAX = 200;

	private const PLUGIN_VARS = [
		"showimages","photomap","imgwidth","imgheight","photo_radius","eleloop","eleign","sigplus","sigplus_folder","sigplus_params","sigplus_loop","geoimg","downloadgpx","showelevation","tmpl","ctmpl","map_width","map_height","hpmap_width","mapstyle",
		"hpmap_height","gpxpath","gpximagepath","usenavigator","phpLegende","phpFullscreenbutton","phpBestaetigung","satprofile","profilecolor",
		"showslope","showspeed","difcolors","downloadtext","downloadcolor","showcombined","combcurves",
		"spmap_width","spmap_height","vpmap_width","vpmap_height","cpmap_width","cpmap_height","cmap_width","cmap_height",
		"cpcolor_h","cpcolor_s","cpcolor_v","cpline_h","cpline_s","cpline_v","colors","color","gcolors","gcolor","showclickalt","showtrackinfo","mapframe","mapframe_color","mapframe_width","mapframe_radius","chartframe","chartframe_color","chartframe_width","chartframe_radius","legendframe","legendframe_color","legendframe_width","legendframe_radius","legendbelowframe","legendbelowframe_color","legendbelowframe_width","legendbelowframe_radius","replayframe","replayframe_color","replayframe_width","replayframe_radius","diffframe","infoframe","infoframe_color","diffframe_color","diffframe_width","diffframe_radius","infoframe_width","infoframe_radius","showdifficulty","activity","activity_default","diff_road","diff_hike","diff_curve","diff_gravel","diff_mtb","diff_run","diff_levels","maps","defaulticon","recenter","bar_name","bar_cmt","bar_desc","bar_dist","bar_gain","bar_alt","bar_slope","bar_slopeavg","bar_date","bar_time","bar_moving","bar_speed","bar_speedmov","bar_pace","bar_pacemov","bar_hr","bar_cad","bar_temp","tracktable","tablecols","tablesort","tabledesc","tablefilter","exclude","photomatch","photooffset","photomaxgap"
	];

	// Formes de ligne du graphique combiné (et noms français acceptés dans la balise)
	private const LINE_STYLES = [
		'solid' => 'solid', 'dashed' => 'dashed', 'dotted' => 'dotted', 'dashdot' => 'dashdot', 'longdash' => 'longdash',
		'plein' => 'solid', 'tirets' => 'dashed', 'pointilles' => 'dotted', 'tiretspoints' => 'dashdot', 'longstirets' => 'longdash'
	];

	// Paramètres PHP de type oui/non (convertis en 1 ou 0)
	private const PLUGIN_BOOL = [
		"showimages","photomap","eleloop","eleign","sigplus","sigplus_loop","geoimg","downloadgpx","showelevation","showslope","showspeed","showcombined","showclickalt","showtrackinfo","mapframe","chartframe","diffframe","infoframe","legendframe","legendbelowframe","replayframe","showdifficulty","recenter","difcolors","bar_name","bar_cmt","bar_desc","bar_dist","bar_gain","bar_alt","bar_slope","bar_slopeavg","bar_date","bar_time","bar_moving","bar_speed","bar_speedmov","bar_pace","bar_pacemov","bar_hr","bar_cad","bar_temp","usenavigator","phpLegende","phpFullscreenbutton","phpBestaetigung","photomatch","tracktable","tabledesc","tablefilter"
	];

	// Styles de carte disponibles (l'index correspond au paramètre "mapstyle")
	// Cartes disponibles : numéro => [clé du fond de carte, nom du style dans la balise]. 0 à 6 : fonds de carte ; 7 à 9 : calques
	// (numérotation depuis la 2.27.0 ; avant, l'ancien fond « OSMDE » avait le numéro 2 : le script d'installation convertit les réglages enregistrés)
	private const MAPS = [
		0 => ['satellit', 'Satellit'],        1 => ['osm', 'OSM'],                 2 => ['opentopo', 'Open_Topo'],
		3 => ['topplusopen', 'TopPlusOpen'],  4 => ['ignsatellite', 'IGN_Satellite'], 5 => ['ignplan', 'IGN_Plan'],
		6 => ['nomap', 'No_Map'],
		7 => ['opensea', 'Open_Sea'],         8 => ['hiking', 'Hiking'],           9 => ['cycling', 'Cycling'],
	];

	// Options oui/non réglables dans l'administration  :
	// informations de la trace au clic (Shtr*) et waypoints (Shwp*, Wpcluster)
	private const SWITCHES = [
		'shtrname' => 0, 'shtrcmt' => 0, 'shtrdesc' => 0, 'shtrx' => 0, 'shtrcad' => 0, 'shtrhr' => 0, 'shtratemp' => 0, 'shtrt' => 0,
		'shtrtwob' => 0, 'shtrtges' => 0, 'shtrtgeswob' => 0, 'shtrrr' => 0, 'shtrsavg' => 0, 'shtrs' => 0, 'shtrv' => 0, 'shtrpace' => 0,
		'shtrvmitt' => 0, 'shtrvmittwob' => 0, 'shtrvmittpace' => 0, 'shtrvmittpacewob' => 0, 'shtrlatlon' => 0,
		'trackover' => 0, 'trackclick' => 0, 'printbutton' => 0, 'printqr' => 1, 'chartselect' => 0, 'replay' => 0, 'replayauto' => 0, 'esttime' => 0, 'wpcluster' => 0, 'legende_info' => 0, 'legende_bas' => 0,
		'shwpname' => 0, 'shwptooltip' => 0, 'shwplabel' => 0, 'shwpcmt' => 0, 'shwpdesc' => 0, 'shwptime' => 0, 'shwplatlon' => 0,
	];

	// Informations de la trace affichées au-dessus de la carte (modèle tmpl-complet) : élément => affiché par défaut
	private const BAR = ['name' => 0, 'cmt' => 0, 'desc' => 0, 'dist' => 0, 'gain' => 0, 'alt' => 0, 'slope' => 0, 'slopeavg' => 0, 'date' => 0, 'time' => 0, 'moving' => 0, 'speed' => 0, 'speedmov' => 0, 'pace' => 0, 'pacemov' => 0, 'hr' => 0, 'cad' => 0, 'temp' => 0];

	// Variables dont les valeurs texte sont ramenées en minuscules (insensibles à la casse)
	private const LOWER_VALUES = ['Doclang', 'Unit', 'Trcolmod', 'Trackwpt', 'Gintensity', 'Shtrtabs'];

	// Version : ajoutée à l'adresse des scripts pour que le navigateur recharge les fichiers modifiés
	// Taille maximale d'un fichier GPX envoyé depuis l'administration (octets)
	private const UPLOAD_MAX = 20971520;

	private const VERSION = '2.40.1';

	// Dossier des modèles personnalisés (hors du plugin : conservé lors des mises à jour et des réinstallations)
	public const CUSTOM_TMPL = '/media/gpxtm/tmpl';

	// Nombre maximal de fichiers GPX lus dans un dossier
	private const MAX_FOLDER_FILES = 30;

	// Chemin du plugin sur le disque et sous forme d'URL (sans slash final)
	private const PLG_REL = '/plugins/content/gpxtm';

	// Nombre de fichiers GPX déjà affichés sur la page : sert à décaler les couleurs entre les cartes
	private static int $colorOffset = 0;

	// Les réglages communs (GPXTM_CONFIG) ne sont écrits qu'une fois par page
	private static bool $configDone = false;

	// Outils de diagnostic visibles des administrateurs (onglet Statut : bouton Oui/Non)
	private static bool $diag = false;

	/**
	 * Déclare les événements écoutés par le plugin (Joomla 4/5/6)
	 */
	public static function getSubscribedEvents(): array
	{
		return [
			'onContentPrepare' => 'onContentPrepare',
			'onAjaxGpxtm'      => 'onAjaxGpxtm',
		];
	}

	// Dossier des fichiers GPX demandé dans l'administration : chemin relatif à /images/, sans remontée dans l'arborescence ; vide si invalide
	private static function uploadFolder(string $folder): string
	{
		$folder = trim(str_replace(['\\', '..'], ['/', ''], $folder), "/ \t");
		$folder = (string) preg_replace('/[^\p{L}\p{N}_\-\/ ]/u', '', $folder);

		return trim((string) preg_replace('#/+#', '/', $folder), '/');
	}

	// Nom de fichier nettoyé (sans chemin) ; extensions acceptées : gpx, kml, kmz, tcx, trk, plt, wpt, geojson, json, gpkg ; le nom renvoyé se termine toujours par .gpx (chaîne vide si refusé)
	private static function uploadName(string $name): string
	{
		$name = basename(str_replace('\\', '/', $name));
		$name = (string) preg_replace('/[^\p{L}\p{N}_.\- ()]/u', '_', $name);
		$name = trim(str_replace('..', '_', $name), '. ');

		return preg_match('/^[^.].*\.(gpx|' . implode('|', Converter::EXT) . ')$/i', $name) ? (string) preg_replace('/\.[^.]+$/', '.gpx', $name) : '';
	}

	// Vrai si le fichier est un document XML dont l'élément racine est « gpx »
	private static function isGpxFile(string $path): bool
	{
		// Les déclarations d'entités (DOCTYPE) n'ont pas leur place dans un fichier GPX ; ni les éléments actifs (script, XHTML, SVG) qu'un navigateur
		// exécuterait si le fichier était ouvert directement avec un type MIME XML
		$text = (string) file_get_contents($path, false, null, 0, self::UPLOAD_MAX);
		if (stripos($text, '<!ENTITY') !== false || preg_match('~<\s*(?:[\w.-]+:)?script\b|www\.w3\.org/(?:1999/xhtml|2000/svg|1998/Math)|<\s*foreignObject\b~i', $text)) {
			return false;
		}

		$previous = libxml_use_internal_errors(true);
		$xml      = simplexml_load_file($path, 'SimpleXMLElement', LIBXML_NONET);
		libxml_clear_errors();
		libxml_use_internal_errors($previous);

		return $xml !== false && strtolower($xml->getName()) === 'gpx';
	}

	// Sous-dossiers directs d'un dossier (noms seulement) : l'administration descend dossier par dossier, sans limite de profondeur
	private static function listChildren(string $dir, int $limit = 1000): array
	{
		$out = [];
		foreach (is_dir($dir) ? (array) Folder::folders($dir) : [] as $name) {
			if (!is_link($dir . '/' . $name)) {
				$out[] = $name;
			}
		}
		natcasesort($out);

		return \array_slice(array_values($out), 0, $limit);
	}

	// Pour un fichier KML, KMZ, TCX, TRK, GeoJSON ou GeoPackage : convertit en « nom.ext.gpx » (si absent ou plus ancien) et renvoie ce nom ; sinon renvoie le nom inchangé
	// Le serveur distingue majuscules et minuscules : si le fichier n'existe pas tel quel, cherche le même nom sans tenir compte de la casse
	private static function matchCase(string $entry, string $baseDir): string
	{
		$entry = trim(str_replace('\\', '/', $entry));

		if ($entry === '' || strpos($entry, '..') !== false || is_file($baseDir . $entry)) {
			return $entry;
		}

		$dir  = \dirname($entry);
		$path = $baseDir . ($dir === '.' ? '' : $dir . '/');
		$list = is_dir($path) ? scandir($path) : false;

		if ($list !== false) {
			foreach ($list as $file) {
				if (strcasecmp($file, basename($entry)) === 0 && is_file($path . $file)) {
					return ($dir === '.' ? '' : $dir . '/') . $file;
				}
			}
		}

		return $entry;
	}

	/** Fichiers dont la conversion a échoué : nom => raison */
	private static array $convertErrors = [];

	private static function convertedName(string $entry, string $baseDir): string
	{
		$entry = trim(str_replace('\\', '/', $entry));

		if (!Converter::isConvertible($entry) || strpos($entry, '..') !== false || !preg_match('#^[\p{L}\p{N}._\-+() /]+$#u', $entry)) {
			return $entry;
		}

		$src = $baseDir . $entry;
		$dst = $src . '.gpx';

		if (!is_file($src)) {
			return $entry;
		}

		// Reconvertit aussi quand le convertisseur lui-même a été mis à jour
		$conv = (string) (new \ReflectionClass(Converter::class))->getFileName();

		$stale = !is_file($dst) || filemtime($dst) < max((int) filemtime($src), (int) @filemtime($conv));

		if (!$stale) {
			// GPX converti par une version plus ancienne du convertisseur (noms absents, par exemple) : il est refait
			$head  = (string) @file_get_contents($dst, false, null, 0, 600);
			$stale = strpos($head, 'creator="GPX-TrackMap conv' . Converter::CONV_VERSION . '"') === false;
		}

		if ($stale) {
			try {
				File::write($dst, Converter::toGpx($src, pathinfo($entry, PATHINFO_EXTENSION)));
			} catch (\Throwable $e) {
				// la raison est montrée aux administrateurs sous la carte (au lieu de faire disparaître la balise sans rien dire)
				$msg = $e->getMessage();
				self::$convertErrors[$entry] = str_starts_with($msg, 'GPXTM_') ? Text::_($msg) : $msg;
				return '';
			}
		}

		return $entry . '.gpx';
	}

	// Liste des fichiers .gpx d'un dossier
	private static function listGpx(string $dir): array
	{
		$files = [];
		foreach (is_dir($dir) ? (array) Folder::files($dir, '\.[gG][pP][xX]$') : [] as $f) {
			$files[] = $f;
		}
		natcasesort($files);

		return array_values($files);
	}

	/**
	 * Appelé par com_ajax (index.php?option=com_ajax&plugin=gpxtm&group=content&format=json) depuis l'administration :
	 * liste ou envoi d'un fichier GPX dans le dossier des fichiers GPX. Réservé aux administrateurs du plugin, avec jeton de sécurité.
	 */
	public function onAjaxGpxtm($event = null)
	{
		$result = $this->handleAjax();

		if (\is_object($event) && method_exists($event, 'addResult')) {
			$event->addResult($result);
			return null;
		}
		if (\is_object($event) && method_exists($event, 'updateEventResult')) {
			$event->updateEventResult($result);
			return null;
		}

		return $result;
	}

	private function handleAjax(): array
	{
		$app = $this->getApplication();
		$app->getLanguage()->load('plg_content_gpxtm', JPATH_ADMINISTRATOR);

		$fail = static fn (string $key, string $code = 'error', ...$args): array => ['ok' => false, 'code' => $code, 'error' => $args ? Text::sprintf($key, ...$args) : Text::_($key)];

		if (!$app->isClient('administrator') || !Session::checkToken('post')) {
			return $fail('GPXTM_UP_ERR_TOKEN');
		}
		$user = $app->getIdentity();
		if (!$user || !$user->authorise('core.manage', 'com_plugins') || !$user->authorise('core.edit', 'com_plugins')) {
			return $fail('GPXTM_UP_ERR_RIGHTS');
		}

		$input  = $app->getInput();
		$folder = self::uploadFolder((string) $input->post->get('folder', 'gpx', 'string'));
		$dir    = JPATH_ROOT . '/images' . ($folder !== '' ? '/' . $folder : '');
		$shown  = 'images' . ($folder !== '' ? '/' . $folder : '');

		if ($input->post->get('action', 'list', 'cmd') === 'folders') {
			return ['ok' => true, 'current' => $folder, 'children' => self::listChildren($dir)];
		}

		if ($input->post->get('action', 'list', 'cmd') !== 'upload') {
			return ['ok' => true, 'dir' => $shown, 'files' => is_dir($dir) ? self::listGpx($dir) : []];
		}

		$file = $input->files->get('gpxfile', null, 'raw'); // fichier envoyé, lu via l'objet Input de Joomla
		if (!\is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
			return $fail('GPXTM_UP_ERR_NOFILE');
		}
		if ($file['error'] !== UPLOAD_ERR_OK) {
			return $fail('GPXTM_UP_ERR_GENERIC');
		}
		if ($file['size'] > self::UPLOAD_MAX) {
			return $fail('GPXTM_UP_ERR_SIZE', 'error', (self::UPLOAD_MAX / 1048576) . ' MB');
		}
		$name = self::uploadName((string) $file['name']);
		if ($name === '') {
			return $fail('GPXTM_UP_ERR_EXT');
		}
		$ext = strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION));
		if (!is_uploaded_file((string) $file['tmp_name'])) {
			return $fail('GPXTM_UP_ERR_INVALID');
		}
		if ($ext === 'gpx' && !self::isGpxFile((string) $file['tmp_name'])) {
			return $fail('GPXTM_UP_ERR_INVALID');
		}

		// Autre format (KML, KMZ, TCX, TRK, GeoJSON, GeoPackage) : conversion en GPX avant l'enregistrement
		$gpx = null;
		if ($ext !== 'gpx') {
			try {
				$gpx = Converter::toGpx((string) $file['tmp_name'], $ext);
			} catch (\RuntimeException $e) {
				return $fail(strpos($e->getMessage(), 'GPXTM_') === 0 ? $e->getMessage() : 'GPXTM_UP_ERR_INVALID');
			}
		}

		$dir = Path::clean($dir);
		if (!is_dir($dir)) {
			try {
				Folder::create($dir);
			} catch (\Throwable $e) {
				return $fail('GPXTM_UP_ERR_WRITE');
			}
		}
		if (is_file($dir . '/' . $name) && !$input->post->get('overwrite', 0, 'int')) {
			return $fail('GPXTM_UP_EXISTS', 'exists', $name);
		}
		try {
			$saved = $gpx === null
				? File::upload((string) $file['tmp_name'], $dir . '/' . $name)
				: File::write($dir . '/' . $name, $gpx);
			if (!$saved) {
				return $fail('GPXTM_UP_ERR_WRITE');
			}
			Path::setPermissions($dir . '/' . $name, '0644');
		} catch (\Throwable $e) {
			return $fail('GPXTM_UP_ERR_WRITE');
		}

		return ['ok' => true, 'dir' => $shown, 'name' => $name, 'files' => self::listGpx($dir), 'message' => Text::sprintf($gpx === null ? 'GPXTM_UP_OK' : 'GPXTM_UP_OK_CONV', $name, $shown)];
	}

	// Événement Joomla déclenché lors de la préparation du contenu
	public function onContentPrepare(ContentPrepareEvent $event): void
	{
		$context = $event->getContext();
		$article = $event->getItem();

		// Ne rien faire sur un élément sans texte
		if (!\is_object($article) || !isset($article->text) || !\is_string($article->text)) {
			return;
		}

		// Ne rien faire pendant l'indexation par Smart Search
		if ($context === 'com_finder.indexer') {
			return;
		}

		// Noms de balise acceptés (réglage « Nom de la balise », {trackmap} par défaut)
		$this->setupTags();

		// Dans les blogs de catégorie, on supprime simplement les balises
		if ($context === 'com_content.category') {
			$this->showtextonly($article);
			return;
		}

		// Ne rien faire sur la description de catégorie
		if ($context === 'com_content.category.description') {
			return;
		}

		// Si aucune balise du plugin n'est présente, on sort
		$found = false;

		foreach (self::$tagNames as $tagName) {
			if (stripos($article->text, '{' . $tagName) !== false) {
				$found = true;
				break;
			}
		}

		if (!$found) {
			return;
		}

		$this->showMaps($article);
	}

	// Lit le réglage « Nom de la balise » : un nom valide (lettres minuscules, chiffres, - et _, commençant par une lettre) et non réservé,
	// sinon la balise par défaut (trackmap). L'ancienne balise {gpxtrackmap} reste acceptée tant que « Accepter aussi {gpxtrackmap} » n'est pas désactivé.
	private function setupTags(): void
	{
		$custom = strtolower(trim((string) $this->params->get('tag_name', self::TAG_DEFAULT)));

		if ($custom === '' || !preg_match('/^[a-z][a-z0-9_-]{2,29}$/', $custom) || \in_array($custom, self::TAG_RESERVED, true)) {
			$custom = self::TAG_DEFAULT;
		}

		$names = [$custom];

		if ($custom !== self::TAG_LEGACY && (int) $this->params->get('tag_keep_default', 1) === 1) {
			$names[] = self::TAG_LEGACY;
		}

		$branches = [];

		foreach ($names as $name) {
			$q = preg_quote($name, '/');
			// le nom doit être complet ({carte} ne reconnaît pas {cartes}) ; l'ancienne balise {gpxtrackmap} garde son comportement d'origine
			$end        = $name === self::TAG_LEGACY ? '' : '(?![a-z0-9_-])';
			$branches[] = '\{' . $q . $end . '.*?\}(.*?)\{\/' . $q . '\}';
		}

		// (?| ... ) : les contenus de toutes les variantes sont dans le même groupe de capture
		self::$tagNames = $names;
		self::$tagRegex = '/(?|' . implode('|', $branches) . ')/is';
	}

	// Supprime les balises du plugin du texte (sans afficher de carte)
	private function showtextonly(object $article): void
	{
		$gpxTagMatches = self::findMatches($article->text);

		if ($gpxTagMatches === null) {
			return;
		}

		foreach ($gpxTagMatches[0] as $tagAndContents) {
			$article->text = str_replace($tagAndContents, "", $article->text);
		}
	}

	// Recherche toutes les balises du plugin (null si aucune n'est trouvée)
	private static function findMatches(string $articleText): ?array
	{
		$tagMatches = [];

		$result = preg_match_all(self::$tagRegex, $articleText, $tagMatches, PREG_PATTERN_ORDER);

		if ($result === false) {
			// Texte pathologique (limite de la bibliothèque PCRE atteinte, par exemple des milliers de balises non fermées) :
			// les balises sont laissées telles quelles plutôt que de faire échouer toute la page
			return null;
		}

		if ($result === 0) {
			return null;
		}

		return $tagMatches;
	}

	// Nettoie un morceau de balise : supprime le HTML ajouté par l'éditeur, décode les entités, retire les espaces (y compris insécables)
	private static function cleanToken(string $text): string
	{
		$text = strip_tags($text);
		$text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');

		return trim((string) preg_replace('/^[\s\x{00A0}]+|[\s\x{00A0}]+$/u', '', $text));
	}

	// Retire les guillemets (droits ou typographiques) autour d'une valeur
	private static function unquote(string $value): string
	{
		return trim($value, " \t\n\r\"'“”‘’«»");
	}

	// Dossier de fichiers GPX : « dossier/ », « dossier/* » ou « * » donnent tous les .gpx du dossier (null : ce n'est pas un dossier)
	private static function expandFolder(string $entry, string $baseDir): ?array
	{
		$e = trim(str_replace('\\', '/', $entry));

		if ($e === '') {
			return null;
		}

		if (substr($e, -1) === '/') {
			$sub = $e;
		} elseif (preg_match('#(^|/)\*(\.gpx)?$#i', $e)) {
			$sub = (string) preg_replace('#(^|/)\*(\.gpx)?$#i', '', $e);
		} else {
			return null;
		}

		$parts = [];

		foreach (explode('/', $sub) as $segment) {
			$segment = trim($segment);

			if ($segment === '' || $segment === '.') {
				continue;
			}

			if ($segment === '..' || !preg_match('/^[\p{L}\p{N}._\-+() ]+$/u', $segment)) {
				return [];
			}

			$parts[] = $segment;
		}

		$subPath = implode('/', $parts);
		$dir     = rtrim($baseDir . $subPath, '/') . '/';
		$found   = [];

		foreach (is_dir($dir) ? (array) Folder::files($dir, '\.[gG][pP][xX]$') : [] as $file) {
			$found[] = ($subPath !== '' ? $subPath . '/' : '') . $file;
		}

		natcasesort($found);

		return \array_slice(array_values($found), 0, self::MAX_FOLDER_FILES);
	}

	// Vrai si le fichier correspond à l'un des motifs d'exclusion (séparés par « | ») : chemin complet ou nom seul, avec ou sans « .gpx »
	private static function isExcluded(string $file, string $patterns): bool
	{
		$file  = strtolower(trim(str_replace('\\', '/', $file)));
		$forms = [$file, basename($file)];

		foreach ([$file, basename($file)] as $f) {
			if (preg_match('/\.gpx$/', $f)) {
				$forms[] = substr($f, 0, -4);
			}
		}

		foreach (explode('|', strtolower($patterns)) as $pat) {
			$pat = trim($pat);
			if ($pat === '') {
				continue;
			}
			foreach ($forms as $f) {
				if (fnmatch($pat, $f)) {
					return true;
				}
			}
		}

		return false;
	}

	// Dossier relatif nettoyé : segments en lettres, chiffres, . _ - + ( ) et espace ; chaîne vide si un segment est refusé (« .. », guillemets, etc.)
	private static function cleanFolder(string $path): string
	{
		$parts = [];

		foreach (explode('/', trim(str_replace('\\', '/', $path))) as $segment) {
			$segment = trim($segment);

			if ($segment === '' || $segment === '.') {
				continue;
			}

			if ($segment === '..' || !preg_match('/^[\p{L}\p{N}._\-+() ]+$/u', $segment)) {
				return '';
			}

			$parts[] = $segment;
		}

		return implode('/', $parts);
	}

	// Nettoie un chemin de fichier GPX : sous-dossiers permis, pas de « .. » ni de caractères spéciaux, extension .gpx obligatoire
	private static function cleanGpxPath(string $path): string
	{
		$parts = [];

		foreach (explode('/', trim(str_replace('\\', '/', $path))) as $segment) {
			$segment = trim($segment);

			if ($segment === '' || $segment === '.') {
				continue;
			}

			if ($segment === '..' || !preg_match('/^[\p{L}\p{N}._\-+() ]+$/u', $segment)) {
				return '';
			}

			$parts[] = $segment;
		}

		$clean = implode('/', $parts);

		return strtolower(pathinfo($clean, PATHINFO_EXTENSION)) === 'gpx' ? $clean : '';
	}

	// Retourne une dimension (largeur ou hauteur) : valeur propre, sinon valeur de secours, sinon valeur par défaut
	private static function dim(Registry $pars, string $name, string $fallback, string $default): string
	{
		$value = (string) $pars->get($name, '');

		if ($value === '' && $fallback !== '') {
			$value = (string) $pars->get($fallback, '');
		}

		return $value !== '' ? $value : $default;
	}

	// Choisit le texte (noir ou blanc) le plus lisible sur une couleur de fond
	private static function contrastColor(string $color): string
	{
		if (preg_match('/^#([0-9a-f]{3}|[0-9a-f]{6})$/i', $color, $m)) {
			$hex = $m[1];
			if (\strlen($hex) === 3) {
				$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
			}
			$lum = 0.299 * hexdec(substr($hex, 0, 2)) + 0.587 * hexdec(substr($hex, 2, 2)) + 0.114 * hexdec(substr($hex, 4, 2));

			return $lum > 150 ? '#000000' : '#ffffff';
		}

		return '#ffffff';
	}

	// Normalise un nom de carte : minuscules, sans espaces, tirets ni soulignés
	private static function normName(string $name): string
	{
		return (string) preg_replace('/[\s_\-]+/', '', strtolower($name));
	}

	// Numéro (0 à 10) d'une carte donnée par son numéro ou son nom ; null si inconnue
	private static function mapIndex(string $value, int $max = 9): ?int
	{
		$value = trim($value);
		if ($value !== '' && ctype_digit($value)) {
			return (int) $value <= $max && isset(self::MAPS[(int) $value]) ? (int) $value : null;
		}
		$norm = self::normName($value);
		foreach (self::MAPS as $i => $map) {
			if ($i <= $max && ($norm === self::normName($map[0]) || $norm === self::normName($map[1]))) {
				return $i;
			}
		}

		return null;
	}

	// Vérifie que les coordonnées sont au format "nombre,nombre,nombre"
	private function check_coordinates(string $cmd): string
	{
		// Précaution : évite les problèmes en cas d'oubli ou de valeur erronée
		$co = array_map('trim', explode(",", $cmd));

		if (\count($co) === 3 && is_numeric($co[0]) && is_numeric($co[1]) && is_numeric($co[2])) {
			return $co[0] . "," . $co[1] . "," . $co[2];
		}

		return "";
	}

	// Convertit une valeur en code JavaScript selon le type de la variable (null si la valeur est invalide)
	private static function jsValue(string $type, string $name, string $value): ?string
	{
		$value = self::unquote($value);
		$lower = strtolower($value);
		$json  = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;

		// Valeurs énumérées : la casse n'a pas d'importance
		if (\in_array($name, self::LOWER_VALUES, true) && !is_numeric($value)) {
			$value = $lower;
		}

		// Les listes de couleurs sont séparées par des virgules, sans espaces
		if ($name === 'Tcols' || $name === 'Rcols') {
			$value = (string) preg_replace('/\s*,\s*/', ',', $value);
		}

		switch ($type) {
			case 'bool':
				if (\in_array($lower, ['true', '1', 'oui', 'yes', 'on'], true)) {
					return 'true';
				}
				if (\in_array($lower, ['false', '0', 'non', 'no', 'off'], true)) {
					return 'false';
				}
				return null;

			case 'num':
				return is_numeric($value) ? (string) ($value + 0) : null;

			case 'mixed': // booléen, nombre ou texte
				if ($lower === 'true' || $lower === 'false') {
					return $lower;
				}
				if (is_numeric($value)) {
					return (string) ($value + 0);
				}
				return json_encode($value, $json);

			default: // texte
				return json_encode($value, $json);
		}
	}

	// Vérifie et traite un paramètre de la balise (format "nom=valeur") ; les variables JavaScript sont rangées dans $data
	// (attributs data-* de la carte : chaque carte garde ses propres réglages)
	private function check_parameter(string $cmd, Registry $pars, array &$data, array &$explicit): void
	{
		$cmd = self::cleanToken($cmd);

		if ($cmd === '') {
			return;
		}

		$pos = strpos($cmd, "=");

		// Cas où l'utilisateur met un ; au lieu de : entre le GPX et le style de carte
		if ($pos === false) {
			$kaart = self::mapIndex($cmd, 6);
			if ($kaart !== null) {
				$pars->set("mapstyle", $kaart);
			}
			return;
		}

		$name  = trim(substr($cmd, 0, $pos));
		$value = trim(substr($cmd, $pos + 1));
		$key   = strtolower($name);

		// Variable du moteur JavaScript (attribut data-* de la carte)
		$jsTypes = Variables::jsTypes();
		if (isset($jsTypes[$key])) {
			[$canonical, $type] = $jsTypes[$key];
			$js = self::jsValue($type, $canonical, $value);

			if ($js !== null) {
				$raw = json_decode($js);
				$data[strtolower($canonical)] = \is_bool($raw) ? ($raw ? 'true' : 'false') : (string) $raw;
			}

			return;
		}

		// Variable du plugin (traitée côté PHP)
		$phpVars = array_combine(array_map('strtolower', self::PLUGIN_VARS), self::PLUGIN_VARS);
		if (isset($phpVars[$key])) {
			$canonical = $phpVars[$key];
			$value     = self::unquote($value);

			if (\in_array($canonical, self::PLUGIN_BOOL, true)) {
				// Tolérance aux fautes de frappe : true/false convertis en 1/0
				$c = strtolower($value);
				if (\in_array($c, ['true', '1', 'oui', 'yes', 'on'], true)) {
					$value = 1;
				} elseif (\in_array($c, ['false', '0', 'non', 'no', 'off'], true)) {
					$value = 0;
				} else {
					return;
				}
			} elseif (\in_array($canonical, ['imgwidth', 'imgheight', 'map_width', 'map_height', 'hpmap_width', 'hpmap_height', 'spmap_width', 'spmap_height', 'vpmap_width', 'vpmap_height', 'cpmap_width', 'cpmap_height', 'cmap_width', 'cmap_height'], true)) {
				// Dimensions : chiffres, lettres, %, point, tiret (insérées dans un attribut style)
				$value = (string) preg_replace('/[^0-9a-zA-Z.%\- ]/', '', $value);
			} elseif ($canonical === 'tmpl' || $canonical === 'ctmpl') {
				// Nom de fichier modèle : sans chemin, extension .html par défaut
				$value = basename($value);
				if ($value !== '' && pathinfo($value, PATHINFO_EXTENSION) === '') {
					$value .= '.html';
				}
			} elseif ($canonical === 'sigplus_params') {
				// Variables de la balise {gallery} de Perlimpinpin Gallery (séparées par des espaces) : pas de guillemets, d'accolades ni de séparateurs de la balise GPX
				$value = trim((string) preg_replace('/[^0-9a-zA-Z_=.%#:+\- ]/', '', $value));
			} elseif ($canonical === 'gpxpath' || $canonical === 'gpximagepath' || $canonical === 'sigplus_folder') {
				// Dossiers : mêmes règles que pour les fichiers (lettres, chiffres, . _ - + ( ) et espace ; jamais de « .. » ni de guillemets)
				$clean = self::cleanFolder($value);
				if ($clean === '' && trim($value, "/\\ ") !== '') {
					return; // dossier refusé : on garde le dossier par défaut
				}
				$value = $clean;
			} elseif ($canonical === 'colors' || $canonical === 'color') {
				// Couleurs des traces de cette carte (codes séparés par des virgules) : « color » est un raccourci de « colors »
				$value     = (string) preg_replace('/[^#0-9a-zA-Z,]/', '', $value);
				$canonical = 'colors';
			} elseif ($canonical === 'gcolors' || $canonical === 'gcolor') {
				// Couleurs des graphiques (séparées par des virgules) : « gcolor » est un raccourci de « gcolors »
				$value     = (string) preg_replace('/[^#0-9a-zA-Z,]/', '', $value);
				$canonical = 'gcolors';
			} elseif ($canonical === 'downloadtext') {
				// Texte du bouton : sans HTML
				$value = trim(strip_tags($value));
			} elseif ($canonical === 'downloadcolor') {
				$value = (string) preg_replace('/[^#0-9a-zA-Z]/', '', $value);
			} elseif (str_starts_with($canonical, 'cpcolor_')) {
				// Couleur d'une courbe du graphique combiné (vide, none ou transparent = couleur de la trace)
				$value = (string) preg_replace('/[^#0-9a-zA-Z]/', '', $value);
				if (\in_array(strtolower($value), ['none', 'transparent'], true)) {
					$value = '';
				}
			} elseif (str_starts_with($canonical, 'cpline_')) {
				// Forme de la ligne d'une courbe du graphique combiné
				$line = self::LINE_STYLES[strtolower((string) preg_replace('/[^a-zA-Z]/', '', $value))] ?? null;
				if ($line === null) {
					return;
				}
				$value = $line;
			} elseif ($canonical === 'combcurves') {
				// Courbes du graphique combiné : h (dénivelé), s (pente), v (vitesse)
				$value = (string) preg_replace('/[^hsv,]/', '', strtolower($value));
			} elseif ($canonical === 'profilecolor') {
				$value = (string) preg_replace('/[^#0-9a-zA-Z]/', '', $value);
			} elseif ($canonical === 'satprofile') {
				if (!is_numeric($value)) {
					return;
				}
			} elseif ($canonical === 'maps') {
				// Cartes proposées dans le sélecteur : numéros ou noms séparés par des virgules
				$list = [];
				foreach (explode(',', $value) as $part) {
					$idx = self::mapIndex($part);
					if ($idx !== null) {
						$list[$idx] = $idx;
					}
				}
				if (empty($list)) {
					return;
				}
				$value = array_values($list);
			} elseif ($canonical === 'tablecols') {
				// Colonnes du tableau des traces : liste ordonnée parmi name, date, act, dist, gain, dur, diff, gpx
				$colsOk = array_values(array_unique(array_filter(array_map('trim', explode(',', strtolower($value))), static fn ($c) => \in_array($c, ['name', 'date', 'act', 'dist', 'gain', 'dur', 'diff', 'gpx'], true))));
				if (empty($colsOk)) {
					return;
				}
				$value = implode(',', $colsOk);
			} elseif ($canonical === 'photooffset') {
				// Décalage de l'horloge de l'appareil photo par rapport à l'UTC, en heures (ex. 2, +2, -5.5) ; vide = automatique
				$value = str_replace(',', '.', trim($value));
				if (!preg_match('/^[+-]?\d{1,2}(\.\d{1,2})?$/', $value) || abs((float) $value) > 14) {
					return;
				}
			} elseif ($canonical === 'photomaxgap') {
				// Écart maximal, en minutes, entre la photo et la trace
				$value = (int) $value;
				if ($value < 0 || $value > 1440) {
					return;
				}
			} elseif ($canonical === 'exclude') {
				// Fichiers à ne pas afficher : motifs séparés par « | » (jokers * et ?), lettres, chiffres et . _ - + ( ) / espace
				$exOk = array_values(array_filter(array_map('trim', explode('|', $value)), static fn ($x) => $x !== '' && strpos($x, '..') === false && preg_match('/^[\p{L}\p{N}._\-+() \/*?]+$/u', $x)));
				if (empty($exOk)) {
					return;
				}
				$value = implode('|', $exOk);
			} elseif ($canonical === 'tablesort') {
				// Tri initial du tableau des traces
				$value = strtolower(trim($value));
				if (!\in_array($value, ['none', 'name', 'date', 'dist', 'gain', 'dur', 'diff'], true)) {
					return;
				}
			} elseif ($canonical === 'activity_default') {
				// Activité utilisée quand le type du fichier GPX est inconnu (none = aucune)
				$value = strtolower(trim($value));
				if (!\in_array($value, ['none', 'road', 'gravel', 'mtb', 'hike', 'run'], true)) {
					return;
				}
			} elseif ($canonical === 'activity') {
				// Activité : une des valeurs connues (road, gravel, mtb, hike, run) ou auto (type lu dans le fichier GPX)
				$value = strtolower(trim($value));
				if (!\in_array($value, ['auto', 'road', 'gravel', 'mtb', 'hike', 'run'], true)) {
					return;
				}
			} elseif (\in_array($canonical, ['mapframe_color', 'chartframe_color', 'legendframe_color', 'legendbelowframe_color', 'replayframe_color', 'infoframe_color', 'diffframe_color'], true)) {
				// Couleur du liseré (vide, none ou auto = couleur de la trace)
				$value = (string) preg_replace('/[^#0-9a-zA-Z]/', '', $value);
				if (\in_array(strtolower($value), ['none', 'auto', 'transparent'], true)) {
					$value = '';
				}
			} elseif (\in_array($canonical, ['mapframe_width', 'mapframe_radius', 'chartframe_width', 'chartframe_radius', 'legendframe_width', 'legendframe_radius', 'legendbelowframe_width', 'legendbelowframe_radius', 'replayframe_width', 'replayframe_radius', 'infoframe_width', 'infoframe_radius', 'diffframe_width', 'diffframe_radius', 'photo_radius'], true)) {
				// Épaisseur ou rayon des coins en pixels : entier de 0 à 60
				$value = (string) preg_replace('/[^0-9]/', '', $value);
				if ($value === '') {
					return;
				}
				$value = (string) min(60, (int) $value);
			} elseif (str_starts_with($canonical, 'diff_')) {
				// Réglages du calcul de la difficulté : nombres séparés par des virgules
				$value = (string) preg_replace('/[^0-9.,]/', '', $value);
				if ($value === '') {
					return;
				}
			} elseif ($canonical === 'defaulticon') {
				// Nom d'icône de waypoint
				$value = (string) preg_replace('/[^A-Za-z0-9_ \-]/', '', $value);
			} elseif ($canonical === 'mapstyle') {
				$idx = self::mapIndex($value, 6);
				if ($idx === null) {
					return;
				}
				$value = $idx;
			}

			$pars->set($canonical, $value);
			$explicit[$canonical] = true; // variable écrite dans la balise (et non réglage par défaut)
		}
	}

	// Extrait la date de la trace (balise <time>) d'un contenu GPX
	private function read_make_date(string $content): string
	{
		preg_match_all('/<time>(.*?)T/s', $content, $matches);

		return $matches[1][1] ?? "";
	}

	// Remplace les balises {trackmap} (et {gpxtrackmap}) de l'article par les cartes
	private function showMaps(object $article): void
	{
		$gpxTagMatches = self::findMatches($article->text);

		if ($gpxTagMatches === null) {
			return;
		}

		[$tagsAndContentsArray, $contentsArray] = $gpxTagMatches;

		$app = $this->getApplication();
		$doc = $app->getDocument();

		// Sans document HTML (flux, JSON...), on retire simplement les balises
		if (!$doc instanceof HtmlDocument) {
			$this->showtextonly($article);
			return;
		}

		// Chargement des fichiers de langue du plugin
		$app->getLanguage()->load('plg_content_gpxtm', JPATH_ADMINISTRATOR);

		// URL racine du site (gère les installations en sous-dossier)
		$rootUrl = Uri::root(true);
		$plgUrl  = $rootUrl . self::PLG_REL;
		$plgDir  = JPATH_ROOT . self::PLG_REL;

		// Bibliothèque Leaflet, moteur du plugin et graphiques
		$doc->addStyleSheet($plgUrl . "/vendor/leaflet/leaflet.css", ['version' => '1.9.4']);
		$doc->addStyleSheet($plgUrl . "/css/gpxtm-map.css", ['version' => self::VERSION]);
		$doc->addScript($plgUrl . "/vendor/leaflet/leaflet.js", ['version' => '1.9.4']);
		$doc->addScript($plgUrl . "/js/gpxtm-icons.js", ['version' => self::VERSION]);
		$doc->addScript($plgUrl . "/js/gpxtm-qr.js", ['version' => self::VERSION]);
		$doc->addScript($plgUrl . "/js/gpxtm.js", ['version' => self::VERSION]);
		$doc->addScript($plgUrl . "/js/gpxtm-charts.js", ['version' => self::VERSION]);

		// Paramètres par défaut du plugin (configurés dans l'administration)
		$parsdefaults = $this->params;
		self::$diag   = (int) $parsdefaults->get('diagnostic', 0) === 1;
		$defjsvars    = (string) $parsdefaults->get("javascriptvars", "");
		$mapnr        = 0;

		// Langue du document (2 premières lettres)
		// Langue des textes : choix de l'administration ("auto" = langue du site / de la page)
		$langTag = (string) $this->params->get("maplang", "auto");
		if (!preg_match('/^[a-z]{2}-[A-Z]{2}$/', $langTag)) {
			$langTag = $app->getLanguage()->getTag();
		}
		try {
			$textLang = Factory::getContainer()->get(LanguageFactoryInterface::class)->createLanguage($langTag, false);
			$textLang->load('plg_content_gpxtm', JPATH_ADMINISTRATOR);
		} catch (\Throwable $e) {
			$textLang = $app->getLanguage();
		}
		$tr      = static fn (string $key): string => $textLang->_($key);
		$doclang = substr($langTag, 0, 2);

		// Boucle de remplacement : une itération par balise trouvée
		foreach ($tagsAndContentsArray as $index => $tagAndContents) {
			// Copie des paramètres par défaut : chaque carte a ses propres réglages
			$pars = clone $parsdefaults;

			$mapnr++;

			// Identifiant de carte basé sur l'id de l'article (évite les conflits en blog de catégorie)
			$mapid = "map" . ($article->id ?? 0) . "_" . $mapnr;

			// Contenu de la balise : fichiers GPX, puis variables séparées par des points-virgules
			$gpxviewcmd = explode(";", $contentsArray[$index]);
			$gpxfiles   = self::cleanToken($gpxviewcmd[0]);

			// Les variables par défaut de l'administration passent en premier :
			// celles saisies dans l'article les remplacent
			$tokens = array_merge(explode(";", $defjsvars), \array_slice($gpxviewcmd, 1));

			// Une virgule écrite à la place d'un point-virgule (« bar_gain=1,bar_alt=1 ») sépare aussi deux variables
			$split = [];
			foreach ($tokens as $token) {
				foreach ((array) preg_split('/,(?=\s*[A-Za-z_][A-Za-z0-9_]*\s*=)/', $token) as $part) {
					$split[] = $part;
				}
			}
			$tokens = $split;

			$center          = "";
			$data            = []; // variables propres à cette carte (attributs data-*)
			$explicit        = []; // variables du plugin écrites dans la balise

			// Analyse des paramètres : coordonnées de centrage ou variables
			foreach ($tokens as $token) {
				$token = self::cleanToken($token);

				if ($token === '') {
					continue;
				}

				if (strpos($token, "=") === false && preg_match('/^[-+.\d]/', $token)) {
					$center = $this->check_coordinates($token);
				} else {
					$this->check_parameter($token, $pars, $data, $explicit);
				}
			}

			// Chargement de la feuille de style si l'affichage des images est activé pour cette carte
			if ($pars->get("showimages") == 1 || $pars->get("sigplus") == 1) {
				$doc->addStyleSheet($plgUrl . "/gpxtm.css", ['version' => self::VERSION]);
			}

			// Couleurs des graphiques choisies dans la balise (gcolors=#ff0000,#0000ff) ; vide = couleur de chaque trace
			$gcolList = array_values(array_filter(explode(",", (string) $pars->get("gcolors", "")), static fn ($c) => $c !== ''));

			// Choix du modèle (template) : spécifique à la carte, sinon celui par défaut.
			// Les modèles personnalisés placés dans /media/gpxtm/tmpl/ passent avant ceux du plugin et survivent aux mises à jour.
			// Carte de photos (photomap=1) : le contenu de la balise est un dossier de photos, sans fichier GPX ; modèle réduit à la carte
			$photoMode = $pars->get("photomap") == 1;
			$tmplName  = $photoMode && $pars->get("ctmpl") == "" ? "tmpl-photos.html" : basename((string) ($pars->get("ctmpl") != "" ? $pars->get("ctmpl") : $pars->get("tmpl")));
			$template = "";
			foreach ([JPATH_ROOT . self::CUSTOM_TMPL, $plgDir . "/tmpl"] as $tmplDir) {
				if ($tmplName !== "" && is_file($tmplDir . "/" . $tmplName)) {
					$template = (string) file_get_contents($tmplDir . "/" . $tmplName);
					break;
				}
			}

			// Si le modèle n'existe pas, on utilise tmpl0.html
			if ($template === "") {
				$template = (string) file_get_contents($plgDir . "/tmpl/tmpl0.html");
			}

			// Remplissage du modèle avec les valeurs
			$gpxmap = $template;
			$gpxmap = str_replace("%MAPID%", $mapid, $gpxmap);
			// Avec showcombined=1, cmap_width / cmap_height (s'ils sont renseignés) remplacent la taille de la carte
			$combMap = $pars->get("showcombined") == 1;
			$mapW    = $combMap ? self::dim($pars, "cmap_width", "map_width", "100%") : $pars->get("map_width");
			$mapH    = $combMap ? self::dim($pars, "cmap_height", "map_height", "400px") : $pars->get("map_height");
			$gpxmap = str_replace("%MAPWIDTH%", $mapW, $gpxmap);
			$gpxmap = str_replace("%MAPHEIGHT%", $mapH, $gpxmap);
			$gpxmap = str_replace("%MAP_HP_WIDTH%", $pars->get("hpmap_width"), $gpxmap);
			$gpxmap = str_replace("%MAP_HP_HEIGHT%", $pars->get("hpmap_height"), $gpxmap);
			$gpxmap = str_replace("%MAP_SP_WIDTH%", self::dim($pars, "spmap_width", "hpmap_width", "100%"), $gpxmap);
			$gpxmap = str_replace("%MAP_SP_HEIGHT%", self::dim($pars, "spmap_height", "hpmap_height", "150px"), $gpxmap);
			$gpxmap = str_replace("%MAP_VP_WIDTH%", self::dim($pars, "vpmap_width", "hpmap_width", "100%"), $gpxmap);
			$gpxmap = str_replace("%MAP_VP_HEIGHT%", self::dim($pars, "vpmap_height", "hpmap_height", "150px"), $gpxmap);
			$gpxmap = str_replace("%MAP_CP_WIDTH%", self::dim($pars, "cpmap_width", "hpmap_width", "100%"), $gpxmap);
			$gpxmap = str_replace("%MAP_CP_HEIGHT%", self::dim($pars, "cpmap_height", "", "250px"), $gpxmap);

			// Fichiers GPX et style de carte indiqués dans la balise (fichier.gpx:style)
			$styleInTag = '';
			if (strpos($gpxfiles, ":")) {
				$ecmd       = explode(":", $gpxfiles);
				$algpx      = explode(",", $ecmd[0]);
				$styleInTag = (string) preg_replace('/[^A-Za-z0-9_ \-]/', '', $ecmd[1] ?? '');
			} else {
				$algpx = explode(",", $gpxfiles);
			}

			// Dossier des fichiers GPX (disque et URL)
			$gpxSub = trim((string) $pars->get("gpxpath"), "/\\");
			$gpxDir = JPATH_ROOT . "/images/" . $gpxSub . "/";
			$gpxUrl = $rootUrl . "/images/" . $gpxSub . "/";

			// Carte de photos : les éléments de la balise sont des dossiers de photos (dans le dossier des photos), pas des fichiers GPX
			$photoFolders = [];
			if ($photoMode) {
				$photoFolders = array_values(array_unique(array_filter(array_map([self::class, 'cleanFolder'], $algpx), static fn ($f) => $f !== '')));
				if ($photoFolders === []) {
					$article->text = str_replace($tagAndContents, '', $article->text);
					continue;
				}
				$algpx     = [];
				$requested = [];
				// Pas de trace : photos placées d'après leurs coordonnées GPS, ni téléchargement ni avertissement GPX
				$pars->set("geoimg", 1);
				$pars->set("downloadgpx", 0);
				$pars->set("disclaimer", 0);
			}

			if (!$photoMode) {
			// Un dossier (dossier/ ou dossier/*) est remplacé par tous les fichiers .gpx qu'il contient
			$expanded = [];
			foreach ($algpx as $entry) {
				$list = self::expandFolder($entry, $gpxDir);
				if ($list === null) {
					$expanded[] = $entry;
				} else {
					array_push($expanded, ...$list);
				}
			}
			$algpx = $expanded;

			// Fichiers exclus de l'affichage (exclude=motif1|motif2 ; jokers * et ?, majuscules ou minuscules, extension facultative)
			$exclude = trim((string) $pars->get("exclude", ""));
			if ($exclude !== '') {
				$algpx = array_values(array_filter($algpx, static fn ($f) => !self::isExcluded((string) $f, $exclude)));
				if (empty($algpx)) {
					$article->text = str_replace($tagAndContents, '', $article->text);
					continue;
				}
			}

			// Fichiers KML, KMZ, TCX, TRK, GeoJSON ou GeoPackage déjà présents : conversion en .gpx (copie gardée à côté de l'original)
			$requested = $algpx;
			$algpx     = array_map(fn ($f) => self::convertedName(self::matchCase($f, $gpxDir), $gpxDir), $algpx);

			// Sécurité : chemins relatifs au dossier des GPX (sous-dossiers permis, jamais de « .. »), uniquement des .gpx
			$algpx = array_values(array_filter(array_map([self::class, 'cleanGpxPath'], $algpx), static fn ($f) => $f !== ''));

			// Aucun fichier GPX valide : on supprime la balise
			if (empty($algpx)) {
				$lost = [];
				foreach (self::$convertErrors as $name => $why) {
					$lost[] = $name . ' : ' . Text::sprintf('GPXTM_FILEERR_CONVERT', $why);
				}
				foreach ($requested as $name) {
					if (!isset(self::$convertErrors[$name]) && !is_file($gpxDir . $name)) {
						$lost[] = $name . ' : ' . Text::sprintf('GPXTM_FILEERR_MISSING', '/images/' . ($gpxSub !== '' ? $gpxSub . '/' : '') . $name);
					} elseif (!isset(self::$convertErrors[$name]) && !preg_match('/\.gpx$/i', $name) && !Converter::isConvertible($name)) {
						$lost[] = $name . ' : ' . Text::_('GPXTM_UP_ERR_EXT');
					}
				}
				$article->text = str_replace($tagAndContents, $this->adminNote('Perlimpinpin TrackMap / ' . Text::_('GPXTM_PLG_GPXFILE'), $lost), $article->text);
				continue;
			}
			}

			// Classe de la carte : fichiers GPX nettoyés et style (indiqué dans la balise, sinon style par défaut)
			$style  = $styleInTag !== '' ? $styleInTag : (self::MAPS[(int) $pars->get("mapstyle", 1)] ?? self::MAPS[1])[1];
			$gpxmap = str_replace("%GPXVIEW%", "gpxtm-map", $gpxmap);

			$gpxmap = str_replace("%GPXFILES%", htmlspecialchars(implode(",", $algpx), ENT_QUOTES), $gpxmap);
			$gpxmap = str_replace("%GPXBASEURL%", htmlspecialchars($gpxUrl, ENT_QUOTES), $gpxmap);

			$gpx_content = "";
			$phpdatum    = [];

			// Lecture de chaque fichier GPX : contenu, date et liste des fichiers
			$fileNotes = [];
			foreach (self::$convertErrors as $name => $why) {
				$fileNotes[] = $name . ' : ' . Text::sprintf('GPXTM_FILEERR_CONVERT', $why);
			}
			foreach ($algpx as $e) {
				$temp = is_file($gpxDir . $e) && filesize($gpxDir . $e) <= 4 * self::UPLOAD_MAX ? (string) file_get_contents($gpxDir . $e) : "";
				if ($temp === "") {
					$fileNotes[] = $e . ' : ' . Text::sprintf(is_file($gpxDir . $e) ? 'GPXTM_FILEERR_EMPTY' : 'GPXTM_FILEERR_MISSING', '/images/' . ($gpxSub !== '' ? $gpxSub . '/' : '') . $e);
				}
				$phpdatum[]   = $this->read_make_date($temp);
				$gpx_content .= $temp;
			}

			// Correction facultative « altitudes du terrain » : demandée une seule fois à l'IGN par le serveur, puis relue dans
			// un fichier « .ign.json » rangé dans un dossier « ign » du dossier racine des fichiers GPX (voir Helper/Elevation.php)
			$ignOk    = false;
			$ignNotes = [];
			if ($pars->get('eleign') == 1) {
				foreach ($algpx as $e) {
					if (Elevation::ensure($gpxDir . $e, $gpxDir . Elevation::cacheRelative($e))) {
						$ignOk = true;
					} else {
						// fichier sans trace (waypoints seuls, comme un KML de repères) : rien à corriger, donc pas de message
						if (Elevation::$reason !== 'NOTRACK') {
							$ignNotes[] = $e . ' : ' . Text::sprintf('GPXTM_ELEERR_' . Elevation::$reason, Elevation::$detail);
						}
					}
				}
			}

			// URL du premier fichier GPX
			$gpxhttppath = $gpxUrl . implode("/", array_map("rawurlencode", explode("/", $algpx[0] ?? "")));
			$gpxmap = str_replace("%GPXHREF%", htmlspecialchars($gpxhttppath, ENT_QUOTES, 'UTF-8'), $gpxmap);

			// Construction de l'avertissement (disclaimer) si activé
			if ($pars->get("disclaimer") == 1) {
				if (($phpdatum[0] ?? "") != "" && ($dat = date_create($phpdatum[0]))) {
					// Avertissement avec l'année de la randonnée
					$disclaimer = "<small>" . $tr("GPXTM_JAAR_WANDELING") . date_format($dat, ' Y') . $tr("GPXTM_DISCLAIMER") . "</small>";
				} else {
					// Avertissement sans année
					$disclaimer = "<small>" . $tr("GPXTM_DISC_ZONDER_JAAR") . "</small>";
				}
			} else {
				$disclaimer = "";
			}

			// Bouton de téléchargement du GPX (texte et couleur réglables)
			if ($pars->get("downloadgpx") == 1) {
				$btnText = trim(strip_tags((string) $pars->get("downloadtext", "")));
				if ($btnText === '') {
					$btnText = $tr("GPXTM_DOWNLOAD");
				}
				$btnColor = (string) preg_replace('/[^#0-9a-zA-Z]/', '', (string) $pars->get("downloadcolor", ""));
				if ($btnColor === '') {
					$btnColor = '#1a73e8';
				}
				// Un bouton par fichier GPX de la balise ; avec plusieurs fichiers, le nom du fichier est ajouté au texte
				$downloadgpx = "";
				$dlFiles     = array_values(array_filter($algpx, static fn ($f) => (string) $f !== ""));
				if ($dlFiles === []) {
					$dlFiles = [""];
				}
				foreach ($dlFiles as $dlFile) {
					$dlUrl   = $dlFile === "" ? $gpxhttppath : $gpxUrl . implode("/", array_map("rawurlencode", explode("/", (string) $dlFile)));
					$dlLabel = $btnText . (\count($dlFiles) > 1 ? " : " . preg_replace('/\.gpx$/i', '', basename((string) $dlFile)) : "");
					$downloadgpx .= "<a class=\"gpxtm-download\" href=\"" . htmlspecialchars($dlUrl, ENT_QUOTES, 'UTF-8') . "\" download style=\"display:inline-block;margin:0 6px 6px 0;padding:.45em 1.1em;border-radius:4px;background:"
						. $btnColor . ";color:" . self::contrastColor($btnColor) . ";text-decoration:none;font-weight:600;line-height:1.2\">"
						. htmlspecialchars($dlLabel, ENT_QUOTES, 'UTF-8') . "</a>";
				}
				$downloadgpx .= "  " . $disclaimer;
				$gpxmap = str_replace("%GPXDOWN%", $downloadgpx, $gpxmap);
			} else {
				$gpxmap = str_replace("%GPXDOWN%", "", $gpxmap);
			}

			// Gestion des graphiques : dénivelé (hp), pente (sp), vitesse (vp) et graphique combiné (cp)
			$hasEle  = strpos($gpx_content, "<ele>") !== false || $ignOk;
			// Heures ou vitesses : on les cherche à partir du premier point de trace ou de route (l'heure du bloc <metadata>
			// d'un fichier sans horodatage des points ne compte pas ; sinon le graphique de vitesse apparaîtrait vide)
			$ptPos = [];
			foreach (['<trkpt', '<rtept'] as $ptTag) {
				$ptFound = strpos($gpx_content, $ptTag);
				if ($ptFound !== false) {
					$ptPos[] = $ptFound;
				}
			}
			$ptStart = $ptPos ? min($ptPos) : 0;
			$hasTime = strpos($gpx_content, "<time>", $ptStart) !== false || strpos($gpx_content, "<speed>", $ptStart) !== false;
			// Avec le graphique combiné, les graphiques séparés ne s'affichent que si la balise les demande
			$combined = $pars->get("showcombined") == 1;
			$graphs  = [
				'hp' => [$pars->get("showelevation") == 1 && $hasEle && (!$combined || isset($explicit['showelevation'])), 'hpmap'],
				'sp' => [$pars->get("showslope") == 1 && $hasEle && (!$combined || isset($explicit['showslope'])), 'spmap'],
				'vp' => [$pars->get("showspeed") == 1 && $hasTime && (!$combined || isset($explicit['showspeed'])), 'vpmap'],
				'cp' => [$pars->get("showcombined") == 1 && ($hasEle || $hasTime), 'cpmap'],
			];
			$extraGraphs = "";

			foreach ($graphs as $suffix => [$wanted, $dimKey]) {
				$idAttr = 'id="' . $mapid . '_' . $suffix . '"';

				if (strpos($gpxmap, $idAttr) !== false) {
					// Le modèle contient ce graphique : on le masque s'il n'est pas demandé
					// (ou si le fichier GPX n'a pas les données nécessaires)
					if (!$wanted) {
						$gpxmap = str_replace($idAttr, 'id="' . $mapid . '_' . $suffix . '_off" hidden', $gpxmap);
					}
				} elseif ($wanted) {
					// Le modèle ne le contient pas : on l'ajoute sous la carte
					$gWidth  = self::dim($pars, $dimKey . "_width", "hpmap_width", "100%");
					$gHeight = self::dim($pars, $dimKey . "_height", $dimKey === 'cpmap' ? "" : "hpmap_height", $dimKey === 'cpmap' ? "250px" : "150px");
					$extraGraphs .= "<div id=\"" . $mapid . "_" . $suffix . "\" style=\"margin-left:auto;margin-right:auto;width:"
						. $gWidth . ";height:" . $gHeight . "\"></div>\n";
				}
			}

			$gpxmap .= $extraGraphs;

			// Informations de la trace au-dessus de la carte (modèle tmpl-complet) : liste des éléments à afficher
			$barItems = [];
			foreach (self::BAR as $barKey => $barDefault) {
				if ($pars->get("bar_" . $barKey, $barDefault) == 1) {
					$barItems[] = $barKey;
				}
			}
			// Zone d'informations au-dessus de la carte : données du parcours (showtrackinfo) et/ou cadre de difficulté (showdifficulty)
			$showInfo = $pars->get("showtrackinfo", 0) == 1;
			$showDiff = $pars->get("showdifficulty", 0) == 1;
			// Modèle sans zone d'informations : elle est ajoutée au-dessus de la carte quand la balise le demande
			if (strpos($gpxmap, 'id="' . $mapid . 'trackinfo"') === false && ((isset($explicit['showtrackinfo']) && $showInfo) || $showDiff)) {
				$gpxmap = '<div id="' . $mapid . 'trackinfo" class="gpxtm-trackinfo" style="width:' . $mapW . '"></div>' . "\n" . $gpxmap;
			}
			$gpxmap = str_replace('id="' . $mapid . 'trackinfo"', 'id="' . $mapid . 'trackinfo" data-items="' . implode(',', $barItems) . '" data-info="' . ($showInfo ? '1' : '0') . '" data-diff="' . ($showDiff ? '1' : '0') . '"', $gpxmap);

			// Zone masquée si aucune des deux options n'est activée
			if (!$showInfo && !$showDiff) {
				$gpxmap = str_replace('id="' . $mapid . 'trackinfo"', 'id="' . $mapid . 'trackinfo_off" hidden', $gpxmap);
			}

			// Réglages JSON de chaque graphique demandé (attribut data-gpxtm-chart lu par js/gpxtm-charts.js)
			$jsonFlags = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;
			$fill      = (float) $pars->get("satprofile");
			$fill      = ($fill > 0 && $fill <= 1) ? $fill : 0.3;
			$chartOpts = [
				'hp' => ['curves' => ['h'], 'fill' => $fill, 'gcols' => $gcolList],
				'sp' => ['curves' => ['s'], 'gcols' => $gcolList],
				'vp' => ['curves' => ['v'], 'gcols' => $gcolList],
			];

			if ($graphs['cp'][0]) {
				$curvesRaw = $pars->get("combcurves", ['h', 's', 'v']);
				if (\is_array($curvesRaw)) {
					$curvesRaw = implode(",", $curvesRaw);
				}
				$curves = array_values(array_intersect(['h', 's', 'v'], array_map('trim', explode(",", strtolower((string) $curvesRaw)))));
				if (empty($curves)) {
					$curves = ['h', 's', 'v'];
				}

				// Couleur (vide = couleur de la trace) et forme de la ligne de chaque courbe
				$defaultLines = ['h' => 'solid', 's' => 'dashed', 'v' => 'dotted'];
				$curveStyles  = [];
				foreach ($defaultLines as $key => $defaultLine) {
					$color = (string) preg_replace('/[^#0-9a-zA-Z]/', '', (string) $pars->get("cpcolor_" . $key, ""));
					if (\in_array(strtolower($color), ['none', 'transparent'], true)) {
						$color = '';
					}
					$line = self::LINE_STYLES[strtolower((string) $pars->get("cpline_" . $key, ""))] ?? $defaultLine;
					$curveStyles[$key] = ['color' => $color, 'line' => $line];
				}

				$chartOpts['cp'] = ['curves' => $curves, 'styles' => $curveStyles, 'selectable' => true, 'gcols' => $gcolList];
			}

			foreach ($chartOpts as $suffix => $chartOpt) {
				if ($graphs[$suffix][0]) {
					$gpxmap = str_replace('id="' . $mapid . '_' . $suffix . '"', 'id="' . $mapid . '_' . $suffix . '" data-gpxtm-chart=\'' . json_encode($chartOpt, $jsonFlags) . '\'', $gpxmap);
				}
			}

			// Dossier des images (disque et URL ; l'URL est aussi utilisée par le JavaScript)
			$imgSub = trim((string) $pars->get("gpximagepath"), "/\\");
			$imgDir = JPATH_ROOT . "/images/" . $imgSub . "/";
			$imgUrl = $rootUrl . "/images/" . $imgSub . "/";

			// Traitement des images si l'affichage ou la géolocalisation est activé
			$showimages = "";
			$geotagged  = "";
			// Affichage facultatif des photos par Perlimpinpin Gallery (onglet « Perlimpinpin Gallery ») : seulement si le réglage est activé,
			// que Perlimpinpin Gallery est installé et activé et qu'un dossier de photos existe ; sinon l'affichage habituel est conservé
			$sigplusHtml = "";
			$sigplusNote = "";
			if ($pars->get("sigplus") == 1) {
				$sigplusHtml = $this->sigplusGallery($algpx, $imgSub, $pars, $photoFolders);
				// Si la galerie n'a pas pu être faite, les administrateurs voient pourquoi (les visiteurs ne voient rien de plus,
				// pas même dans le code source de la page)
				if ($sigplusHtml === "" && $this->sigplusNotes !== [] && self::isAdminUser()) {
					$sigplusNote = "\n<!-- Perlimpinpin TrackMap Perlimpinpin Gallery : " . self::publicComment(implode(' | ', $this->sigplusNotes)) . " -->\n";
					if (self::$diag) {
						$sigplusNote .= '<div class="alert alert-warning" role="alert"><strong>Perlimpinpin TrackMap / Perlimpinpin Gallery</strong> (' . htmlspecialchars(Text::_('GPXTM_SPERR_ADMINONLY'), ENT_QUOTES, 'UTF-8') . ')<br>' . implode('<br>', array_map(static fn ($n) => htmlspecialchars($n, ENT_QUOTES, 'UTF-8'), $this->sigplusNotes)) . '</div>' . "\n";
					}
				}
			}

			if ($pars->get("showimages") == 1 || $pars->get("geoimg") == 1 || $sigplusHtml !== "") {
				$geotagged  = "\n<div hidden id=\"" . $mapid . "_img\">";
				// Coins arrondis des photos sous la carte (photo_radius, en pixels ; 0 = inchangé)
				$photoRadius = max(0, min(60, (int) $pars->get("photo_radius", 0)));
				$showimages = "\n<div class=\"gpxtm-photos" . ($photoRadius > 0 ? " gpxtm-photos-round\" style=\"--gpxtm-photo-radius:" . $photoRadius . "px" : "") . "\"><div class=\"gpxtmrow\">\n";

				$this->photoNotes = [];
				foreach ($photoMode ? $photoFolders : $algpx as $e) {
					[$htmlImages, $htmlGeo] = $this->processImages($e, $imgDir, $imgUrl, $gpxDir, $gpxUrl, $pars, $photoMode);
					// Avec Perlimpinpin Gallery, les photos sous la carte sont celles de la galerie : on garde seulement les photos géolocalisées
					$showimages .= $sigplusHtml !== "" ? "" : $htmlImages;
					$geotagged  .= $htmlGeo;
				}

				$showimages .= $sigplusHtml . "</div></div>\n";
				$geotagged  .= "</div>\n";
			}
			$showimages = ($showimages ?? "") . ($photoMode ? $this->adminNote('Perlimpinpin TrackMap / ' . Text::_('GPXTM_PLG_PHOTOS'), $this->photoNotes) : '') . $sigplusNote . $this->adminNote('Perlimpinpin TrackMap / ' . Text::_('GPXTM_PLG_ELEIGN'), $ignNotes);
			$showimages = $this->adminNote('Perlimpinpin TrackMap / ' . Text::_('GPXTM_PLG_GPXFILE'), $fileNotes) . $showimages;

			// Valeurs par défaut issues des réglages de l'administration, rangées dans les attributs data-* de la carte.
			// Les variables saisies dans l'article (ou dans les variables par défaut) les remplacent.
			$yesNo = static fn ($v) => $v == 1 ? "true" : "false";
			$base  = [
				'bildpfad'              => $imgUrl,
				'gpxpfad'               => $gpxUrl,
				'doclang'               => $doclang,
				'shtrh'                 => $yesNo($pars->get("showclickalt", 0)),
				'currentlocationbutton' => $yesNo($pars->get("usenavigator")),
				'shtrstart'             => $yesNo($pars->get("showstart")),
				'shtrziel'              => $yesNo($pars->get("showfinish")),
				'legende'               => $yesNo($pars->get("phpLegende")),
				'fullscreenbutton'      => $yesNo($pars->get("phpFullscreenbutton")),
				'recenter'              => $yesNo($pars->get("recenter", 0)),
				'scrollwheelzoom'       => $yesNo($pars->get("scrollwheelzoom", 1)),
				'files'                 => implode(",", $algpx),
				'style'                 => $style,
			];
			if ($photoMode) {
				$base['photomap'] = '1';
			}

			// Toutes les cartes disponibles sont proposées (IGN comprise), sauf choix contraire (variable maps)
			$mapsChoice = $pars->get("maps", []);
			if (\is_string($mapsChoice)) {
				$mapsChoice = array_filter(explode(',', $mapsChoice), 'strlen');
			}
			$mapsChoice = array_values(array_unique(array_filter(array_map('intval', (array) $mapsChoice), static fn ($i) => isset(self::MAPS[$i]))));
			if (!empty($mapsChoice) && \count($mapsChoice) < \count(self::MAPS)) {
				$base['maplist'] = implode(',', array_map(static fn ($i) => self::MAPS[$i][0], $mapsChoice));
			}

			// Options oui/non des informations de la trace et des waypoints
			foreach (self::SWITCHES as $switch => $switchDefault) {
				$base[$switch] = $yesNo($pars->get($switch, $switchDefault));
			}

			// Feuille « Imprimer / PDF » : adresse du QR code et titre par défaut (texte libre, sans caractères de commande)
			foreach (['printurl', 'printtitle'] as $printText) {
				$printVal = trim((string) preg_replace('/[[:cntrl:];]/u', '', (string) $pars->get($printText, "")));
				if ($printVal !== '') {
					$base[$printText] = $printVal;
				}
			}

			// Durée estimée des traces sans horodatage : vitesses de remplacement (0 = valeurs de l'activité)
			foreach (['estspeed' => 100, 'estclimb' => 5000] as $estName => $estMax) {
				$estVal = max(0, min($estMax, (float) $pars->get($estName, 0)));
				if ($estVal > 0) {
					$base[$estName] = (string) $estVal;
				}
			}

			// Animation du parcours : vitesse de départ de la lecture (0.5, 1, 2, 4 ou 8)
			$replaySpeed = (string) $pars->get('replayspeed', '1');
			$base['replayspeed'] = \in_array($replaySpeed, ['0.5', '1', '2', '4', '8'], true) ? $replaySpeed : '1';

			// Animation du parcours : durée de la lecture complète (5 à 600 s)
			$base['replayduration'] = (string) max(5, min(600, (int) $pars->get('replayduration', 60)));

			// Icône des waypoints par défaut (nom d'un fichier du dossier icons, sans extension)
			$iconName = strtolower(trim((string) preg_replace('/[^A-Za-z0-9_]/', '', (string) $pars->get("defaulticon", ""))));
			if ($iconName !== '') {
				$base['defaulticon'] = $iconName;
			}

			// Lissage des courbes des graphiques (0 à 10)
			foreach (['smoothele', 'smoothslope', 'smoothspeed'] as $smooth) {
				$base[$smooth] = (string) max(0, min(10, (int) $pars->get($smooth, 0)));
			}

			// Correction facultative des altitudes (fermeture de boucle, altitudes du terrain IGN)
			$base['eleloop'] = $yesNo($pars->get('eleloop', 0));
			$base['eleign']  = $ignOk ? 'true' : 'false';

			// Épaisseur de la trace
			if ($pars->get("trackwidth") > 0) {
				$base['twidth'] = (string) (float) $pars->get("trackwidth");
			}

			// Opacité du remplissage du profil d'altitude
			$satprofile = (float) $pars->get("satprofile");
			if ($satprofile > 0 && $satprofile <= 1) {
				$base['profilfillopac'] = (string) $satprofile;
			}

			// Couleurs des traces : la première est celle de l'administration (profilecolor)
			$firstColor = (string) preg_replace('/[^#0-9a-zA-Z]/', '', (string) $pars->get("profilecolor"));
			$palette    = [$firstColor !== '' ? $firstColor : '#ff0000', '#00ff00', '#0000ff', '#eeee00', '#ff00ff', '#00ffff', '#000000'];

			// Couleurs choisies dans la balise (colors=#ff0000,#0000ff) : une couleur par fichier GPX, dans l'ordre ;
			// les fichiers suivants reprennent les couleurs par défaut
			$custom = array_values(array_filter(explode(",", (string) $pars->get("colors", "")), static fn ($c) => $c !== ''));

			if (!empty($custom)) {
				$palette = array_merge($custom, \array_slice($palette, \count($custom)));
			} elseif ($pars->get("difcolors", 0) == 1 && !isset($explicit['profilecolor'])) {
				// Sinon chaque fichier GPX de la page reçoit une couleur différente : on décale la liste
				// selon le nombre de fichiers déjà affichés. Les graphiques reprennent la couleur de leur trace.
				$shift   = self::$colorOffset % \count($palette);
				$palette = array_merge(\array_slice($palette, $shift), \array_slice($palette, 0, $shift));
			}
			self::$colorOffset += \count($algpx);

			$base['tcols'] = implode(",", $palette);

			// Liserés de la carte et des graphiques (couleur vide = couleur de la trace)
			foreach (['map', 'chart', 'legend', 'legendbelow', 'replay'] as $frameKey) {
				if ($pars->get($frameKey . "frame", 0) == 1) {
					$base[$frameKey . 'frame']       = '1';
					$base[$frameKey . 'framecolor']  = (string) $pars->get($frameKey . "frame_color", "");
					$base[$frameKey . 'framewidth']  = (string) $pars->get($frameKey . "frame_width", ($frameKey === 'map' ? "3" : "2"));
					$base[$frameKey . 'frameradius'] = (string) $pars->get($frameKey . "frame_radius", (\in_array($frameKey, ['legend', 'legendbelow', 'replay'], true) ? "8" : "12"));
				}
			}

			// Cadre « Données du parcours » : couleur (vide = couleur de la trace), épaisseur et coins arrondis
			$base['infoframe']       = $pars->get("infoframe", 1) == 1 ? '1' : '0';
			$base['diffframe']       = $pars->get("diffframe", 1) == 1 ? '1' : '0';
			$base['diffframecolor']  = (string) $pars->get("diffframe_color", "");
			$base['diffframewidth']  = (string) $pars->get("diffframe_width", "2");
			$base['diffframeradius'] = (string) $pars->get("diffframe_radius", "14");
			$base['infoframecolor']  = (string) $pars->get("infoframe_color", "");
			$base['infoframewidth']  = (string) $pars->get("infoframe_width", "2");
			$base['infoframeradius'] = (string) $pars->get("infoframe_radius", "14");

			// Tableau des traces d'un dossier (tracktable=1) : colonnes, tri et filtres ; il calcule aussi la difficulté de chaque trace
			$showTable = $pars->get("tracktable", 0) == 1;
			if ($showTable) {
				$base['tracktable'] = '1';
				$base['tablecols']  = (string) $pars->get("tablecols", "name,date,act,dist,gain,dur,diff,gpx");
				$tableSort = (string) $pars->get("tablesort", "none");
				$base['tablesort']   = $tableSort === 'none' ? '' : $tableSort;
				$base['tabledesc']   = $pars->get("tabledesc", 0) == 1 ? '1' : '0';
				$base['tablefilter'] = $pars->get("tablefilter", 1) == 1 ? '1' : '0';
			}

			// Indice de difficulté (cadre « Difficulté » au-dessus de la carte) : activité et réglages du calcul
			if ($pars->get("showdifficulty", 0) == 1 || $showTable || $pars->get("esttime", 0) == 1 || ($data['esttime'] ?? '') === 'true') {
				$base['difficulty'] = $pars->get("showdifficulty", 0) == 1 ? '1' : '0';
				$base['activity']   = (string) $pars->get("activity", "auto");
				$base['activitydefault'] = (string) $pars->get("activity_default", "none");
				foreach (['road', 'hike', 'curve', 'gravel', 'mtb', 'run', 'levels'] as $diffKey) {
					$diffVal = (string) $pars->get("diff_" . $diffKey, "");
					if ($diffVal !== '') {
						$base['diff' . $diffKey] = $diffVal;
					}
				}
				// Administrateurs connectés : le cadre explique pourquoi la difficulté ne peut pas être calculée
				// (indépendant du bouton « Outils de diagnostic » : c'est un réglage à corriger, pas un détail technique)
				try {
					if (Factory::getApplication()->getIdentity()->authorise('core.admin')) {
						$base['diffdiag'] = '1';
					}
				} catch (\Throwable $e) {
					// pas d'identité disponible : aucun message
				}
			}

			// Couleurs des graphiques (sinon ils reprennent la couleur de leur trace)
			if (!empty($gcolList)) {
				$base['gcols'] = implode(",", $gcolList);
			}

			// Les variables de la balise remplacent les valeurs par défaut
			// Administrateurs : le script de la carte compare sa version à celle du plugin (fichier JavaScript resté en cache)
			if (self::$diag && Factory::getApplication()->getIdentity()->authorise('core.admin')) {
				$base['gpxtmver'] = self::VERSION;
			}

			$data = array_merge($base, $data);

			// Coordonnées de centrage (latitude, longitude, rayon en km) : data-center
			if ($center !== "") {
				$data['center'] = $center;
			}

			// Attributs data-* ajoutés à la division de la carte : le moteur les lit pour cette carte seulement
			// Noms des attributs data-* en anglais (les variables de la balise gardent leurs noms d'origine)
			$dataNames = ['gpxpfad' => 'gpxpath', 'bildpfad' => 'imgpath', 'gpxrouten' => 'gpxroutes', 'gpxwegpunkte' => 'gpxwaypoints', 'groesseminibild' => 'thumbsize', 'legende_info' => 'legend_info', 'legende_bas' => 'legend_bas', 'legende_trk' => 'legend_trk', 'legende_rte' => 'legend_rte', 'legende_wpt' => 'legend_wpt', 'legende' => 'legend', 'shtrziel' => 'shtrfinish', 'showmaptypecontroll' => 'layercontrol', 'scrollwheelzoom' => 'scrollzoom', 'currentlocationbutton' => 'locatebutton'];
			$attrs = "";
			foreach ($data as $dataName => $dataValue) {
				$dataName = $dataNames[strtolower((string) $dataName)] ?? $dataName;
				$attrs .= " data-" . $dataName . "=\"" . htmlspecialchars((string) $dataValue, ENT_QUOTES, 'UTF-8') . "\"";
			}
			$needle = 'id="' . $mapid . '"';
			$pos    = strpos($gpxmap, $needle);
			if ($pos !== false) {
				$gpxmap = substr_replace($gpxmap, $needle . $attrs, $pos, \strlen($needle));
			}

			// Réglages communs à toutes les cartes de la page (une seule fois) : accord du visiteur, langue et textes
			$config = "";
			if (!self::$configDone) {
				self::$configDone = true;
				$keys   = ['dist' => 'DIST', 'alt' => 'ALT', 'gain' => 'GAIN', 'gainpos' => 'GAINPOS', 'lossneg' => 'LOSSNEG', 'slope' => 'SLOPE', 'slopeavg' => 'SLOPEAVG', 'slopeup' => 'SLOPEUP', 'slopedown' => 'SLOPEDOWN', 'speed' => 'SPEED', 'pace' => 'PACE', 'dur' => 'DUR', 'moving' => 'MOVING',
					'elapsed' => 'ELAPSED', 'time' => 'TIME', 'start' => 'START', 'finish' => 'FINISH', 'hr' => 'HR', 'cad' => 'CAD', 'temp' => 'TEMP', 'coord' => 'COORD',
					'avgspeed' => 'AVGSPEED', 'avgspeedmov' => 'AVGSPEEDMOV', 'avgpace' => 'AVGPACE', 'avgpacemov' => 'AVGPACEMOV', 'fullscreen' => 'FULLSCREEN',
					'locate' => 'LOCATE', 'lbClose' => 'LB_CLOSE', 'lbPrev' => 'LB_PREV', 'lbNext' => 'LB_NEXT', 'estdur' => 'ESTDUR', 'estTip' => 'ESTTIP', 'estFlat' => 'ESTFLAT', 'estTime' => 'ESTTIME', 'replayPlay' => 'REPLAYPLAY', 'replayPause' => 'REPLAYPAUSE', 'replaySpeed' => 'REPLAYSPEED', 'selection' => 'SELECTION', 'print' => 'PRINT', 'printGo' => 'PRINTGO', 'printClose' => 'PRINTCLOSE', 'printScan' => 'PRINTSCAN', 'printed' => 'PRINTED', 'recenter' => 'RECENTER', 'consentQ' => 'CONSENT_Q', 'consentNo' => 'CONSENT_NO', 'nodata' => 'NODATA', 'nophoto' => 'NOPHOTO', 'nomap' => 'NOMAP',
					'dataTitle' => 'DATATITLE', 'diffTitle' => 'DIFFTITLE', 'lvl1' => 'LVL1', 'lvl2' => 'LVL2', 'lvl3' => 'LVL3', 'lvl4' => 'LVL4', 'lvl5' => 'LVL5', 'lvl6' => 'LVL6',
					'actroad' => 'ACT_ROAD', 'actgravel' => 'ACT_GRAVEL', 'actmtb' => 'ACT_MTB', 'acthike' => 'ACT_HIKE', 'actrun' => 'ACT_RUN', 'pill1' => 'PILL1', 'pill2' => 'PILL2', 'pill3' => 'PILL3', 'pill4' => 'PILL4', 'pill5' => 'PILL5', 'pill6' => 'PILL6', 'diffNoAct' => 'DIFF_NOACT', 'diffNoData' => 'DIFF_NODATA',
					'waypoints' => 'WAYPOINTS', 'zoomIn' => 'ZOOMIN', 'zoomOut' => 'ZOOMOUT', 'showAll' => 'SHOWALL', 'pick' => 'PICK', 'tblName' => 'TBL_NAME', 'tblDate' => 'TBL_DATE', 'tblAct' => 'TBL_ACT', 'tblAllAct' => 'TBL_ALLACT', 'tblUnknown' => 'TBL_UNKNOWN', 'tblAllLvl' => 'TBL_ALLLVL', 'tblSearch' => 'TBL_SEARCH', 'tblNone' => 'TBL_NONE', 'tblCount' => 'TBL_COUNT', 'tblZoom' => 'TBL_ZOOM'];
				$texts = [];
				foreach ($keys as $jsKey => $langKey) {
					$texts[$jsKey] = $tr("GPXTM_JS_" . $langKey);
				}
				$texts['recenter'] = $tr("GPXTM_RECENTER_TIP");
				$texts['curveH']   = $tr("GPXTM_CP_ELE");
				$texts['curveS']   = $tr("GPXTM_CP_SLOPE");
				$texts['curveV']   = $tr("GPXTM_CP_SPEED");
				$texts['none']     = $tr("GPXTM_CP_NONE");
				$texts['follow']   = $tr("GPXTM_CP_FOLLOW");
				$texts['auto']     = $tr("GPXTM_CP_AUTO");
				$config = "<script>window.GPXTM_CONFIG=" . json_encode([
					'consent' => $pars->get("phpBestaetigung", 1) == 1,
					'iconUrl' => $plgUrl . '/icons/',
					'lang'    => $doclang,
					't'       => $texts,
				], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . ";</script>";
			}

			// Administrateurs : contrôle indépendant du fichier JavaScript (qui peut être resté en cache ou ne pas se charger)
			$adminCheck = "";
			if (self::$diag && Factory::getApplication()->getIdentity()->authorise('core.admin')) {
				$adminCheck = "<script>window.addEventListener('load',function(){var e=document.getElementById(" . json_encode($mapid) . ");if(!e){return;}var m='';"
					. "if(!window.L){m='Leaflet n\\u2019est pas charg\\u00e9 sur cette page.';}"
					. "else if(!window.GPXTM){m='le script gpxtm.js n\\u2019est pas charg\\u00e9 sur cette page (ou une erreur JavaScript l\\u2019arr\\u00eate).';}"
					. "else if(window.GPXTM_JS_VERSION!==" . json_encode(self::VERSION) . "){m='le script charg\\u00e9 est en version '+(window.GPXTM_JS_VERSION||'ant\\u00e9rieure \\u00e0 2.13.8')+', le plugin install\\u00e9 est en version ' + " . json_encode(self::VERSION) . " + '. Videz le cache du navigateur, celui de Joomla et celui de l\\u2019h\\u00e9bergeur (LiteSpeed, minification JavaScript).';}"
					. "if(m){var d=document.createElement('div');d.className='alert alert-warning';d.textContent='Perlimpinpin TrackMap (visible des administrateurs) : '+m;e.parentNode.insertBefore(d,e);}});</script>";
			}

			// Assemblage final : carte + images + réglages + images géolocalisées
			$gpxmap = $gpxmap . $showimages . $config . $adminCheck . $geotagged;

			// Remplacement de la balise dans l'article par la carte
			$article->text = str_replace($tagAndContents, $gpxmap, $article->text);
		}
	}

	// ---------- Intégration facultative de Perlimpinpin Gallery (anciennement SIG-Plus) ----------

	// Élément du plugin de galerie installé et activé : « perlimpinpingallery » (depuis la 2.0.0 de la galerie),
	// sinon « sigplus » (ancien nom) ; null si aucun des deux n'est activé.
	public static function galleryElement(): ?string
	{
		foreach (['perlimpinpingallery', 'sigplus'] as $element) {
			if (PluginHelper::isEnabled('content', $element)) {
				return $element;
			}
		}

		return null;
	}

	// Le plugin de galerie (Perlimpinpin Gallery, ou SIG-Plus avant son renommage) est-il installé et activé ?
	public static function sigplusAvailable(): bool
	{
		return self::galleryElement() !== null;
	}

	// Vrai si le visiteur est un administrateur connecté (droit core.admin) ; faux sans identité
	private static function isAdminUser(): bool
	{
		try {
			$user = Factory::getApplication()->getIdentity();

			return $user !== null && $user->authorise('core.admin');
		} catch (\Throwable $e) {
			return false;
		}
	}

	// Texte d'un commentaire HTML (code source de la page), réservé aux administrateurs : sans balises, sans « -- » et sans le chemin du serveur
	private static function publicComment(string $text): string
	{
		$text = strip_tags($text);
		$root = str_replace('\\', '/', JPATH_ROOT);
		$text = str_replace([JPATH_ROOT, $root], '', $text);
		$text = (string) preg_replace('#/(?:home|var|srv|usr|opt|data|mnt|www|htdocs|public_html)/[^\s|;,)\'"]*#i', '[chemin du serveur]', $text);

		return str_replace('--', '- -', $text);
	}

	// Construit la galerie Perlimpinpin Gallery des photos d'une ou plusieurs traces ; renvoie « » si elle n'est pas possible.
	// Ne modifie rien d'autre : sans Perlimpinpin Gallery, sans dossier de photos ou en cas d'erreur, Perlimpinpin TrackMap garde son affichage.
	// Remarques de diagnostic : commentaire HTML et encadré orange visibles seulement des administrateurs connectés
	private function adminNote(string $title, array $notes): string
	{
		if ($notes === []) {
			return '';
		}

		// Ni commentaire HTML ni encadré pour les visiteurs : seuls les administrateurs connectés reçoivent ces remarques
		if (!self::isAdminUser()) {
			return '';
		}

		$out = "\n<!-- " . self::publicComment($title . ' : ' . implode(' | ', $notes)) . " -->\n";

		if (self::$diag) {
			$out .= '<div class="alert alert-warning" role="alert"><strong>' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8') . '</strong> (' . htmlspecialchars(Text::_('GPXTM_SPERR_ADMINONLY'), ENT_QUOTES, 'UTF-8') . ')<br>'
				. implode('<br>', array_map(static fn ($n) => htmlspecialchars($n, ENT_QUOTES, 'UTF-8'), $notes)) . '</div>' . "\n";
		}

		return $out;
	}

	private array $sigplusNotes = [];

	// Messages de la carte de photos (photomap=1), montrés aux administrateurs
	private array $photoNotes = [];

	private function sigplusGallery(array $algpx, string $imgSub, Registry $pars, array $photoFolders = []): string
	{
		$this->sigplusNotes = [];

		if (!self::sigplusAvailable()) {
			$this->sigplusNotes[] = Text::_('GPXTM_SPERR_OFF');

			return '';
		}

		try {
			// Dossier de base de la galerie : les chemins de sa balise {gallery} se comptent à partir de ce dossier
			$sp   = PluginHelper::getPlugin('content', (string) self::galleryElement());
			$base = trim(str_replace('\\', '/', (string) (new Registry($sp->params ?? ''))->get('base_folder', 'images')), '/');
			if ($base === '' || preg_match('#^([a-zA-Z]:|/)#', (string) (new Registry($sp->params ?? ''))->get('base_folder', 'images'))) {
				return ''; // dossier de base absolu ou vide : on ne devine pas
			}

			// Dossiers de photos : celui donné dans la balise, sinon un dossier portant le nom du fichier GPX
			$explicit = self::cleanFolder((string) $pars->get('sigplus_folder'));
			$gpxSub   = trim((string) $pars->get('gpxpath'), '/\\');
			$folders  = [];
			if ($explicit !== '') {
				// Le dossier se compte à partir de /images, puis du dossier des fichiers GPX, puis du dossier des photos
				$tried = [];
				foreach (['', $gpxSub, $imgSub] as $root) {
					$candidate = trim($root . '/' . $explicit, '/');
					$tried[]   = '/images/' . $candidate;
					if (is_dir(JPATH_ROOT . '/images/' . $candidate)) {
						$folders[] = $candidate;
						break;
					}
				}
				if ($folders === []) {
					$this->sigplusNotes[] = Text::sprintf('GPXTM_SPERR_NOFOLDER', implode(' , ', array_unique($tried)));
				}
			} elseif ($photoFolders !== []) {
				// Carte de photos (photomap=1) : les dossiers de la balise, cherchés dans le dossier des photos puis dans celui des GPX
				$tried = [];
				foreach ($photoFolders as $pf) {
					$found = false;
					foreach ([$imgSub, $gpxSub] as $root) {
						$candidate = trim($root . '/' . $pf, '/');
						$tried[]   = '/images/' . $candidate;
						if (is_dir(JPATH_ROOT . '/images/' . $candidate)) {
							$folders[] = $candidate;
							$found     = true;
							break;
						}
					}
				}
				if ($folders === []) {
					$this->sigplusNotes[] = Text::sprintf('GPXTM_SPERR_NOFOLDER', implode(' , ', array_unique($tried)));
				}
			} else {
				foreach ($algpx as $e) {
					$rel   = str_replace('\\', '/', $e);
					$sub   = trim(\dirname($rel), './');
					$name  = (string) preg_replace('/\.gpx$/i', '', basename($rel));
					foreach ([$imgSub, $gpxSub] as $root) {
						$candidate = trim($root . '/' . ($sub !== '' ? $sub . '/' : '') . $name, '/');
						if (is_dir(JPATH_ROOT . '/images/' . $candidate)) {
							$folders[] = $candidate;
							break;
						}
					}
				}
			}

			if ($folders === [] && $explicit === '' && $photoFolders === []) {
				$this->sigplusNotes[] = Text::_('GPXTM_SPERR_NOAUTO');
			}

			$extra = trim((string) $pars->get('sigplus_params'));
			// Défilement en boucle des images : si « sigplus_loop » vaut non, on transmet loop=0 à Perlimpinpin Gallery (sauf si loop est déjà dans les variables)
			if ($pars->get('sigplus_loop', 1) != 1 && !preg_match('/(^|\s)loop=/i', $extra)) {
				$extra = trim($extra . ' loop=0');
			}
			$html  = '';

			foreach (array_unique($folders) as $folder) {
				if (!is_dir(JPATH_ROOT . '/images/' . $folder)) {
					continue;
				}

				// Chemin relatif au dossier de base de Perlimpinpin Gallery (« images » par défaut)
				$path = 'images/' . $folder;
				if ($base === 'images') {
					$path = $folder;
				} elseif (str_starts_with($path, $base . '/')) {
					$path = substr($path, \strlen($base) + 1);
				} else {
					$this->sigplusNotes[] = Text::sprintf('GPXTM_SPERR_BASE', $base);
					continue; // la galerie est hors du dossier de base de Perlimpinpin Gallery
				}

				$tag  = '{gallery' . ($extra !== '' ? ' ' . $extra : '') . '}' . $path . '{/gallery}';
				$text = (string) HTMLHelper::_('content.prepare', $tag, null, 'plg_content_gpxtm.sigplus');

				// Si Perlimpinpin Gallery n'a pas traité la balise, on ne l'affiche pas brute
				if ($text === '' || str_contains($text, '{gallery')) {
					$this->sigplusNotes[] = Text::sprintf('GPXTM_SPERR_NOTPROCESSED', $tag);
					continue;
				}

				$html .= '<div class="gpxtm-sigplus">' . $text . '</div>' . "\n";
			}

			return $html;
		} catch (\Throwable $e) {
			$this->sigplusNotes[] = Text::sprintf('GPXTM_SPERR_ERROR', $e->getMessage());

			return '';
		}
	}


	/**
	 * Recherche les images associées à un fichier GPX et prépare leur affichage.
	 *
	 * @return array [html des images affichées, html des images géolocalisées]
	 */
	private function processImages(string $gpxfile, string $imgDir, string $imgUrl, string $gpxDir, string $gpxUrl, Registry $pars, bool $folderMode = false): array
	{
		$ei = [];

		// Placement des photos sans GPS d'après leur heure de prise de vue (photomatch=1)
		$match = null;
		if (!$folderMode && $pars->get("photomatch") == 1 && $pars->get("geoimg") == 1) {
			$pts = self::timedPoints($gpxDir . $gpxfile);
			if ($pts !== []) {
				$off   = trim((string) $pars->get("photooffset", ""));
				$match = [
					'pts' => $pts,
					'off' => $off !== '' ? (float) $off : null,
					'gap' => max(0, (int) ($pars->get("photomaxgap", "") !== '' ? $pars->get("photomaxgap") : 30)) * 60,
				];
			}
		}

		// Les photos se cherchent à côté du fichier GPX : dans le dossier des photos, puis dans celui des GPX
		$rel  = str_replace('\\', '/', $gpxfile);
		$sub  = trim(\dirname($rel), './');
		$base = $folderMode ? '' : (string) preg_replace('/\.gpx$/i', '', basename($rel));
		$seen = [];
		$base_url = [];

		// Carte de photos : toutes les photos du dossier (jpg, png, webp ; 200 au plus), dans l'ordre naturel des noms.
		// Le dossier se cherche d'abord dans celui des photos, puis dans celui des fichiers GPX (comme les photos d'un fichier GPX)
		if ($folderMode) {
			$folder   = self::cleanFolder($gpxfile);
			$tried    = [];
			$emptied  = [];
			$shown    = '';
			foreach ($folder === '' ? [] : array_unique([$imgDir, $gpxDir]) as $root) {
				$dir     = $root . $folder . '/';
				$display = '/images/' . trim(str_replace(JPATH_ROOT . '/images/', '', $dir), '/');
				$tried[] = $display;
				if (!is_dir($dir)) {
					continue;
				}
				$names = array_values(array_filter((array) scandir($dir), static fn ($f) => preg_match('/\.(jpe?g|png|webp)$/i', (string) $f) === 1 && is_file($dir . $f)));
				if ($names === []) {
					$emptied[] = $display;
					continue;
				}
				natcasesort($names);
				$url = $root === $imgDir ? $imgUrl : $gpxUrl;
				foreach (\array_slice($names, 0, self::PHOTOMAP_MAX) as $f) {
					$key            = $folder . '/' . $f;
					$ei[$key]       = self::readinfoEXIF($dir . $f, $url . implode('/', array_map('rawurlencode', explode('/', $key))), null);
					$base_url[$key] = $url;
				}
				$shown = $display;
				break;
			}
			if ($ei === []) {
				$this->photoNotes[] = $emptied !== []
					? Text::sprintf('GPXTM_PHOTOMAP_NOIMG', implode(' , ', $emptied))
					: Text::sprintf('GPXTM_PHOTOMAP_NOFOLDER', $tried !== [] ? implode(' , ', $tried) : $gpxfile);
			} elseif (array_filter($ei, static fn ($v) => $v[1] !== '') === []) {
				$this->photoNotes[] = Text::sprintf('GPXTM_PHOTOMAP_NOGPS', (string) \count($ei), $shown);
			}
		}

		foreach (array_unique([$imgDir, $gpxDir]) as $root) {
			if ($base === '' || $ei !== []) {
				break;
			}

			$dir = $root . ($sub !== '' ? $sub . '/' : '');
			$url = $root === $imgDir ? $imgUrl : $gpxUrl;

			if (!is_dir($dir)) {
				continue;
			}

			// Accepte « nom1.jpg », « nom(1).JPG », « nom-01.jpg », « nom_01.jpeg »… (jpg, jpeg, png, webp, gif ; majuscules ou minuscules)
			$found = [];
			foreach ((array) scandir($dir) as $f) {
				if (preg_match('/^' . preg_quote($base, '/') . '[\s_\-]*\(?0*(\d+)\)?\.(jpe?g|png|webp|gif)$/i', $f, $m)) {
					$found[$f] = (int) $m[1];
				}
			}
			asort($found, SORT_NUMERIC);
			$order = array_keys($found);

			// photomatch=1 (avec geoimg=1) : les photos du dossier de la trace peuvent porter n'importe quel nom ;
			// celles qui portent le nom du fichier GPX restent en premier
			if (!$folderMode && $pars->get("photomatch") == 1 && $pars->get("geoimg") == 1) {
				$others = [];
				foreach ((array) scandir($dir) as $f) {
					if (!isset($found[$f]) && preg_match('/\.(jpe?g|png|webp)$/i', (string) $f) === 1 && is_file($dir . $f)) {
						$others[] = $f;
					}
				}
				natcasesort($others);
				$order = \array_slice(array_merge($order, array_values($others)), 0, self::PHOTOMAP_MAX);
			}

			foreach ($order as $f) {
				$key = ($sub !== '' ? $sub . '/' : '') . $f;
				if (!isset($seen[$key])) {
					$seen[$key] = true;
					$ei[$key]   = self::readinfoEXIF($dir . $f, $url . implode('/', array_map('rawurlencode', explode('/', $key))), $match);
					$base_url[$key] = $url;
				}
			}
		}

		$showimages = "";
		$geotagged  = "";

		// Affichage des images sous la carte, avec leur légende
		if ($pars->get("showimages") == 1) {
			foreach ($ei as $key => $value) {
				$title = htmlspecialchars($value[0], ENT_QUOTES);
				$w   = trim((string) $pars->get("imgwidth"));
				$h   = trim((string) $pars->get("imgheight"));
				$w   = $w !== '' ? (preg_match('/^[0-9.]+$/', $w) ? $w . 'px' : $w) : '50%';
				$h   = $h !== '' && preg_match('/^[0-9.]+$/', $h) ? $h . 'px' : $h;
				// Largeur en % : on retire la marge des deux côtés (2 px + 2 px), sinon 4 photos à 25 % ne tiennent pas sur une ligne
				$colStyle = 'width:' . (preg_match('/^[0-9.]+%$/', $w) ? 'calc(' . $w . ' - 4px)' : $w) . ';max-width:100%';
				// Carte de photos sans hauteur choisie : toutes les photos au même format (4/3, recadrées), pour des lignes régulières
				$imgStyle = $h !== '' ? 'width:100%;height:' . $h . ';object-fit:cover' : ($folderMode ? 'width:100%;height:auto;aspect-ratio:4/3;object-fit:cover' : 'width:100%;height:auto');
				$srcUrl = $base_url[$key] . implode('/', array_map('rawurlencode', explode('/', $key)));
				$altTxt = $title !== '' ? $title : htmlspecialchars(basename($key), ENT_QUOTES);
				$notFound = htmlspecialchars(addslashes(Text::_('GPXTM_IMG_NOTFOUND')), ENT_QUOTES);
				$showimages .= "<div class=\"gpxtmcol gpxtmcont\" style=\"" . $colStyle . "\"><img src=\"" . htmlspecialchars($srcUrl, ENT_QUOTES) . "\" alt=\"" . $altTxt . "\" style=\"" . $imgStyle . "\" loading=\"lazy\" onerror=\"this.alt='" . $notFound . "'+this.src\"/>";
				if (!empty($title)) {
					$showimages .= "<div class=\"gpxtmbot\">" . $title . "</div>";
				}
				$showimages .= "</div>\n";
			}
		}

		// Ajout des images géolocalisées pour affichage sur la carte
		if ($pars->get("geoimg") == 1) {
			foreach ($ei as $value) {
				$geotagged .= $value[1];
			}
		}

		return [$showimages, $geotagged];
	}

	// Convertit une fraction EXIF "num/den" en nombre décimal
	private static function exifFraction(string $value): float
	{
		$parts = explode('/', $value);
		$num   = (float) ($parts[0] ?? 0);
		$den   = (float) ($parts[1] ?? 1);

		return $den != 0.0 ? $num / $den : 0.0;
	}

	// Lit les données EXIF d'une image : titre et coordonnées GPS
	private static function readinfoEXIF(string $fullname, string $jpg, ?array $match = null): array
	{
		$title     = "";
		$geolonlat = "";

		// Le module EXIF de PHP peut être absent
		if (!\function_exists('exif_read_data')) {
			return ["", ""];
		}

		// Récupère toutes les données EXIF (@ : la lecture génère beaucoup d'avertissements)
		$exif = @exif_read_data($fullname, null, true);

		if ($exif === false) {
			// Aucune donnée EXIF trouvée
			return ["", ""];
		}

		// Titre de l'image (description)
		if (!empty($exif['IFD0']['ImageDescription'])) {
			$title = trim($exif['IFD0']['ImageDescription']);
		}

		// Les données de géolocalisation existent
		if (!empty($exif['GPS']['GPSLatitude']) && !empty($exif['GPS']['GPSLongitude'])) {
			$lat = $exif['GPS']['GPSLatitude'];
			$lon = $exif['GPS']['GPSLongitude'];

			// Données EXIF mal formées (fichier modifié à la main) : pas de coordonnées plutôt qu'une erreur fatale
			if (!\is_array($lat) || !\is_array($lon) || \count($lat) < 3 || \count($lon) < 3) {
				return [trim((string) ($exif['IFD0']['ImageDescription'] ?? '')), ''];
			}
			$lat = array_map('strval', array_slice($lat, 0, 3));
			$lon = array_map('strval', array_slice($lon, 0, 3));

			// Conversion degrés/minutes/secondes en degrés décimaux
			$lati = self::exifFraction($lat[0]) + self::exifFraction($lat[1]) / 60.0 + self::exifFraction($lat[2]) / 3600.0;
			$loni = self::exifFraction($lon[0]) + self::exifFraction($lon[1]) / 60.0 + self::exifFraction($lon[2]) / 3600.0;

			// Hémisphères sud et ouest : valeurs négatives
			if (($exif['GPS']['GPSLatitudeRef'] ?? 'N') === 'S') {
				$lati = -$lati;
			}
			if (($exif['GPS']['GPSLongitudeRef'] ?? 'E') === 'W') {
				$loni = -$loni;
			}

			// Lien contenant les coordonnées, lu par le JavaScript
			$geolonlat = "<a href=\"" . htmlspecialchars($jpg, ENT_QUOTES) . "\" data-geo=\"lat:" . $lati . ",lon:" . $loni . "\">" . htmlspecialchars($title, ENT_QUOTES) . "</a>";
		}

		// Photo sans GPS : placement d'après l'heure de prise de vue, comparée à l'heure des points de la trace
		if ($geolonlat === "" && $match !== null) {
			$pos = self::positionByTime($exif, $match);
			if ($pos !== null) {
				$geolonlat = "<a href=\"" . htmlspecialchars($jpg, ENT_QUOTES) . "\" data-geo=\"lat:" . round($pos[0], 6) . ",lon:" . round($pos[1], 6) . "\" data-geosrc=\"time\">" . htmlspecialchars($title, ENT_QUOTES) . "</a>";
			}
		}

		return [$title, $geolonlat];
	}

	/** Points datés d'un fichier GPX : liste triée de [horodatage UTC, latitude, longitude] (vide si la trace n'a pas d'heures) */
	private static function timedPoints(string $path): array
	{
		static $cache = [];

		if (isset($cache[$path])) {
			return $cache[$path];
		}

		$out = [];
		$xml = is_file($path) && filesize($path) <= 4 * self::UPLOAD_MAX ? (string) @file_get_contents($path) : '';

		if ($xml !== '' && preg_match_all('/<trkpt\b([^>]*)>(.*?)<\/trkpt>/s', $xml, $m, PREG_SET_ORDER)) {
			foreach (\array_slice($m, 0, 300000) as $pt) {
				if (!preg_match('/\blat\s*=\s*["\']\s*(-?[\d.]+)/', $pt[1], $la) || !preg_match('/\blon\s*=\s*["\']\s*(-?[\d.]+)/', $pt[1], $lo) || !preg_match('/<time>\s*([^<\s]+)\s*<\/time>/', $pt[2], $t)) {
					continue;
				}
				$ts = strtotime($t[1]);
				if ($ts !== false) {
					$out[] = [$ts, (float) $la[1], (float) $lo[1]];
				}
			}
		}

		usort($out, static fn ($a, $b) => $a[0] <=> $b[0]);

		return $cache[$path] = $out;
	}

	/** Position [lat, lon] d'une photo d'après l'heure EXIF (null si l'heure est inconnue ou trop éloignée de la trace) */
	private static function positionByTime(array $exif, array $match): ?array
	{
		$raw = (string) ($exif['EXIF']['DateTimeOriginal'] ?? $exif['EXIF']['DateTimeDigitized'] ?? $exif['IFD0']['DateTime'] ?? '');

		if (!preg_match('/^(\d{4}):(\d{2}):(\d{2})[ T](\d{2}):(\d{2}):(\d{2})/', $raw, $d) || $d[1] === '0000') {
			return null;
		}

		// Le décalage horaire enregistré par l'appareil porte, selon la version de PHP, le nom OffsetTimeOriginal ou une étiquette numérique
		$camOff = (string) ($exif['EXIF']['OffsetTimeOriginal'] ?? $exif['EXIF']['UndefinedTag:0x9011'] ?? '');

		$local = $d[1] . '-' . $d[2] . '-' . $d[3] . ' ' . $d[4] . ':' . $d[5] . ':' . $d[6];

		try {
			if ($match['off'] !== null) {
				// Décalage donné dans la balise (heures par rapport à l'UTC)
				$ts = (new \DateTimeImmutable($local, new \DateTimeZone('UTC')))->getTimestamp() - (int) round($match['off'] * 3600);
			} elseif (preg_match('/^[+-]\d{2}:\d{2}$/', $camOff)) {
				// Décalage enregistré par l'appareil
				$ts = (new \DateTimeImmutable($local . ' ' . $camOff))->getTimestamp();
			} else {
				// Fuseau horaire du site Joomla (heure d'été comprise)
				$tz = (string) Factory::getApplication()->get('offset', 'UTC');
				$ts = (new \DateTimeImmutable($local, new \DateTimeZone($tz !== '' ? $tz : 'UTC')))->getTimestamp();
			}
		} catch (\Throwable $e) {
			return null;
		}

		$pts = $match['pts'];
		$n   = \count($pts);
		$gap = (int) $match['gap'];

		if ($ts < $pts[0][0] - $gap || $ts > $pts[$n - 1][0] + $gap) {
			return null;
		}

		if ($ts <= $pts[0][0]) {
			return [$pts[0][1], $pts[0][2]];
		}

		if ($ts >= $pts[$n - 1][0]) {
			return [$pts[$n - 1][1], $pts[$n - 1][2]];
		}

		// Recherche dichotomique du dernier point au plus tôt à l'heure de la photo, puis interpolation avec le suivant
		$lo = 0;
		$hi = $n - 1;
		while ($hi - $lo > 1) {
			$mid = ($lo + $hi) >> 1;
			if ($pts[$mid][0] <= $ts) {
				$lo = $mid;
			} else {
				$hi = $mid;
			}
		}

		$span = $pts[$hi][0] - $pts[$lo][0];
		$f    = $span > 0 ? ($ts - $pts[$lo][0]) / $span : 0.0;

		return [$pts[$lo][1] + ($pts[$hi][1] - $pts[$lo][1]) * $f, $pts[$lo][2] + ($pts[$hi][2] - $pts[$lo][2]) * $f];
	}
}
