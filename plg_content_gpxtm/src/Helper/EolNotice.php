<?php

/**
 * @package      Perlimpinpin TrackMap
 * @author       Perlimpinpin - https://www.perlimpinpin.fr
 * @copyright    Copyright (c) 2026 Perlimpin.fr All rights reserved
 * @license      GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Perlimpinpin\Plugin\Content\Gpxtm\Helper;

// Empêche l'accès direct au fichier
\defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;

/**
 * Avis de fin de maintenance de GPX-TrackMap : le plugin est remplacé par Perlimpinpin TrackMap (plugin distinct).
 */
class EolNotice
{
	public const DOWNLOAD = 'https://www.perlimpinpin.fr/media/Perlimpinpin-TrackMap/telechargements/plg_content_perlimpinpintm_v3.0.2_J6.zip';
	public const INFO     = 'https://www.perlimpinpin.fr/media/Perlimpinpin-TrackMap/changelog.html';

	/** Bloc HTML : titre, explication et liens (téléchargement, notes de version). */
	public static function html(): string
	{
		$e = static fn (string $t): string => htmlspecialchars($t, ENT_QUOTES, 'UTF-8');

		return '<div class="alert alert-warning w-100" role="alert"><h4 class="alert-heading">' . $e(Text::_('GPXTM_EOL_TITLE')) . '</h4>'
			. '<p>' . $e(Text::_('GPXTM_EOL_TEXT')) . '</p>'
			. '<p class="mb-0"><a class="btn btn-primary btn-sm" href="' . $e(self::DOWNLOAD) . '" target="_blank" rel="noopener">' . $e(Text::_('GPXTM_EOL_DL')) . '</a> '
			. '<a class="btn btn-outline-secondary btn-sm" href="' . $e(self::INFO) . '" target="_blank" rel="noopener">' . $e(Text::_('GPXTM_EOL_INFO')) . '</a></p></div>';
	}
}
