<?php

/**
 * @package      GPX-TrackMap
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
