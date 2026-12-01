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
use Joomla\Filesystem\Folder;
use Perlimpinpin\Plugin\Content\Gpxtm\Helper\Converter;

/**
 * Tableau des dossiers de /images qui contiennent des fichiers de trace (GPX, KML, KMZ, GeoJSON, GeoPackage),
 * avec la liste des fichiers de chaque dossier. Affiché dans l'onglet « Trace GPX ».
 */
class GpxListField extends FormField
{
	protected $type = 'GpxList';

	// Profondeur et nombre de dossiers parcourus au maximum
	private const MAX_DEPTH   = 8;
	private const MAX_FOLDERS = 2000;

	// Échappe un texte pour l'affichage HTML
	private static function e(string $text): string
	{
		return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
	}

	protected function getLabel(): string
	{
		return '';
	}

	// Parcourt /images : renvoie [chemin relatif => [fichiers]] pour les dossiers contenant au moins une trace
	private static function scan(string $base, string $rel, int $depth, array &$out, int &$seen): void
	{
		$dir = $base . ($rel !== '' ? '/' . $rel : '');

		if ($depth > self::MAX_DEPTH || $seen >= self::MAX_FOLDERS || !is_dir($dir)) {
			return;
		}

		$seen++;
		$pattern = '\.(gpx|' . implode('|', Converter::EXT) . ')$';
		$files   = (array) Folder::files($dir, $pattern, false, false, ['.svn', 'CVS', '.DS_Store', '__MACOSX'], ['^\..*', '.*~'], true);
		// Fichiers « nom.ext.gpx » : copies converties automatiquement, déjà représentées par l'original
		$files   = array_values(array_filter($files, static fn ($f) => !preg_match('/\.(' . implode('|', Converter::EXT) . ')\.gpx$/i', $f)));

		if ($files) {
			$out[$rel] = $files;
		}

		foreach ((array) Folder::folders($dir, '.', false, false, ['.svn', 'CVS', '.DS_Store', '__MACOSX']) as $sub) {
			if (!is_link($dir . '/' . $sub)) {
				self::scan($base, ($rel !== '' ? $rel . '/' : '') . $sub, $depth + 1, $out, $seen);
			}
		}
	}

	protected function getInput(): string
	{
		Factory::getApplication()->getLanguage()->load('plg_content_gpxtm', JPATH_ADMINISTRATOR);

		$out  = [];
		$seen = 0;
		self::scan(JPATH_ROOT . '/images', '', 0, $out, $seen);
		ksort($out, SORT_NATURAL | SORT_FLAG_CASE);

		$html   = [];
		$html[] = '<div class="gpxtm-list w-100">';
		$html[] = '<h4 class="mt-2">' . self::e(Text::_('GPXTM_LIST_TITLE')) . '</h4>';
		$html[] = '<p class="text-muted">' . Text::_('GPXTM_LIST_INTRO') . '</p>';

		if (!$out) {
			$html[] = '<div class="alert alert-info">' . self::e(Text::_('GPXTM_LIST_NONE')) . '</div>';
		} else {
			$html[] = '<table class="table table-sm table-striped align-middle w-100">';
			$html[] = '<thead><tr><th>' . self::e(Text::_('GPXTM_LIST_FOLDER')) . '</th><th class="text-end">' . self::e(Text::_('GPXTM_LIST_COUNT'))
				. '</th><th>' . self::e(Text::_('GPXTM_LIST_FILES')) . '</th></tr></thead><tbody>';

			foreach ($out as $rel => $files) {
				$html[] = '<tr><td><code>/images' . ($rel !== '' ? '/' . self::e((string) $rel) : '') . '</code></td>'
					. '<td class="text-end">' . \count($files) . '</td>'
					. '<td>' . implode(', ', array_map(static fn ($f) => '<code>' . self::e($f) . '</code>', $files)) . '</td></tr>';
			}

			$html[] = '</tbody></table>';
		}

		$html[] = '</div>';

		return implode("\n", $html);
	}
}
