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
	private static function doc(string $prefix, int $examples): string
	{
		$html   = [];
		if (Text::_($prefix . '_TITLE') !== $prefix . '_TITLE') {
			$html[] = '<h4 class="mt-2">' . self::e(Text::_($prefix . '_TITLE')) . '</h4>';
		}
		$html[] = '<p>' . Text::_($prefix . '_P1') . '</p>';
		$html[] = '<p>' . Text::_($prefix . '_P2') . '</p>';
		$html[] = '<h4 class="mt-3">' . self::e(Text::_('GPXTM_EXAMPLES')) . '</h4>';
		$html[] = '<ol>';
		for ($i = 1; $i <= $examples; $i++) {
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
				return '<div class="gpxtm-info alert alert-info w-100">' . self::doc('GPXTM_TC', 9) . '</div>';

			case 'tmpl_dossier_doc':
				return '<div class="gpxtm-info alert alert-info w-100">' . self::doc('GPXTM_TD', 8) . '</div>';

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

				return '<div class="gpxtm-info alert alert-info w-100">' . $status . $dl . self::doc('GPXTM_SP', 6) . '</div>';

			case 'photos_doc':
				return '<div class="gpxtm-info alert alert-info w-100">' . self::doc('GPXTM_PH', 3) . '</div>';
		}

		return '';
	}
}
