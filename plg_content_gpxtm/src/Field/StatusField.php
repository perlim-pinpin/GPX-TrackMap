<?php

/**
 * @package      Perlimpinpin TrackMap
 * @copyright    Copyright (c) 2026 Perlimpin.fr All rights reserved
 * @license      GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Perlimpinpin\Plugin\Content\Gpxtm\Field;

// Empêche l'accès direct au fichier
\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Form\FormField;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Plugin\PluginHelper;
use Perlimpinpin\Plugin\Content\Gpxtm\Helper\EolNotice;
use Joomla\Registry\Registry;

/**
 * Onglet « Statut » : tableau en lecture seule des éléments nécessaires au fonctionnement
 * de Perlimpinpin TrackMap (versions, extensions PHP, dossiers) et de l'état de SIG-Plus (facultatif).
 */
class StatusField extends FormField
{
	protected $type = 'Status';

	protected function getLabel(): string
	{
		return '';
	}

	private static function e(string $text): string
	{
		return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
	}

	// Version lue dans le fichier XML d'une extension (ou « ? »)
	private static function xmlVersion(string $file): string
	{
		if (is_file($file)) {
			$xml = @simplexml_load_file($file, 'SimpleXMLElement', LIBXML_NONET);
			if ($xml !== false && isset($xml->version)) {
				return (string) $xml->version;
			}
		}

		return '?';
	}

	// Ligne : [libellé, valeur, état] ; état true = OK, false = à vérifier, null = information
	private static function yesNo(bool $v): string
	{
		return Text::_($v ? 'GPXTM_ST_AVAILABLE' : 'GPXTM_ST_UNAVAILABLE');
	}

	private static function table(string $title, array $rows): string
	{
		$html = '<h4 class="mt-4">' . self::e(Text::_($title)) . '</h4>'
			. '<table class="table table-striped" style="max-width:52rem"><thead><tr><th>'
			. self::e(Text::_('GPXTM_ST_ITEM')) . '</th><th>' . self::e(Text::_('GPXTM_ST_VALUE')) . '</th></tr></thead><tbody>';

		foreach ($rows as [$label, $value, $ok]) {
			$badge = '';
			if ($ok === true) {
				$badge = ' <span class="badge bg-success">&#10003;</span>';
			} elseif ($ok === false) {
				$badge = ' <span class="badge bg-warning text-dark">!</span>';
			}
			$html .= '<tr><td>' . $label . '</td><td>' . $value . $badge . '</td></tr>';
		}

		return $html . '</tbody></table>';
	}

	// Version du moteur JavaScript lue dans le fichier (constante JS_VERSION), ou « ? »
	private static function jsVersion(string $file): string
	{
		if (is_file($file)) {
			$head = (string) @file_get_contents($file, false, null, 0, 4000);
			if (preg_match("/JS_VERSION\\s*=\\s*'([0-9.]+)'/", $head, $m)) {
				return $m[1];
			}
		}

		return '?';
	}

	protected function getInput(): string
	{
		Factory::getApplication()->getLanguage()->load('plg_content_gpxtm', JPATH_ADMINISTRATOR);

		// Fin de maintenance : avertissement à chaque ouverture des réglages (message en haut de page + bloc dans cet onglet)
		Factory::getApplication()->enqueueMessage(
			'<strong>' . self::e(Text::_('GPXTM_EOL_TITLE')) . '</strong><br>' . self::e(Text::_('GPXTM_EOL_TEXT'))
			. ' <a href="' . self::e(EolNotice::DOWNLOAD) . '" target="_blank" rel="noopener">' . self::e(Text::_('GPXTM_EOL_DL')) . '</a>',
			'warning'
		);

		$plgDir = JPATH_PLUGINS . '/content/gpxtm';

		// Général
		$general = [];
		$general[] = [Text::_('GPXTM_ST_VERSION'), self::e(self::xmlVersion($plgDir . '/gpxtm.xml')), null];
		$general[] = [Text::_('GPXTM_ST_JOOMLA'), self::e(JVERSION), null];
		$general[] = [Text::_('GPXTM_ST_PHP'), self::e(PHP_VERSION), version_compare(PHP_VERSION, '8.1.0', '>=')];
		$general[] = [Text::_('GPXTM_ST_SIMPLEXML'), self::yesNo(function_exists('simplexml_load_string')), function_exists('simplexml_load_string')];
		$general[] = [Text::_('GPXTM_ST_LEAFLET'), is_dir($plgDir . '/vendor/leaflet') ? Text::_('GPXTM_ST_OK') : Text::_('GPXTM_ST_MISSING'), is_dir($plgDir . '/vendor/leaflet')];

		// Formats et options (extensions facultatives)
		$formats = [];
		$formats[] = [Text::_('GPXTM_ST_ZIP'), self::yesNo(class_exists('ZipArchive')), null];
		$formats[] = [Text::_('GPXTM_ST_SQLITE'), self::yesNo(extension_loaded('pdo_sqlite')), null];
		$formats[] = [Text::_('GPXTM_ST_MBSTRING'), self::yesNo(extension_loaded('mbstring')), null];
		$formats[] = [Text::_('GPXTM_ST_EXIF'), self::yesNo(function_exists('exif_read_data')), null];
		$http = \function_exists('curl_init') || (bool) ini_get('allow_url_fopen');
		$formats[] = [Text::_('GPXTM_ST_HTTP'), self::yesNo($http), null];

		// Dossiers
		$sub  = trim((string) $this->form->getValue('gpxpath', 'params', 'gpx'), '/\\');
		$dir  = JPATH_ROOT . '/images/' . $sub;
		$dirs = [];
		$dirs[] = [Text::_('GPXTM_ST_GPXFOLDER') . ' <code>/images/' . self::e($sub) . '/</code>', is_dir($dir) ? Text::_('GPXTM_ST_OK') : Text::_('GPXTM_ST_MISSING'), is_dir($dir)];
		$dirs[] = [Text::_('GPXTM_ST_WRITABLE'), is_writable($dir) ? Text::_('GPXTM_ST_YES') : Text::_('GPXTM_ST_NO'), is_writable($dir)];
		$ignDir = $dir . '/ign';
		$ignOk  = is_dir($ignDir) ? is_writable($ignDir) : is_writable($dir);
		$dirs[] = [Text::_('GPXTM_ST_IGNDIR') . ' <code>/images/' . self::e($sub) . '/ign/</code>', Text::_(is_dir($ignDir) ? ($ignOk ? 'GPXTM_ST_IGN_EXISTS' : 'GPXTM_ST_IGN_LOCKED') : ($ignOk ? 'GPXTM_ST_IGN_CREATABLE' : 'GPXTM_ST_IGN_LOCKED')), $ignOk];

		// Où PHP écrit réellement : dossier du site sur le serveur, chemin complet du dossier des altitudes et fichiers déjà créés
		$dirs[] = [Text::_('GPXTM_ST_SITEROOT'), '<code>' . self::e(JPATH_ROOT) . '</code>', null];
		$dirs[] = [Text::_('GPXTM_ST_IGNPATH'), '<code>' . self::e($ignDir) . '</code>', null];
		// Fichiers d'altitudes déjà créés : total réel (sans limite d'affichage), avec ou sans fichier GPX d'origine, par sous-dossier
		$total = 0;
		$withSource = 0;
		$bytes = 0;
		$perFolder = [];
		$recent = [];
		$orphanList = [];
		$limited = false;

		if (is_dir($ignDir)) {
			try {
				$it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($ignDir, \FilesystemIterator::SKIP_DOTS));

				foreach ($it as $file) {
					if (!$file->isFile() || !str_ends_with($file->getFilename(), '.ign.json')) {
						continue;
					}

					if (++$total > 100000) {
						$limited = true;
						break;
					}

					$rel    = ltrim(str_replace('\\', '/', substr($file->getPathname(), \strlen($ignDir))), '/');
					$source = substr($rel, 0, -\strlen('.ign.json'));
					if (is_file($dir . '/' . $source)) {
						$withSource++;
					} elseif (\count($orphanList) < 200) {
						$orphanList[] = $rel;
					}

					$bytes += (int) $file->getSize();
					$folder = str_contains($rel, '/') ? substr($rel, 0, (int) strrpos($rel, '/')) : '/';
					$perFolder[$folder] = ($perFolder[$folder] ?? 0) + 1;
					$recent[$rel] = (int) $file->getMTime();
				}
			} catch (\Throwable $e) {
				// dossier illisible : on indique simplement qu'il n'y a rien à lister
			}
		}

		arsort($recent);
		arsort($perFolder);
		$size = $bytes >= 1048576 ? number_format($bytes / 1048576, 1, ',', ' ') . ' Mo' : number_format($bytes / 1024, 0, ',', ' ') . ' Ko';
		$dirs[] = [Text::_('GPXTM_ST_IGNFILES'), $total . ($limited ? '+' : '') . ' <small>(' . self::e($size) . ')</small>', null];

		if ($total > 0) {
			$orphans = $total - $withSource;
			$dirs[] = [Text::_('GPXTM_ST_IGN_WITHSRC'), (string) $withSource, null];
			$dirs[] = [Text::_('GPXTM_ST_IGN_ORPHAN'), (string) $orphans . ($orphans > 0 ? ' <small>(' . self::e(Text::_('GPXTM_ST_IGN_ORPHAN_HINT')) . ')</small>' : ''), $orphans > 0 ? false : true];
			if ($orphanList) {
				sort($orphanList);
				$dirs[] = [Text::_('GPXTM_ST_IGN_ORPHANLIST'), implode('<br>', array_map(static fn ($f) => '<code>' . self::e($f) . '</code>', $orphanList)) . ($orphans > \count($orphanList) ? '<br>…' : ''), null];
			}

			$list = [];

			foreach ($perFolder as $folder => $count) {
				$list[] = '<code>' . self::e((string) $folder) . '</code> : ' . $count;
			}

			$dirs[] = [Text::_('GPXTM_ST_IGN_BYFOLDER'), implode('<br>', $list), null];
			$dirs[] = [Text::_('GPXTM_ST_IGN_RECENT'), implode('<br>', array_map(static fn ($f) => '<code>' . self::e($f) . '</code>', \array_slice(array_keys($recent), 0, 5))), null];
		}

		// Perlimpinpin Gallery, anciennement SIG-Plus (facultatif) : élément « perlimpinpingallery », ou « sigplus » avant la 2.0.0 de la galerie
		$spEl = 'sigplus';
		foreach (['perlimpinpingallery', 'sigplus'] as $cand) {
			if (PluginHelper::isEnabled('content', $cand)) {
				$spEl = $cand;
				break;
			}
			if ($spEl === 'sigplus' && is_dir(JPATH_PLUGINS . '/content/' . $cand)) {
				$spEl = $cand;
			}
		}
		$installed = is_dir(JPATH_PLUGINS . '/content/' . $spEl);
		$enabled   = PluginHelper::isEnabled('content', $spEl);
		$sp = [];
		$sp[] = [Text::_('GPXTM_ST_SP_INSTALLED'), self::yesNo($installed), null];
		$sp[] = [Text::_('GPXTM_ST_SP_ENABLED'), self::yesNo($enabled), $installed ? $enabled : null];

		if ($installed) {
			$sp[] = [Text::_('GPXTM_ST_SP_VERSION'), self::e(self::xmlVersion(JPATH_PLUGINS . '/content/' . $spEl . '/' . $spEl . '.xml')), null];
		}

		if ($enabled) {
			$plg  = PluginHelper::getPlugin('content', $spEl);
			$base = trim(str_replace('\\', '/', (string) (new Registry($plg->params ?? ''))->get('base_folder', 'images')), '/');
			$sp[] = [Text::_('GPXTM_ST_SP_BASE') . ' <code>' . self::e($base) . '</code>', ($base === 'images' || str_starts_with($base, 'images/')) ? Text::_('GPXTM_ST_OK') : Text::_('GPXTM_ST_SP_BASE_BAD'), $base === 'images' || str_starts_with($base, 'images/')];
		}

		$onParam = (int) $this->form->getValue('sigplus', 'params', 0) === 1;
		$sp[] = [Text::_('GPXTM_ST_SP_OPTION'), Text::_($onParam ? 'GPXTM_ST_ENABLED' : 'GPXTM_ST_DISABLED'), $onParam && !$enabled ? false : null];

		$note = '<div class="alert alert-info mt-3" style="max-width:52rem">' . Text::_($enabled ? 'GPXTM_ST_SP_NOTE_OK' : 'GPXTM_ST_SP_NOTE_NO') . '</div>';

		// Fichiers du moteur (carte, graphiques, QR code, icônes, styles) et version du moteur JavaScript
		$engine = [];
		$plgVersion = self::xmlVersion($plgDir . '/gpxtm.xml');
		$jsVersion  = self::jsVersion($plgDir . '/js/gpxtm.js');
		$engine[] = [Text::_('GPXTM_ST_ENGINE_JS'), self::e($jsVersion), $jsVersion === $plgVersion];
		foreach (['js/gpxtm.js', 'js/gpxtm-charts.js', 'js/gpxtm-qr.js', 'js/gpxtm-icons.js', 'css/gpxtm-map.css'] as $engineFile) {
			$engineOk = is_file($plgDir . '/' . $engineFile);
			$engine[] = ['<code>' . self::e($engineFile) . '</code>', Text::_($engineOk ? 'GPXTM_ST_OK' : 'GPXTM_ST_MISSING'), $engineOk];
		}

		// Fonctions facultatives : valeurs par défaut du site (une variable dans la balise les remplace pour une carte)
		$val = fn (string $name, $default = 0) => $this->form->getValue($name, 'params', $default);
		$onOff = static fn ($v) => Text::_((int) $v === 1 ? 'GPXTM_ST_ENABLED' : 'GPXTM_ST_DISABLED');
		$features = [];
		$features[] = [Text::_('GPXTM_ST_F_PRINT') . ' <code>Printbutton</code>', $onOff($val('printbutton', 0)), null];
		$features[] = [Text::_('GPXTM_ST_F_QR') . ' <code>Printqr</code>', $onOff($val('printqr', 1)), null];
		$features[] = [Text::_('GPXTM_ST_F_REPLAY') . ' <code>Replay</code>', $onOff($val('replay', 0)), null];
		$features[] = [Text::_('GPXTM_ST_F_REPLAYAUTO') . ' <code>Replayauto</code>', $onOff($val('replayauto', 0)), null];
		$features[] = [Text::_('GPXTM_ST_F_REPLAYSPEED') . ' <code>Replayspeed</code>', '&times;' . self::e((string) $val('replayspeed', '1')), null];
		$features[] = [Text::_('GPXTM_ST_F_REPLAYDUR') . ' <code>Replayduration</code>', self::e((string) $val('replayduration', '60')) . ' s', null];
		$features[] = [Text::_('GPXTM_ST_F_SELECT') . ' <code>Chartselect</code>', $onOff($val('chartselect', 0)), null];
		$features[] = [Text::_('GPXTM_ST_F_ESTTIME') . ' <code>Esttime</code>', $onOff($val('esttime', 0)), null];
		$estSpeed = (float) $val('estspeed', 0);
		$estClimb = (float) $val('estclimb', 0);
		$features[] = [Text::_('GPXTM_ST_F_ESTSPEED') . ' <code>Estspeed</code>', $estSpeed > 0 ? self::e((string) $estSpeed) . ' km/h' : Text::_('GPXTM_ST_F_ACTIVITY'), null];
		$features[] = [Text::_('GPXTM_ST_F_ESTCLIMB') . ' <code>Estclimb</code>', $estClimb > 0 ? self::e((string) $estClimb) . ' m/h' : Text::_('GPXTM_ST_F_ACTIVITY'), null];
		$featNote = '<div class="alert alert-info mt-3" style="max-width:52rem">' . Text::_('GPXTM_ST_F_NOTE') . '</div>';

		return EolNotice::html() . '<div class="gpxtm-info w-100">'
			. '<p>' . Text::_('GPXTM_ST_INTRO') . '</p>'
			. self::table('GPXTM_ST_SEC_GENERAL', $general)
			. self::table('GPXTM_ST_SEC_FORMATS', $formats)
			. self::table('GPXTM_ST_SEC_FOLDERS', $dirs)
			. self::table('GPXTM_ST_SEC_ENGINE', $engine)
			. self::table('GPXTM_ST_SEC_FEATURES', $features)
			. $featNote
			. self::table('GPXTM_ST_SEC_SP', $sp)
			. $note . '</div>';
	}
}
