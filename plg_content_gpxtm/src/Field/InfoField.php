<?php

/**
 * @package      GPX-TrackMap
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
use Joomla\Filesystem\Folder;
use Joomla\CMS\Uri\Uri;

/**
 * Champ d'information des onglets « Waypoint » et « Photos » (explications, exemples, liste des icônes).
 * L'attribut « part » choisit le contenu : waypoints_doc, waypoints_sources, waypoints_icons ou photos_doc.
 * Tous les textes viennent des fichiers de langue du plugin.
 */
class InfoField extends FormField
{
	protected $type = 'Info';

	// Échappe un texte pour l'affichage HTML
	private static function e(string $text): string
	{
		return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
	}

	// Paragraphes d'explication puis exemples (les textes contiennent du HTML simple écrit dans les fichiers de langue)
	private static function doc(string $prefix, int $examples, array $only = []): string
	{
		$html   = [];
		if (Text::_($prefix . '_TITLE') !== $prefix . '_TITLE') {
			$html[] = '<h4 class="mt-2">' . self::e(Text::_($prefix . '_TITLE')) . '</h4>';
		}
		$html[] = '<p>' . Text::_($prefix . '_P1') . '</p>';
		$html[] = '<p>' . Text::_($prefix . '_P2') . '</p>';
		$html[] = '<h4 class="mt-3">' . self::e(Text::_('GPXTM_EXAMPLES')) . '</h4>';
		$html[] = '<ol>';
		foreach ($only ?: range(1, $examples) as $i) {
			$html[] = '<li>' . Text::_($prefix . '_EX' . $i) . '</li>';
		}
		$html[] = '</ol>';

		return implode("\n", $html);
	}

	// Liste de toutes les icônes disponibles avec leur dénomination (dossier icons du plugin)
	private static function icons(): string
	{
		$base   = Uri::root(true) . '/plugins/content/gpxtm/icons/';
		$html   = [];
		$html[] = '<p>' . Text::_('GPXTM_WP_ICONS_INTRO') . '</p>';
		$html[] = '<div style="display:flex;flex-wrap:wrap;gap:.4em 0">';

		$icons  = (array) Folder::files(JPATH_PLUGINS . '/content/gpxtm/icons', '\.png$');
		natcasesort($icons);

		foreach ($icons as $file) {
			$name   = substr($file, 0, -4);
			$html[] = '<div style="width:16em;display:flex;align-items:center;gap:.5em;padding:.15em .4em">'
				. '<img src="' . self::e($base . $name . '.png') . '" alt="" width="24" height="24" loading="lazy" style="object-fit:contain">'
				. '<code>' . self::e($name) . '</code></div>';
		}

		$html[] = '</div>';

		return implode("\n", $html);
	}

	// Onglet « Aide et exemples » : pour chaque thème, un titre, une explication (fichiers de langue) et des balises prêtes à copier
	private static function help(): string
	{
		$sections = [
			'ONE'    => ['{gpxtrackmap}sortie.gpx{/gpxtrackmap}', '{gpxtrackmap}sortie.gpx;showelevation=1;showslope=1{/gpxtrackmap}'],
			'MANY'   => ['{gpxtrackmap}sortie1.gpx,sortie2.gpx{/gpxtrackmap}', '{gpxtrackmap}2026/{/gpxtrackmap}'],
			'TABLE'  => ['{gpxtrackmap}2026/;tmpl=tmpl-dossier.html;tracktable=1{/gpxtrackmap}', '{gpxtrackmap}2026/;tmpl=tmpl-dossier.html;tracktable=1;activity=mtb;tablesort=date;tabledesc=1{/gpxtrackmap}'],
			'COLS'   => ['{gpxtrackmap}2026/;tracktable=1;tablecols=name,date,dist,diff{/gpxtrackmap}', '{gpxtrackmap}2026/;tracktable=1;tablefilter=0;tablesort=dist{/gpxtrackmap}'],
			'EXCL'   => ['{gpxtrackmap}2026/;tracktable=1;exclude=test|brouillon*{/gpxtrackmap}', '{gpxtrackmap}2026/;exclude=2026/essai.gpx{/gpxtrackmap}'],
			'PHOTO'  => ['{gpxtrackmap}sortie.gpx;geoimg=1;photomatch=1{/gpxtrackmap}', '{gpxtrackmap}sortie.gpx;geoimg=1;photomatch=1;photooffset=2;photomaxgap=60{/gpxtrackmap}'],
			'DIFF'   => ['{gpxtrackmap}sortie.gpx;showdifficulty=1;activity=mtb{/gpxtrackmap}', '{gpxtrackmap}sortie.gpx;showdifficulty=1;activity=hike{/gpxtrackmap}'],
			'PRINT'  => ['{gpxtrackmap}sortie.gpx;Printbutton=1{/gpxtrackmap}', '{gpxtrackmap}sortie.gpx;Printbutton=1;Printurl=https://www.exemple.fr/sortie;Printtitle=Tour du lac{/gpxtrackmap}'],
			'REPLAY' => ['{gpxtrackmap}sortie.gpx;Replay=1{/gpxtrackmap}', '{gpxtrackmap}sortie.gpx;Replay=1;Replayauto=1;Replayspeed=4;Replayduration=30{/gpxtrackmap}'],
			'SELECT' => ['{gpxtrackmap}sortie.gpx;Showelevation=1;Chartselect=1{/gpxtrackmap}', '{gpxtrackmap}sortie.gpx;Showelevation=1;Showslope=1;Chartselect=1{/gpxtrackmap}'],
			'EST'    => ['{gpxtrackmap}croquis.kml;Esttime=1;Activity=hike;Showtrackinfo=1{/gpxtrackmap}', '{gpxtrackmap}velo.gpx;Esttime=1;Activity=road;Estspeed=20;Showtrackinfo=1;Replay=1{/gpxtrackmap}'],
			'WPCL'   => ['{gpxtrackmap}refuges.gpx;Wpcluster=1{/gpxtrackmap}', '{gpxtrackmap}refuges.gpx;Wpcluster=1;Zoom=14{/gpxtrackmap}'],
		];

		$html   = [];
		$html[] = '<h4 class="mt-2">' . self::e(Text::_('GPXTM_HELP_TITLE')) . '</h4>';
		$html[] = '<p>' . Text::_('GPXTM_HELP_INTRO') . '</p>';

		foreach ($sections as $key => $examples) {
			$html[] = '<h5 class="mt-3">' . self::e(Text::_('GPXTM_HELP_' . $key . '_T')) . '</h5>';
			$html[] = '<p>' . Text::_('GPXTM_HELP_' . $key . '_P') . '</p>';
			foreach ($examples as $ex) {
				$html[] = '<pre class="p-2 border bg-light" style="white-space:pre-wrap;user-select:all"><code>' . self::e($ex) . '</code></pre>';
			}
		}

		$html[] = '<p class="mt-3">' . Text::_('GPXTM_HELP_END') . '</p>';

		return implode("\n", $html);
	}

	protected function getInput(): string
	{
		// Chargement des fichiers de langue du plugin dans la langue de l'administration
		Factory::getApplication()->getLanguage()->load('plg_content_gpxtm', JPATH_ADMINISTRATOR);

		switch ((string) $this->element['part']) {
			case 'waypoints_doc':
				return '<div class="gpxtm-info alert alert-info w-100">' . self::doc('GPXTM_WP', 4) . '</div>';

			case 'waypoints_sources':
				return '<div class="gpxtm-info alert alert-info w-100">' . self::doc('GPXTM_WS', 4) . '</div>';

			case 'waypoints_icons':
				return '<div class="gpxtm-info">' . self::icons() . '</div>';

			case 'tmpl_cote_doc':
				return '<div class="gpxtm-info alert alert-info w-100">' . self::doc('GPXTM_TC', 3, [1, 2, 3]) . '</div>';

			case 'tmpl_dossier_doc':
				return '<div class="gpxtm-info alert alert-info w-100">' . self::doc('GPXTM_TD', 3, [1, 3, 4]) . '</div>';

			case 'sigplus_doc':
				$ok     = PluginHelper::isEnabled('content', 'sigplus');
				$status = '<p class="mb-3"><span class="badge bg-' . ($ok ? 'success' : 'secondary') . '">'
					. self::e(Text::_($ok ? 'GPXTM_SP_STATUS_OK' : 'GPXTM_SP_STATUS_NO')) . '</span></p>';

				$dlUrl  = 'https://www.perlimpinpin.fr/software/sig-plus/sig-plus-telechargement';
				$dlNote = $dlUrl;
				$dl     = '<p class="mb-3"><a class="btn btn-sm me-2" style="background:#0b5ed7;color:#fff!important;border:1px solid #0a58ca;text-decoration:none!important;font-weight:600" href="' . $dlUrl . '" target="_blank" rel="noopener">'
					. self::e(Text::_('GPXTM_SP_DL')) . '</a>'
					. '<a class="btn btn-sm me-2" style="background:#fff;color:#072a40!important;border:1px solid #6c757d;text-decoration:none!important;font-weight:600" href="' . $dlNote . '" target="_blank" rel="noopener">' . self::e(Text::_('GPXTM_SP_DL_NOTES')) . '</a><br>'
					. '<span class="small">' . Text::_($ok ? 'GPXTM_SP_DL_OK' : 'GPXTM_SP_DL_NO') . '</span></p>';

				return '<div class="gpxtm-info alert alert-info w-100">' . $status . $dl . self::doc('GPXTM_SP', 9) . '</div>';

			case 'help_doc':
				return '<div class="gpxtm-info alert alert-info w-100">' . self::help() . '</div>';

			case 'photos_doc':
				return '<div class="gpxtm-info alert alert-info w-100">' . self::doc('GPXTM_PH', 5) . '</div>';
		}

		return '';
	}
}
