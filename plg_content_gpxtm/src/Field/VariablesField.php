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
use Perlimpinpin\Plugin\Content\Gpxtm\Helper\Variables;

/**
 * Champ d'information : affiche la liste des variables dans l'onglet « Variables ».
 * Tous les textes sont traduits avec les fichiers de langue du plugin (fr-FR, en-GB, de-DE, nl-NL) ;
 * le français contenu dans le catalogue sert de texte de secours.
 */
class VariablesField extends FormField
{
	protected $type = 'Variables';

	// Échappe un texte pour l'affichage HTML
	private static function e(string $text): string
	{
		return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
	}

	// Clé de langue d'une variable (même règle que celle qui a servi à écrire les fichiers de langue)
	private static function key(string $name): string
	{
		return 'GPXTM_V_' . trim((string) preg_replace('/[^A-Z0-9]+/', '_', strtoupper($name)), '_');
	}

	// Traduit une clé ; si elle est absente, le texte de secours (français) est utilisé
	private static function tr(string $key, string $fallback): string
	{
		$text = Text::_($key);

		return $text === $key ? $fallback : $text;
	}

	// Dégradé de couleurs de la barre latérale de la carte (même échelle que la barre de couleurs de la carte) : bas = valeur minimale
	private static function gradient(): string
	{
		$n     = 1000;
		$stops = [];

		for ($k = 0; $k <= 20; $k++) {
			$i   = (int) round($k * ($n - 1) / 20);
			$rgb = [];

			foreach ([0.75, 0.50, 0.25] as $pos) {
				$t     = ($i - $pos * $n) / ($n / 3);
				$rgb[] = min(255, (int) round(255 * exp(-$t * $t)));
			}

			$stops[] = 'rgb(' . implode(',', $rgb) . ') ' . ($k * 5) . '%';
		}

		$label = self::e(self::tr('GPXTM_TRCOLMOD_SCALE', 'Échelle de couleurs affichée sur le côté de la carte : du minimum (bas) au maximum (haut)'));

		return '<div style="display:flex;gap:.6em;align-items:stretch;margin-top:.5em"><span title="' . $label . '" style="display:inline-block;width:30px;min-height:90px;border:1px solid #888;background:linear-gradient(to top,'
			. implode(',', $stops) . ')"></span><small style="align-self:center">' . $label . '</small></div>';
	}

	// Construit le contenu de la colonne « Valeurs » (la valeur par défaut est soulignée)
	private static function values(array $row): string
	{
		[$kind, $name, $type, $default, , $options, $hint] = array_pad($row, 7, null);

		// Variables du plugin : la valeur par défaut est définie dans l'administration
		if ($kind === 'plg') {
			$info = $hint ? '<small>' . self::e(self::tr(self::key($name) . '_H', $hint)) . '</small>' : '';

			if ($type === 'pbool') {
				return '1 / 0' . ($info !== '' ? '<br>' . $info : '');
			}

			return $info !== '' ? $info : '<em>' . self::e(self::tr('GPXTM_VARS_TEXT', 'texte')) . '</em>';
		}

		// Balises de modèle
		if ($kind === 'tpl') {
			return '—';
		}

		// Liste d'options (la valeur par défaut est soulignée)
		if ($type === 'bool') {
			$options = ['true', 'false'];
		}

		if (\is_array($options)) {
			$items = [];
			foreach ($options as $option) {
				$text = self::e($option);
				$items[] = ($default !== null && $option === $default) ? '<u>' . $text . '</u>' : $text;
			}

			return implode(' / ', $items);
		}

		// Valeur libre : on souligne la valeur par défaut
		return '<u>' . self::e((string) $default) . '</u>';
	}

	protected function getInput(): string
	{
		// Chargement des fichiers de langue du plugin dans la langue de l'administration
		Factory::getApplication()->getLanguage()->load('plg_content_gpxtm', JPATH_ADMINISTRATOR);

		// Textes d'introduction (texte de secours en français)
		$intro = [
			'Syntaxe : <code>{gpxtrackmap}fichier.gpx;Variable1=valeur;Variable2=valeur{/gpxtrackmap}</code>. Plusieurs fichiers : <code>fichier1.gpx,fichier2.gpx</code>.',
			'La valeur par défaut est <u>soulignée</u>. Les réglages de l’administration les remplacent et les variables saisies dans l’article ont la priorité.',
			'Les valeurs « true / false » acceptent aussi 1 / 0. Les textes s’écrivent avec ou sans guillemets. Les noms de variables ne sont pas sensibles à la casse.',
			'Pour centrer la carte sur un point : <code>{gpxtrackmap}fichier.gpx;49.953814,6.023185,.7;{/gpxtrackmap}</code> (latitude, longitude, rayon en km).',
			'Chaque balise <code>{gpxtrackmap}</code> a ses propres réglages : couleurs, graphiques affichés (<code>showelevation</code>, <code>showslope</code>, <code>showspeed</code>, <code>showcombined</code>), photos, bouton, etc. Couleur des graphiques différente de celle de la trace : <code>gcolor=#ff8800</code>.',
			'Deux fichiers GPX avec des couleurs choisies : dans une seule balise <code>{gpxtrackmap}a.gpx,b.gpx;colors=#ff0000,#0000ff{/gpxtrackmap}</code>, ou dans deux balises, chacune avec sa couleur : <code>{gpxtrackmap}a.gpx;color=#ff0000{/gpxtrackmap}</code> puis <code>{gpxtrackmap}b.gpx;color=#0000ff{/gpxtrackmap}</code>. Les graphiques reprennent la couleur de leur trace.',
			'La variable <code>Scaling</code> (échelle des graphiques) n’est pas utilisable dans une balise.',
			'Toutes les variables des autres onglets sont réunies ici, classées par catégorie (une catégorie par onglet).',
		];

		$part   = (string) ($this->element['part'] ?? 'variables');
		$html   = [];
		$html[] = '<div class="gpxtm-variables">';

		// Onglet « Variables » : toutes les variables des autres onglets, classées par catégorie (une catégorie par onglet)
		$cats = [
			'track'     => ['GPXTM_PLG_TRACK', 'Trace GPX'],
			'map'       => ['GPXTM_PLG_LAYOUT', 'Carte'],
			'mapcontrols' => ['GPXTM_PLG_MAPCONTROLS', 'Serveurs'],
			'charts'    => ['GPXTM_PLG_CHARTS', 'Graphiques'],
			'routes'    => ['GPXTM_PLG_ROUTES', 'Routes'],
			'legends'   => ['GPXTM_PLG_LEGENDS', 'Légendes'],
			'difficulty' => ['GPXTM_PLG_DIFFICULTY', 'Difficulté'],
			'waypoints' => ['GPXTM_PLG_WAYPOINTS', 'Waypoint'],
			'photos'    => ['GPXTM_PLG_PHOTOS', 'Photos'],
			'sigplus'   => ['GPXTM_PLG_SIGPLUS', 'SIG-Plus'],
			'templates' => ['GPXTM_PLG_TEMPLATES', 'Apparence'],
		];

		if ($part === 'variables') {
			$html[] = '<p>' . self::tr('GPXTM_VARS_P0', $intro[0]) . '</p>';
			$html[] = '<ul>';
			for ($i = 1; $i < \count($intro); $i++) {
				$html[] = '<li>' . self::tr('GPXTM_VARS_P' . $i, $intro[$i]) . '</li>';
			}
			$html[] = '</ul>';
		}

		$col1 = self::e(self::tr('GPXTM_VARS_COL1', 'Variable'));
		$col2 = self::e(self::tr('GPXTM_VARS_COL2', 'Signification'));
		$col3 = self::e(self::tr('GPXTM_VARS_COL3', 'Valeurs'));
		$plg  = self::e(self::tr('GPXTM_VARS_PLUGIN', '(plugin)'));

		// Dessine un titre de section et son tableau de variables
		$render = function (array $section, string $tag) use (&$html, $col1, $col2, $col3, $plg, $part): void {
			// Onglets Difficulté et Apparence : le tableau vient sous les réglages, sans titre ni description de section
			$bare = \in_array($part, ['difficulty', 'frames'], true);
			if (!$bare || $part === 'frames') {
				$html[] = '<' . $tag . ' class="mt-4 mb-3" style="line-height:1.3;height:auto;overflow:visible;position:static">' . self::e(self::tr('GPXTM_SEC_' . ($section['n'] + 1), $section['title'])) . '</' . $tag . '>';
				if (!$bare && !empty($section['desc'])) {
					$html[] = '<div class="alert alert-info w-100" style="position:static;margin:0 0 1rem;clear:both">' . self::e(self::tr('GPXTM_SECD_' . ($section['n'] + 1), $section['desc'])) . '</div>';
				}
			}
			$html[] = '<table class="table table-striped table-sm">';
			$html[] = '<thead><tr><th scope="col" style="width:22%">' . $col1 . '</th>'
				. '<th scope="col" style="width:48%">' . $col2 . '</th>'
				. '<th scope="col" style="width:30%">' . $col3 . '</th></tr></thead>';
			$html[] = '<tbody>';

			foreach ($section['rows'] as $row) {
				$kind    = $row[0];
				$keyBase = self::key($row[1]);

				// Le nom de la variable est le même dans toutes les langues, sauf l'exemple de syntaxe fichier.gpx:Style
				$shown = $kind === 'syn' ? self::tr($keyBase . '_N', $row[1]) : $row[1];
				$name  = ($part === 'difficulty' || $part === 'frames' || !empty($section['red'])) ? '<code style="color:#d62828;font-weight:700">' . self::e($shown) . '</code>' : '<code>' . self::e($shown) . '</code>';

				if ($kind === 'plg') {
					$name .= '<br><small>' . $plg . '</small>';
				}

				$vals = self::values($row);

				// Trcolmod : le dégradé de couleurs de la barre latérale de la carte est montré sous les valeurs
				if (strtolower($row[1]) === 'trcolmod') {
					$vals .= self::gradient();
				}

				$html[] = '<tr><td>' . $name . '</td><td>' . self::e(self::tr($keyBase, $row[4])) . '</td><td>' . $vals . '</td></tr>';
			}

			$html[] = '</tbody></table>';
		};

		if ($part === 'variables') {
			// Regroupe les sections par onglet d'origine
			$groups = [];
			foreach (Variables::sections(null) as $section) {
				$groups[$section['tab'] ?? 'track'][] = $section;
			}

			// Compte les variables (les balises de modèle %...% ne sont pas des variables)
			$counts = [];
			foreach ($cats as $tab => $info) {
				$n = 0;
				foreach ($groups[$tab] ?? [] as $section) {
					foreach ($section['rows'] as $row) {
						if ($row[0] === 'js' || $row[0] === 'plg') {
							$n++;
						}
					}
				}
				$counts[$tab] = $n;
			}

			// Index des catégories
			$links = [];
			foreach ($cats as $tab => $info) {
				if (!empty($groups[$tab])) {
					$links[] = '<a href="#gpxtm-cat-' . $tab . '">' . self::e(self::tr($info[0], $info[1])) . '</a> (' . $counts[$tab] . ')';
				}
			}
			$html[] = '<p class="mt-3"><strong>' . self::e(self::tr('GPXTM_VARS_CATS', 'Catégories :')) . '</strong> ' . implode(' · ', $links) . '</p>';

			foreach ($cats as $tab => $info) {
				if (empty($groups[$tab])) {
					continue;
				}
				$label  = self::tr($info[0], $info[1]);
				$html[] = '<h2 id="gpxtm-cat-' . $tab . '" class="mt-5 mb-1 pb-2" style="border-bottom:2px solid #0594d0;line-height:1.3;height:auto;overflow:visible;position:static">'
					. self::e($label) . ' <small class="text-muted fs-6">' . self::e(sprintf(self::tr('GPXTM_VARS_COUNT', '%d variables'), $counts[$tab])) . '</small></h2>';
				$html[] = '<p class="text-muted small mb-0">' . self::e(sprintf(self::tr('GPXTM_VARS_CAT_TAB', 'Réglages de l’onglet « %s » : les variables ci-dessous sont aussi utilisables dans une balise.'), $label)) . '</p>';

				foreach ($groups[$tab] as $section) {
					$render($section, 'h3');
				}
			}
		} else {
			foreach (Variables::sections($part) as $section) {
				$render($section, 'h3');
			}
		}

		$html[] = '</div>';

		return implode("\n", $html);
	}
}
