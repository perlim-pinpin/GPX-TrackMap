<?php

/**
 * @package      Perlimpinpin TrackMap
 * @author       Perlimpinpin - https://www.perlimpinpin.fr
 * @copyright    Copyright (c) 2026 Perlimpin.fr All rights reserved
 * @license      GNU General Public License version 2 or later; see LICENSE.txt
 */

// Empêche l'accès direct au fichier
\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\Database\DatabaseInterface;

/**
 * Script d'installation : supprime l'ancien serveur de mise à jour (/files/GPX-TrackMap/) qui reste enregistré
 * après une mise à jour depuis une version 1.15.0 ou antérieure. Sans cela, la même mise à jour apparaît deux fois.
 */
class PlgContentGpxtmInstallerScript
{
	public function postflight(string $type, $parent): bool
	{
		if (!\in_array($type, ['install', 'update', 'discover_install'], true)) {
			return true;
		}

		// Fin de maintenance : avertissement à l'installation et à la mise à jour
		try {
			$app = Factory::getApplication();
			$fr  = strncmp((string) $app->getLanguage()->getTag(), 'fr', 2) === 0;
			$dl  = 'https://www.perlimpinpin.fr/media/Perlimpinpin-TrackMap/telechargements/plg_content_perlimpinpintm_v3.0.2_J6.zip';
			$inf = 'https://www.perlimpinpin.fr/media/Perlimpinpin-TrackMap/changelog.html';
			$app->enqueueMessage($fr
				? '<strong>Fin de maintenance : GPX-TrackMap est remplacé par Perlimpinpin TrackMap.</strong> Cette version 2.40.1 est la dernière : plus de nouvelles fonctions ni de corrections. Perlimpinpin TrackMap est un plugin distinct (mêmes balises {trackmap} et {gpxtrackmap}) à installer à la main : il reprend vos réglages, vos modèles personnalisés et désactive GPX-TrackMap. <a href="' . $dl . '" target="_blank" rel="noopener">Télécharger Perlimpinpin TrackMap</a> · <a href="' . $inf . '" target="_blank" rel="noopener">Notes de version et explications</a>'
				: '<strong>End of maintenance: GPX-TrackMap is replaced by Perlimpinpin TrackMap.</strong> This version 2.40.1 is the last one: no more new features or fixes. Perlimpinpin TrackMap is a separate plugin (same {trackmap} and {gpxtrackmap} tags) to install manually: it takes over your settings and custom templates and disables GPX-TrackMap. <a href="' . $dl . '" target="_blank" rel="noopener">Download Perlimpinpin TrackMap</a> · <a href="' . $inf . '" target="_blank" rel="noopener">Release notes and explanations</a>',
				'warning');
		} catch (\Throwable $e) {
			// L'avertissement est facultatif
		}

		// Fenêtre d'avertissement (popup) affichée dans la page de résultat de l'installation : le texte écrit ici par le script est repris
		// par Joomla dans cette page. Élément HTML <dialog> déjà ouvert, sans JavaScript : le bouton le ferme.
		try {
			$app = Factory::getApplication();
			$fr  = strncmp((string) $app->getLanguage()->getTag(), 'fr', 2) === 0;
			$h   = static fn (string $t): string => htmlspecialchars($t, ENT_QUOTES, 'UTF-8');
			$dl  = 'https://www.perlimpinpin.fr/media/Perlimpinpin-TrackMap/telechargements/plg_content_perlimpinpintm_v3.0.2_J6.zip';
			$inf = 'https://www.perlimpinpin.fr/media/Perlimpinpin-TrackMap/changelog.html';
			$T   = $fr
				? ['Fin de maintenance de GPX-TrackMap', 'Cette version 2.40.1 est la dernière : GPX-TrackMap ne recevra plus ni nouvelles fonctions ni corrections.', 'Perlimpinpin TrackMap le remplace. C\'est un plugin distinct (mêmes balises {trackmap} et {gpxtrackmap}) à installer à la main : il reprend vos réglages et vos modèles personnalisés, puis désactive GPX-TrackMap. Vérifiez vos cartes, puis désinstallez GPX-TrackMap.', 'Télécharger Perlimpinpin TrackMap', 'Notes de version et explications', 'J\'ai compris']
				: ['End of maintenance of GPX-TrackMap', 'This version 2.40.1 is the last one: GPX-TrackMap will no longer receive new features or fixes.', 'Perlimpinpin TrackMap replaces it. It is a separate plugin (same {trackmap} and {gpxtrackmap} tags) to install manually: it takes over your settings and custom templates, then disables GPX-TrackMap. Check your maps, then uninstall GPX-TrackMap.', 'Download Perlimpinpin TrackMap', 'Release notes and explanations', 'I understand'];

			echo '<dialog open style="position:fixed;top:12vh;left:50%;transform:translateX(-50%);z-index:100000;width:min(36rem,92vw);margin:0;padding:1.5rem;border:3px solid #f0ad00;border-radius:.6rem;background:#fff;color:#222;box-shadow:0 0 0 100vmax rgba(0,0,0,.55),0 1rem 3rem rgba(0,0,0,.5);font:16px/1.5 system-ui,sans-serif">'
				. '<h2 style="margin:0 0 .75rem;font-size:1.3rem;color:#a05a00">&#9888; ' . $h($T[0]) . '</h2>'
				. '<p style="margin:0 0 .75rem"><strong>' . $h($T[1]) . '</strong></p>'
				. '<p style="margin:0 0 1rem">' . $h($T[2]) . '</p>'
				. '<p style="margin:0 0 1rem"><a href="' . $h($dl) . '" target="_blank" rel="noopener" style="display:inline-block;margin:0 .5rem .5rem 0;padding:.5rem .9rem;border-radius:.3rem;background:#0d6efd;color:#fff;text-decoration:none">' . $h($T[3]) . '</a>'
				. '<a href="' . $h($inf) . '" target="_blank" rel="noopener" style="display:inline-block;margin:0 0 .5rem;padding:.5rem .9rem;border-radius:.3rem;border:1px solid #6c757d;color:#333;text-decoration:none">' . $h($T[4]) . '</a></p>'
				. '<form method="dialog" style="margin:0;text-align:right"><button type="submit" style="padding:.5rem 1.2rem;border:0;border-radius:.3rem;background:#a05a00;color:#fff;font:inherit;cursor:pointer">' . $h($T[5]) . '</button></form>'
				. '</dialog>';
		} catch (\Throwable $e) {
			// La fenêtre est facultative
		}

		// Numérotation des cartes (mapstyle, maps) changée en 2.27.0 : conversion des réglages déjà enregistrés
		try {
			if ($type === 'install') {
				throw new \RuntimeException('nouvelle installation : rien à convertir');
			}

			$db   = Factory::getContainer()->get(DatabaseInterface::class);
			$q    = $db->getQuery(true)
				->select($db->quoteName(['extension_id', 'params']))
				->from($db->quoteName('#__extensions'))
				->where($db->quoteName('type') . ' = ' . $db->quote('plugin'))
				->where($db->quoteName('folder') . ' = ' . $db->quote('content'))
				->where($db->quoteName('element') . ' = ' . $db->quote('gpxtm'));
			$row  = $db->setQuery($q)->loadObject();

			if ($row) {
				$params = json_decode((string) $row->params, true);
				$params = \is_array($params) ? $params : [];

				if (!isset($params['mapnum'])) {
					$params = self::convertMapParams($params);
					$u      = $db->getQuery(true)
						->update($db->quoteName('#__extensions'))
						->set($db->quoteName('params') . ' = ' . $db->quote(json_encode($params)))
						->where($db->quoteName('extension_id') . ' = ' . (int) $row->extension_id);
					$db->setQuery($u)->execute();
				}
			}
		} catch (\Throwable $e) {
			// La conversion est facultative : une erreur ne doit pas bloquer l'installation
		}

		try {
			$db    = Factory::getContainer()->get(DatabaseInterface::class);
			$query = $db->getQuery(true)
				->select($db->quoteName('update_site_id'))
				->from($db->quoteName('#__update_sites'))
				->where($db->quoteName('location') . ' LIKE ' . $db->quote('%/files/GPX-TrackMap/%'));
			$ids = array_map('intval', (array) $db->setQuery($query)->loadColumn());

			if ($ids) {
				foreach (['#__updates', '#__update_sites_extensions', '#__update_sites'] as $table) {
					$delete = $db->getQuery(true)
						->delete($db->quoteName($table))
						->whereIn($db->quoteName('update_site_id'), $ids);
					$db->setQuery($delete)->execute();
				}
			}
		} catch (\Throwable $e) {
			// Le nettoyage est facultatif : une erreur ne doit pas bloquer l'installation
		}

		return true;
	}

	/**
	 * Anciens numéros de cartes => nouveaux (l'ancien fond « OSMDE », numéro 2, est remplacé par OSM).
	 * Ancien : 0 Satellit, 1 OSM, 2 OSMDE, 3 Open Topo, 4 TopPlusOpen, 5 IGN Satellite, 6 IGN Plan, 7 Pas de carte, 8 Open Sea, 9 Hiking, 10 Cycling.
	 */
	public static function convertMapParams(array $params): array
	{
		$map = [0 => 0, 1 => 1, 2 => 1, 3 => 2, 4 => 3, 5 => 4, 6 => 5, 7 => 6, 8 => 7, 9 => 8, 10 => 9];

		if (isset($params['mapstyle']) && is_numeric($params['mapstyle']) && isset($map[(int) $params['mapstyle']])) {
			$params['mapstyle'] = (string) $map[(int) $params['mapstyle']];
		}

		if (isset($params['maps'])) {
			$list = \is_array($params['maps']) ? $params['maps'] : explode(',', (string) $params['maps']);
			$new  = [];

			foreach ($list as $n) {
				$n = trim((string) $n);

				if ($n !== '' && ctype_digit($n) && isset($map[(int) $n])) {
					$new[$map[(int) $n]] = (string) $map[(int) $n];
				}
			}

			ksort($new);
			$params['maps'] = array_values($new);
		}

		$params['mapnum'] = 1;

		return $params;
	}
}
