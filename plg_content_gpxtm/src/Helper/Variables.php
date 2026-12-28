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
 * Catalogue de toutes les variables utilisables dans une balise {trackmap}.
 *
 * Chaque ligne : [nature, nom, type, valeur par défaut, description, options, indication]
 *  - nature : js (variable du moteur JavaScript), plg (variable du plugin), tpl (balise de modèle), syn (syntaxe)
 *  - type   : bool, num, str, mixed (variables JavaScript) ; pbool, pstr (variables du plugin)
 */
final class Variables
{
	// Types des variables JavaScript, indexés par nom en minuscules : [nom exact, type]
	private static ?array $jsTypes = null;

	// Retourne les types des variables du moteur JavaScript
	public static function jsTypes(): array
	{
		if (self::$jsTypes === null) {
			self::$jsTypes = [];

			foreach (self::sections(null) as $section) {
				foreach ($section['rows'] as $row) {
					if ($row[0] === 'js') {
						self::$jsTypes[strtolower($row[1])] = [$row[1], $row[2]];
					}
				}
			}
		}

		return self::$jsTypes;
	}

	// Variables du moteur JavaScript du plugin (les autres variables du catalogue ne sont pas utilisées par ce moteur)
	private const SUPPORTED = [
		'scrollwheelzoom', 'overlay', 'wpcluster', 'zoom', 'maxzoom', 'minzoom', 'showmaptypecontroll', 'fullscreenbutton', 'currentlocationbutton', 'replay', 'replayduration', 'replayauto', 'replayspeed', 'esttime', 'estspeed', 'estclimb', 'printbutton', 'printqr', 'printurl', 'printtitle',
		'legende', 'legende_bas', 'legende_info', 'legende_trk', 'legende_rte', 'legende_wpt',
		'trackover', 'trackclick', 'shtrname', 'shtrcmt', 'shtrdesc', 'shtrx', 'shtrt', 'shtrtwob', 'shtrh', 'shtrrr', 'shtrsavg', 'shtrs', 'shtrv', 'shtrpace',
		'shtrhr', 'shtrcad', 'shtratemp', 'shtrlatlon', 'shtrtges', 'shtrtgeswob', 'shtrvmitt', 'shtrvmittwob', 'shtrvmittpace', 'shtrvmittpacewob',
		'shwpname', 'shwptooltip', 'shwplabel', 'shwpcmt', 'shwpdesc', 'shwptime', 'shwplatlon',
		'arrowtrack', 'arrowtrackcol', 'arrowsymbol', 'arrowspace', 'minspeed', 'smoothele', 'smoothslope', 'smoothspeed', 'chartselect', 'tcols', 'twidth', 'topac', 'trcolmod', 'tcasing', 'trcolgraph', 'gintensity', 'trackwpt', 'trackwptname', 'shtrstart', 'shtrziel', 'rcols', 'rwidth', 'ropac',
		'defaulticon', 'gpxtracks', 'gpxrouten', 'gpxwegpunkte', 'bildpfad', 'gpxpfad', 'groesseminibild',
	];

	// Retourne les sections et leurs variables utilisables : les variables du moteur absentes de SUPPORTED sont retirées
	// et chaque section garde son numéro d'origine ('n') pour retrouver son titre traduit
	public static function sections(?string $tab = 'variables'): array
	{
		$out = [];

		foreach (self::allSections() as $n => $section) {
			if ($tab !== null && ($section['part'] ?? $section['tab'] ?? 'variables') !== $tab) {
				continue;
			}

			$rows = array_values(array_filter($section['rows'], static fn ($row) => $row[0] !== 'js' || \in_array(strtolower($row[1]), self::SUPPORTED, true)));

			if ($rows) {
				$out[] = ['title' => $section['title'], 'desc' => $section['desc'] ?? '', 'rows' => $rows, 'n' => $n, 'tab' => $section['tab'] ?? 'variables', 'red' => !empty($section['red'])];
			}
		}

		return $out;
	}

	// Catalogue complet (avant filtrage)
	private static function allSections(): array
	{
		return [
			[
				'title' => 'Graphiques affichés',
				'tab'   => 'charts',
				'rows'  => [
					['js', 'Bestaetigung', 'bool', 'true', 'Demande au visiteur s’il accepte le chargement de contenus externes (images de cartes et éventuellement scripts)', null, null],
					['js', 'Doclang', 'str', '"auto"', 'Langue des textes de la carte et des graphiques', ['"auto"', '"de"', '"en"', '"fr"', '"es"', '"it"', '"nl"', '"pl"', '"ru"', '"ar"', '"uk"', '"pt"'], null],
					['js', 'Unit', 'str', '"si"', 'Unités : m/km (si), mile/ft et température en °F (us), mile/ft (en), NM/ft (air), sm/ft (water)', ['"si"', '"us"', '"en"', '"air"', '"water"'], null],
					['js', 'Linktarget', 'str', '""', 'Ouverture des liens : "" = fenêtre actuelle, "popup" = fenêtre popup, autre texte = nouvelle fenêtre ou nouvel onglet (le texte est utilisé comme attribut target)', ['""', '"popup"', '"nom_de_cible"'], null],
					['js', 'Popup_Pars', 'str', '"width=900,height=790,screenX=970,screenY=0,status=yes,scrollbars=yes"', 'Paramètres de la fenêtre popup (avec Linktarget="popup")', null, null],
					['js', 'Dateitrenner', 'str', '","', 'Caractère qui sépare plusieurs noms de fichiers GPX', null, null],
					['plg', 'showelevation', 'pbool', null, 'Affiche le graphique du dénivelé (uniquement si le fichier GPX contient les altitudes)', null, 'valeur par défaut : réglage de l’administration'],
					['plg', 'showslope', 'pbool', null, 'Affiche le graphique de la pente (uniquement si le fichier GPX contient les altitudes)', null, 'valeur par défaut : réglage de l’administration'],
					['plg', 'showspeed', 'pbool', null, 'Affiche le graphique de la vitesse (uniquement si le fichier GPX contient les heures)', null, 'valeur par défaut : réglage de l’administration'],
				],
			],
			[
				'title' => 'Template',
				'tab'   => 'templates',
				'rows'  => [
					['plg', 'tmpl', 'pstr', null, 'Fichier modèle (template) utilisé par défaut, situé dans le dossier tmpl du plugin', null, 'tmpl0.html à tmpl5.html, tmpl-complet.html'],
					['plg', 'ctmpl', 'pstr', null, 'Fichier modèle utilisé pour cette carte uniquement', null, 'ex. ctmpl=tmpl1.html'],
					['plg', 'hpmap_width', 'pstr', null, 'Largeur des graphiques (remplace %MAP_HP_WIDTH%)', null, 'ex. 100% ou 600px'],
					['plg', 'hpmap_height', 'pstr', null, 'Hauteur des graphiques (remplace %MAP_HP_HEIGHT%)', null, 'ex. 150px'],
					['plg', 'spmap_width', 'pstr', null, 'Largeur du graphique de la pente (remplace %MAP_SP_WIDTH%)', null, 'ex. 100% ou 600px'],
					['plg', 'spmap_height', 'pstr', null, 'Hauteur du graphique de la pente (remplace %MAP_SP_HEIGHT%)', null, 'ex. 150px'],
					['plg', 'vpmap_width', 'pstr', null, 'Largeur du graphique de la vitesse (remplace %MAP_VP_WIDTH%)', null, 'ex. 100% ou 600px'],
					['plg', 'vpmap_height', 'pstr', null, 'Hauteur du graphique de la vitesse (remplace %MAP_VP_HEIGHT%)', null, 'ex. 150px'],
					['tpl', '%MAPID%', '', null, 'Identifiant unique de la carte ; on y ajoute _hp, _sp… pour les graphiques', null, null],
					['tpl', '%GPXVIEW%', '', null, 'Remplacé par gpxview:fichier.gpx:Style (classe de la carte)', null, null],
					['tpl', '%MAPWIDTH%', '', null, 'Largeur de la carte', null, null],
					['tpl', '%MAPHEIGHT%', '', null, 'Hauteur de la carte', null, null],
					['tpl', '%MAP_HP_WIDTH%', '', null, 'Largeur des graphiques', null, null],
					['tpl', '%MAP_HP_HEIGHT%', '', null, 'Hauteur des graphiques', null, null],
					['tpl', '%MAP_SP_WIDTH% / %MAP_SP_HEIGHT%', '', null, 'Dimensions du graphique de la pente', null, null],
					['tpl', '%MAP_VP_WIDTH% / %MAP_VP_HEIGHT%', '', null, 'Dimensions du graphique de la vitesse', null, null],
					['tpl', '%MAP_CP_WIDTH% / %MAP_CP_HEIGHT%', '', null, 'Dimensions du graphique combiné', null, null],
					['tpl', '%GPXHREF%', '', null, 'URL du fichier GPX', null, null],
					['tpl', '%GPXDOWN%', '', null, 'Bouton de téléchargement du GPX et avertissement éventuel', null, null],
					['tpl', '%MAPID%_hp', '', null, 'Graphique de l’altitude en fonction de la distance', null, null],
					['tpl', '%MAPID%_hpt', '', null, 'Graphique de l’altitude en fonction du temps', null, null],
					['tpl', '%MAPID%_sp', '', null, 'Graphique de la pente en fonction de la distance', null, null],
					['tpl', '%MAPID%_spt', '', null, 'Graphique de la pente en fonction du temps', null, null],
					['tpl', '%MAPID%_vp', '', null, 'Graphique de la vitesse en fonction de la distance', null, null],
					['tpl', '%MAPID%_vpt', '', null, 'Graphique de la vitesse en fonction du temps', null, null],
					['tpl', '%MAPID%_hrp', '', null, 'Graphique de la fréquence cardiaque en fonction de la distance', null, null],
					['tpl', '%MAPID%_hrpt', '', null, 'Graphique de la fréquence cardiaque en fonction du temps', null, null],
					['tpl', '%MAPID%_cadp', '', null, 'Graphique de la cadence en fonction de la distance', null, null],
					['tpl', '%MAPID%_cadpt', '', null, 'Graphique de la cadence en fonction du temps', null, null],
					['tpl', '%MAPID%_atempp', '', null, 'Graphique de la température en fonction de la distance', null, null],
					['tpl', '%MAPID%_atemppt', '', null, 'Graphique de la température en fonction du temps', null, null],
					['tpl', '%MAPID%_wpt', '', null, 'Graphique de la distance en fonction du temps', null, null],
					['tpl', '%MAPID%_cp', '', null, 'Graphique combiné : dénivelé, pente et vitesse avec cases à cocher', null, null],
					['tpl', '%MAPID%_profiles', '', null, 'Élément qui entoure les graphiques (adapte leur taille quand il est redimensionné)', null, null],
				],
			],
			[
				'title' => 'Affichage de la carte',
				'tab'   => 'map',
				'rows'  => [
					['plg', 'map_width', 'pstr', null, 'Largeur de la carte (remplace %MAPWIDTH%)', null, 'ex. 100% ou 600px'],
					['plg', 'map_height', 'pstr', null, 'Hauteur de la carte (remplace %MAPHEIGHT%)', null, 'ex. 400px'],
					['js', 'Fullscreenbutton', 'bool', 'false', 'Affiche en haut à droite de la carte un bouton plein écran', null, null],
					['js', 'Currentlocationbutton', 'bool', 'false', 'Affiche un bouton pour afficher la position actuelle et la direction du mouvement', null, null],
					['js', 'Shtrstart', 'bool', 'false', 'Marque le début de la trace', null, null],
					['js', 'Shtrziel', 'bool', 'false', 'Marque la fin de la trace', null, null],
					['plg', 'recenter', 'pbool', null, 'Affiche sur la carte un bouton qui recentre la vue sur l’ensemble du GPX', null, 'valeur par défaut : réglage de l’administration'],
					['js', 'Scrollwheelzoom', 'bool', 'true', 'Active ou désactive le zoom avec la molette de la souris', null, 'valeur par défaut : réglage de l’administration'],
					['js', 'Zoom', 'num', '0', 'Niveau de zoom de départ de la carte (1 à 19 ; 0 = la vue s’ajuste à la trace). La vue est centrée sur le point donné dans la balise (latitude,longitude,rayon) ou, à défaut, sur la trace ; le bouton Recentrer ramène à tout le GPX', null, 'ex. Zoom=14'],
					['js', 'Maxzoom', 'num', '0', 'Niveau de zoom maximal que le visiteur peut atteindre (0 = limite du fond de carte)', null, 'ex. Maxzoom=16'],
					['js', 'Minzoom', 'num', '0', 'Niveau de zoom minimal que le visiteur peut atteindre (0 = limite du fond de carte)', null, 'ex. Minzoom=8'],
				],
			],
			[
				'title' => 'Légende au-dessus de la carte',
				'desc'  => 'Barre d’informations affichée au-dessus de la carte, une ligne par trace : choisissez les éléments à montrer (nom, distance, dénivelé, altitudes, pente, durées, vitesses…). Sans heures dans le fichier, <code>Esttime=1</code> ajoute une tuile « Durée estimée ≈ … ».',
				'tab'   => 'legends',
				'rows'  => [
					['plg', 'showtrackinfo', 'pbool', null, 'Affiche au-dessus de la carte les informations de chaque trace : distance, dénivelés, altitudes, pente, durées, vitesses… Avec tmpl-complet l’option de l’administration suffit ; avec un autre modèle, écrire showtrackinfo=1 dans la balise', null, 'valeur par défaut : réglage de l’administration'],
					['plg', 'bar_name', 'pbool', null, 'Au-dessus de la carte : nom de la trace', null, 'valeur par défaut : réglage de l’administration'],
					['plg', 'bar_cmt', 'pbool', null, 'Au-dessus de la carte : commentaire', null, 'valeur par défaut : réglage de l’administration'],
					['plg', 'bar_desc', 'pbool', null, 'Au-dessus de la carte : description', null, 'valeur par défaut : réglage de l’administration'],
					['plg', 'bar_dist', 'pbool', null, 'Au-dessus de la carte : distance', null, 'valeur par défaut : réglage de l’administration'],
					['plg', 'bar_gain', 'pbool', null, 'Au-dessus de la carte : dénivelé cumulé', null, 'valeur par défaut : réglage de l’administration'],
					['plg', 'bar_alt', 'pbool', null, 'Au-dessus de la carte : altitude minimale et maximale', null, 'valeur par défaut : réglage de l’administration'],
					['plg', 'bar_slope', 'pbool', null, 'Au-dessus de la carte : pente minimale et maximale', null, 'valeur par défaut : réglage de l’administration'],
					['plg', 'bar_slopeavg', 'pbool', null, 'Au-dessus de la carte : pente moyenne en montée et en descente', null, 'valeur par défaut : réglage de l’administration'],
					['plg', 'bar_date', 'pbool', null, 'Au-dessus de la carte : date du trajet', null, 'valeur par défaut : réglage de l’administration'],
					['plg', 'bar_time', 'pbool', null, 'Au-dessus de la carte : durée totale d’après les heures du fichier (sans heures : durée estimée avec Esttime=1)', null, 'valeur par défaut : réglage de l’administration'],
					['plg', 'bar_moving', 'pbool', null, 'Au-dessus de la carte : durée en mouvement', null, 'valeur par défaut : réglage de l’administration'],
					['plg', 'bar_speed', 'pbool', null, 'Au-dessus de la carte : vitesse moyenne', null, 'valeur par défaut : réglage de l’administration'],
					['plg', 'bar_speedmov', 'pbool', null, 'Au-dessus de la carte : vitesse moyenne en mouvement', null, 'valeur par défaut : réglage de l’administration'],
					['plg', 'bar_pace', 'pbool', null, 'Au-dessus de la carte : allure', null, 'valeur par défaut : réglage de l’administration'],
					['plg', 'bar_pacemov', 'pbool', null, 'Au-dessus de la carte : allure en mouvement', null, 'valeur par défaut : réglage de l’administration'],
					['plg', 'bar_hr', 'pbool', null, 'Au-dessus de la carte : fréquence cardiaque moyenne', null, 'valeur par défaut : réglage de l’administration'],
					['plg', 'bar_cad', 'pbool', null, 'Au-dessus de la carte : cadence moyenne', null, 'valeur par défaut : réglage de l’administration'],
					['plg', 'bar_temp', 'pbool', null, 'Au-dessus de la carte : température moyenne', null, 'valeur par défaut : réglage de l’administration'],
				],
			],
			[
				'title' => 'Étiquette d’informations sur la carte',
				'tab'   => 'waypoints',
				'rows'  => [
					['js', 'Shwpname', 'bool', 'false', 'Affiche le contenu du champ name dans l’info du waypoint', null, null],
					['js', 'Shwptooltip', 'bool', 'false', 'Affiche le contenu du champ name au-dessus du waypoint, dans une info-bulle (osm uniquement)', null, null],
					['js', 'Shwplabel', 'bool', 'false', 'Affiche en permanence l’intitulé de chaque waypoint (nom, sinon commentaire, sinon description) à côté de son icône, sans cliquer ; un clic sur l’icône le masque, un second clic le réaffiche', null, null],
					['js', 'Shwpcmt', 'bool', 'false', 'Affiche le contenu du champ cmt dans l’info du waypoint', null, null],
					['js', 'Shwpdesc', 'bool', 'false', 'Affiche le contenu du champ desc dans l’info du waypoint', null, null],
					['js', 'Shwptime', 'bool', 'false', 'Affiche l’heure dans l’info du waypoint', null, null],
					['js', 'Shwplatlon', 'bool', 'false', 'Affiche les coordonnées géographiques dans l’info du waypoint', null, null],
				],
			],
			[
				'title' => 'Légende au-dessous de la carte',
				'desc'  => 'Légende avec cases à cocher (traces, routes, waypoints) : sous la carte avec Legende_bas, ou sur la carte avec Legende. Les trois variables Legende_trk, Legende_rte et Legende_wpt et Legende_info s’appliquent aux deux.',
				'tab'   => 'legends',
				'rows'  => [
					['js', 'Legende', 'bool', 'false', 'Affiche la légende sur la carte (liste des traces, routes et waypoints avec cases à cocher) ; Legende=1 ou Legende=0', null, 'valeur par défaut : réglage de l’administration'],
					['js', 'Legende_bas', 'bool', 'false', 'Affiche la même légende sous la carte, au lieu de la placer sur la carte ; Legende_bas=1 ou Legende_bas=0', null, 'valeur par défaut : réglage de l’administration'],
					['js', 'Legende_trk', 'bool', 'true', 'Coche les traces dans la légende (affichées dès l’ouverture de la page)', null, null],
					['js', 'Legende_rte', 'bool', 'true', 'Coche les routes dans la légende (affichées dès l’ouverture de la page)', null, null],
					['js', 'Legende_wpt', 'bool', 'true', 'Coche les waypoints dans la légende (affichés dès l’ouverture de la page)', null, null],
					['js', 'Legende_info', 'bool', 'false', 'Ajoute à chaque ligne de la légende les informations de la trace ou de la route (distance, dénivelé, durée)', null, null],
				],
			],
			[
				'title' => 'Légende au-dessus de la carte (suite)',
				'tab'   => 'legends',
				'rows'  => [],
			],
			[
				'title' => 'Informations de la bulle',
				'desc'  => 'Informations affichées dans la bulle qui s’ouvre au survol ou au clic sur une trace : choisissez les éléments à montrer.',
				'tab'   => 'legends',
				'rows'  => [
					['js', 'Trackover', 'bool', 'false', 'Affiche l’info de la trace ou de la route quand la souris la survole', null, null],
					['js', 'Shtrcmt', 'bool', 'false', 'Affiche le contenu du champ cmt dans l’info de la trace', null, null],
					['js', 'Shtrdesc', 'bool', 'false', 'Affiche le contenu du champ desc dans l’info de la trace', null, null],
					['js', 'Minspeed', 'num', '1.8', 'Vitesse minimale (km/h) pour qu’un déplacement compte dans la durée en mouvement : en dessous, le point est considéré comme une pause (durée et vitesse moyennes en mouvement)', null, null],
					['js', 'Shtrtges', 'bool', 'false', 'Affiche la durée totale de la trace', null, null],
					['js', 'Shtrtgeswob', 'bool', 'false', 'Affiche la durée totale en mouvement', null, null],
					['js', 'Shtrvmitt', 'bool', 'false', 'Affiche la vitesse moyenne dans l’info de la trace', null, null],
					['js', 'Shtrvmittwob', 'bool', 'false', 'Affiche la vitesse moyenne en tenant compte des pauses', null, null],
					['js', 'Shtrvmittpace', 'bool', 'false', 'Affiche la vitesse moyenne en min/km', null, null],
					['js', 'Shtrvmittpacewob', 'bool', 'false', 'Affiche la vitesse moyenne en min/km en tenant compte des pauses', null, null],
					['js', 'Trackclick', 'bool', 'false', 'Affiche l’info de la trace ou de la route quand on clique dessus', null, null],
					['plg', 'showclickalt', 'pbool', null, 'Affiche l’altitude du point cliqué dans l’infobulle de la trace (équivalent de Shtrh)', null, 'valeur par défaut : réglage de l’administration'],
					['js', 'Shtrname', 'bool', 'false', 'Affiche le contenu du champ name dans l’info de la trace', null, null],
					['js', 'Shtrx', 'bool', 'false', 'Affiche la distance dans l’info de la trace', null, null],
					['js', 'Shtrt', 'bool', 'false', 'Affiche la durée dans l’info de la trace', null, null],
					['js', 'Shtrtwob', 'bool', 'false', 'Affiche la durée en mouvement dans l’info de la trace', null, null],
					['js', 'Shtrtabs', 'mixed', 'false', 'Affiche l’heure absolue au lieu du temps écoulé depuis le départ : dans l’info au clic ou au survol (k), comme graduation de l’axe du graphique (p), ou les deux (kp)', ['false', '"k"', '"p"', '"kp"'], null],
					['js', 'Movevmin', 'num', '1', 'Vitesse minimale pour considérer qu’il y a mouvement', null, null],
					['js', 'Shtrh', 'bool', 'false', 'Affiche l’altitude dans l’info de la trace', null, null],
					['js', 'Shtrrr', 'bool', 'false', 'Affiche le dénivelé positif cumulé (positif et négatif, du départ au point cliqué ; total de la trace après « / ») dans l’info de la trace', null, null],
					['js', 'Shtrsavg', 'bool', 'false', 'Affiche la pente moyenne en montée et en descente de la trace dans l’info de la trace', null, null],
					['js', 'Shtrs', 'bool', 'false', 'Affiche la pente dans l’info de la trace', null, null],
					['js', 'Shtrv', 'bool', 'false', 'Affiche la vitesse dans l’info de la trace', null, null],
					['js', 'Shtrpace', 'bool', 'false', 'Affiche l’allure (pace) dans l’info de la trace', null, null],
					['js', 'Shtrhr', 'bool', 'false', 'Affiche la fréquence cardiaque dans l’info de la trace', null, null],
					['js', 'Shtrcad', 'bool', 'false', 'Affiche la cadence de pédalage dans l’info de la trace', null, null],
					['js', 'Shtratemp', 'bool', 'false', 'Affiche la température dans l’info de la trace', null, null],
					['js', 'Shtrlatlon', 'bool', 'false', 'Affiche les coordonnées géographiques du point de la trace', null, null],
				],
			],
			[
				'title' => 'Graphique',
				'tab'   => 'charts',
				'rows'  => [
					['plg', 'gcolors', 'pstr', null, 'Couleurs des graphiques de cette carte, dans l’ordre des fichiers GPX ; vide = couleur de chaque trace', null, 'ex. gcolors=#ff8800,#0088ff'],
					['plg', 'gcolor', 'pstr', null, 'Couleur des graphiques (raccourci de gcolors pour un seul fichier GPX)', null, 'ex. gcolor=#ff8800'],
					['js', 'Plotframecol', 'str', '"black"', 'Couleur du cadre du graphique', null, null],
					['js', 'Plotgridcol', 'str', '"gray"', 'Couleur de la grille', null, null],
					['js', 'Plotlabelcol', 'str', '"black"', 'Couleur des légendes des axes', null, null],
					['js', 'Plotmarkercol', 'str', '"black"', 'Couleur du marqueur dans le graphique', null, null],
					['js', 'Profilfillopac', 'num', '0', 'Saturation de la couleur sous la courbe du profil (0 à 1 ; 0 = désactivé)', null, null],
					['plg', 'satprofile', 'pstr', null, 'Saturation de la couleur sous la courbe du profil (0 à 1) ; équivalent de Profilfillopac', null, 'valeur par défaut : réglage de l’administration'],
					['plg', 'profilecolor', 'pstr', null, 'Couleur de la première trace et des profils', null, 'code #rrggbb ; valeur par défaut : réglage de l’administration'],
					['js', 'Smoothele', 'num', '0', 'Lissage de la courbe d’altitude (dénivelé) : de 0 (aucun) à 10 (maximum). La fenêtre de lissage représente 1 % (niveau 1) à 10 % (niveau 10) de la longueur de la trace', null, 'ex. Smoothele=3'],
					['js', 'Smoothslope', 'num', '0', 'Lissage de la courbe de pente : de 0 (aucun) à 10 (maximum) ; la pente est très irrégulière, un niveau 4 à 6 la rend lisible', null, 'ex. Smoothslope=5'],
					['js', 'Smoothspeed', 'num', '0', 'Lissage de la courbe de vitesse : de 0 (aucun) à 10 (maximum)', null, 'ex. Smoothspeed=4'],
					['js', 'Trcolgraph', 'bool', 'false', 'Colore aussi les graphiques avec l’échelle de Trcolmod (la courbe prend, en chaque point, la couleur de la valeur choisie)', null, null],
					['js', 'Gintensity', 'str', '""', 'Intensité de la couleur des graphiques selon les données : couleur claire pour les valeurs faibles, de plus en plus intense pour les fortes. true = selon la courbe elle-même ; h, s ou v = selon l’altitude, la pente ou la vitesse', ['""', '"true"', '"h"', '"s"', '"v"'], null],
				],
			],
			[
				'title' => 'Fichier GPX',
				'tab'   => 'track',
				'rows'  => [
					['js', 'Gpxtracks', 'bool', 'true', 'Charge les traces du fichier GPX', null, null],
					['js', 'Gpxpfad', 'str', '""', 'Chemin du dossier des fichiers GPX (déjà renseigné par le plugin)', null, null],
					['plg', 'gpxpath', 'pstr', null, 'Dossier des fichiers GPX, dans le dossier images du site', null, 'valeur par défaut : réglage de l’administration'],
					['plg', 'downloadgpx', 'pbool', null, 'Affiche au-dessus de la carte le bouton de téléchargement du fichier GPX (le premier fichier de la balise) ; l’avertissement sur les modifications éventuelles, réglé dans l’administration, ne s’affiche qu’avec ce bouton', null, 'valeur par défaut : réglage de l’administration'],
					['plg', 'downloadtext', 'pstr', null, 'Texte du bouton de téléchargement', null, 'vide = texte par défaut de la langue'],
					['plg', 'downloadcolor', 'pstr', null, 'Couleur du bouton de téléchargement', null, 'code #rrggbb ; valeur par défaut : réglage de l’administration'],
					['js', 'Tracks_verbinden', 'bool', 'false', 'Relie les traces dans le graphique (axe de distance ou de temps continu)', null, null],
					['js', 'Tracks_dateiuebergreifend_verbinden', 'bool', 'false', 'Relie aussi les traces de fichiers différents dans le graphique', null, null],
					['js', 'Tracksort', 'bool', 'true', 'Classe les traces du graphique par heure de départ', null, null],
					['js', 'Displaycolor', 'bool', 'false', 'Reprend la couleur de ligne du fichier GPX (actuellement Garmin uniquement)', null, null],
					['js', 'Laengen3d', 'bool', 'false', 'Tient compte des dénivelés dans le calcul des distances', null, null],
					['js', 'Tkorr', 'bool', 'true', 'Affiche l’heure selon le fuseau horaire du navigateur (sinon UTC)', null, null],
					['js', 'Tdiff', 'num', '0', 'Décalage horaire, en heures, pour l’heure affichée dans la fenêtre d’info', null, null],
					['js', 'Usegpxbounds', 'bool', 'false', 'Cadre la carte d’après la balise bounds du fichier GPX', null, null],
					['js', 'Readspeed', 'bool', 'true', 'Utilise la balise speed du fichier GPX si elle existe', null, null],
					['js', 'Speedfaktor', 'num', '3.6', 'Facteur d’étalonnage de la balise speed (3,6 pour des m/s ; 1,609344 pour des mph ; 1 pour des km/h)', null, null],
					['js', 'Unwraplon', 'bool', 'true', 'Corrige les longitudes lors du passage de la ligne des 180°', null, null],
					['js', 'Hglatt', 'bool', 'false', 'Lisse le profil d’altitude à l’affichage', null, null],
					['js', 'Hglattlaen', 'num', '500', 'Longueur de l’intervalle de lissage du profil d’altitude, en mètres (pour le calcul de la pente et, si besoin, l’affichage)', null, null],
					['js', 'Vglatt', 'bool', 'false', 'Lisse le profil de vitesse', null, null],
					['js', 'Vglattlaen', 'num', '100', 'Longueur de l’intervalle de lissage du profil de vitesse, en mètres', null, null],
					['js', 'Hfaktor', 'num', '1', 'Facteur d’étalonnage de l’altitude', null, null],
					['js', 'Sfaktor', 'num', '1', 'Facteur d’étalonnage de la pente', null, null],
					['js', 'Vfaktor', 'num', '1', 'Facteur d’étalonnage de la vitesse', null, null],
					['js', 'Wfaktor', 'num', '1', 'Facteur d’étalonnage de la distance', null, null],
					['js', 'Tfaktor', 'num', '1', 'Facteur d’étalonnage de la température', null, null],
					['js', 'Toffset', 'num', '0', 'Décalage d’étalonnage de la température', null, null],
				],
			],
			[
				'title' => 'Affichage de la trace',
				'tab'   => 'track',
				'rows'  => [
					['plg', 'difcolors', 'pbool', null, 'Donne une couleur différente à chaque fichier GPX de la page (trace et graphiques)', null, 'valeur par défaut : réglage de l’administration'],
					['plg', 'colors', 'pstr', null, 'Couleurs des traces de cette carte, dans l’ordre des fichiers GPX ; les graphiques reprennent la couleur de leur trace', null, 'ex. colors=#ff0000,#0000ff pour a.gpx,b.gpx'],
					['plg', 'color', 'pstr', null, 'Couleur de la trace (raccourci de colors pour un seul fichier GPX)', null, 'ex. color=#0000ff'],
					['js', 'Tcols', 'str', '"#ff0000,#00ff00,#0000ff,#eeee00,#ff00ff,#00ffff,#000000"', 'Couleurs des traces (codes #rrggbb séparés par des virgules)', null, null],
					['js', 'Twidth', 'num', '2', 'Épaisseur de la ligne des traces', null, null],
					['js', 'Topac', 'num', '0.8', 'Opacité de la couleur des traces (0 à 1)', null, null],
					['js', 'Trcolmod', 'str', '""', 'Colore la trace selon l’altitude (h), la pente (s), la vitesse (v), la cadence (cad), la fréquence cardiaque (hr) ou la température (atemp)', ['""', '"h"', '"s"', '"v"', '"hr"', '"cad"', '"atemp"'], null],
					['js', 'Tcasing', 'str', '"#ffffff"', 'Contour de la trace colorée (avec Trcolmod) : couleur du contour, un peu plus large que la trace pour qu’elle ressorte sur tous les fonds de carte ; none = sans contour', ['"#ffffff"', '"#000000"', '"none"'], null],
					['js', 'Arrowtrack', 'bool', 'false', 'Affiche sur la trace une flèche qui indique le sens du déplacement', null, null],
					['js', 'Arrowtrackcol', 'str', '""', 'Couleur de la flèche ; si vide, la couleur de la trace est utilisée', null, null],
					['js', 'Arrowspace', 'num', '220', 'Distance entre deux flèches de direction, en pixels de l’écran (60 à 1000)', null, null],
					['js', 'Arrowsymbol', 'str', '"➤"', 'Symbole de la flèche, pour les traces et les routes', null, null],
					['js', 'Trackmarker', 'mixed', '""', 'Distance en km entre les marqueurs placés sur la trace ; vide = aucun marqueur (osm uniquement)', null, null],
				],
			],
			[
				'title' => 'Affichage au suivi de la souris',
				'tab'   => 'track',
				'rows'  => [
					['js', 'Ocol', 'str', '"#000000"', 'Couleur de la trace ou de la route au survol ; si vide, la couleur d’origine est conservée (osm uniquement)', null, null],
					['js', 'Owidth', 'num', '3', 'Épaisseur de la ligne de la trace ou de la route au survol', null, null],
				],
			],
			[
				'title' => 'Waypoints',
				'desc'  => 'Le regroupement des waypoints proches sous une icône numérotée se règle dans l’onglet Waypoints (Wpcluster).',
				'tab'   => 'waypoints',
				'rows'  => [
					['js', 'Gpxwegpunkte', 'bool', 'true', 'Charge les waypoints du fichier GPX', null, null],
					['js', 'Shwpshadow', 'bool', 'true', 'Affiche les icônes des waypoints avec une ombre', null, null],
					['js', 'Wpcluster', 'bool', 'false', 'Regroupe sous une icône numérotée les waypoints trop proches pour être distingués ; un clic zoome sur eux (liste à l’échelle maximale), et le regroupement se refait à chaque zoom', null, 'ex. Wpcluster=1'],
					['js', 'Defaulticon', 'str', '""', 'Icône affichée quand le fichier GPX n’en précise aucune ou une icône inconnue ; la liste des icônes est dans l’onglet Waypoint', null, null],
				],
			],
			[
				'title' => 'Photos',
				'tab'   => 'photos',
				'rows'  => [
					['plg', 'showimages', 'pbool', null, 'Affiche sous la carte les photos portant le nom du fichier GPX', null, 'valeur par défaut : réglage de l’administration'],
					['plg', 'imgwidth', 'pstr', null, 'Largeur de chaque photo sous la carte : 50% (2 par ligne), 33% (3 par ligne), 25% (4 par ligne), 300px…', null, 'valeur par défaut : 50%'],
					['plg', 'imgheight', 'pstr', null, 'Hauteur de chaque photo (ex. 200px) : les photos sont alors recadrées à cette hauteur ; vide = hauteur automatique', null, 'valeur par défaut : vide (automatique)'],
					['plg', 'photo_radius', 'pstr', null, 'Rayon des coins arrondis des photos sous la carte, en pixels (0 à 60 ; 0 = angles droits)', null, 'valeur par défaut : 0'],
					['plg', 'geoimg', 'pbool', null, 'Affiche sur la carte les photos contenant des coordonnées GPS', null, 'valeur par défaut : réglage de l’administration'],
					['plg', 'photomap', 'pbool', null, 'Carte de photos sans fichier GPX : le contenu de la balise est un dossier de photos (dans le dossier des photos) ; les photos qui ont des coordonnées GPS sont placées sur la carte', null, 'valeur par défaut : non ; ex. photomap=1'],
					['plg', 'photomatch', 'pbool', null, 'Place sur la carte les photos sans GPS d’après leur heure de prise de vue, comparée à l’heure des points de la trace (nécessite geoimg=1 et une trace avec des heures sur les points ; la durée estimée Esttime ne sert pas à cela)', null, 'valeur par défaut : réglage de l’administration (0)'],
					['plg', 'photooffset', 'pstr', null, 'Décalage de l’horloge de l’appareil par rapport à l’heure UTC, en heures (2, +2, -5.5). Vide : décalage enregistré par l’appareil, sinon fuseau horaire du site Joomla', null, 'valeur par défaut : vide (automatique)'],
					['plg', 'photomaxgap', 'pstr', null, 'Écart maximal, en minutes, entre la photo et le début ou la fin de la trace ; au-delà, la photo n’est pas placée', null, 'valeur par défaut : 30'],
					['plg', 'gpximagepath', 'pstr', null, 'Dossier des photos, dans le dossier images du site', null, 'valeur par défaut : réglage de l’administration'],
					['js', 'Bildpfad', 'str', '""', 'Chemin du dossier des images (déjà renseigné par le plugin)', null, null],
					['js', 'Groesseminibild', 'num', '60', 'Taille en pixels de l’aperçu des waypoints image (149 au maximum)', null, null],
					['js', 'Bildwegpunkticon', 'str', '"Bild"', 'Nom de l’icône des waypoints image ; si vide, le nom de l’icône du fichier GPX est utilisé', null, null],
				],
			],
			[
				'title' => 'Routes : paramètres spécifiques',
				'desc'  => 'Les graphiques, les données du parcours et la durée estimée ne concernent que les traces ; l’animation fonctionne aussi sur un fichier qui ne contient que des routes.',
				'tab'   => 'routes',
				'rows'  => [
					['js', 'Gpxrouten', 'bool', 'true', 'Charge les routes du fichier GPX', null, null],
					['js', 'Rcols', 'str', '"#800000,#008000,#000080,#808000,#800080,#008080,#808080"', 'Couleurs des routes (codes #rrggbb séparés par des virgules)', null, null],
					['js', 'Rwidth', 'num', '2', 'Épaisseur de la ligne des routes', null, null],
					['js', 'Ropac', 'num', '0.8', 'Opacité de la couleur des routes (0 à 1)', null, null],
					['js', 'Shrtstart', 'bool', 'false', 'Marque le début de la route', null, null],
					['js', 'Shrtziel', 'bool', 'false', 'Marque la fin de la route', null, null],
					['js', 'Shrtcmt', 'bool', 'false', 'Affiche le contenu du champ cmt dans l’info de la route', null, null],
					['js', 'Shrtdesc', 'bool', 'false', 'Affiche le contenu du champ desc dans l’info de la route', null, null],
					['js', 'Arrowroute', 'bool', 'false', 'Affiche sur la route une flèche qui indique le sens du déplacement (symbole : Arrowsymbol)', null, null],
					['js', 'Arrowroutecol', 'str', '""', 'Couleur de la flèche ; si vide, la couleur de la route est utilisée', null, null],
					['js', 'Routemarker', 'mixed', '""', 'Distance en km entre les marqueurs placés sur la route ; vide = aucun marqueur (osm uniquement)', null, null],
				],
			],
			[
				'title' => 'Dossiers de GPX (modèle tmpl-dossier)',
				'tab'   => 'templates',
				'rows'  => [
					['js', 'Trackwpt', 'str', '"off"', 'Mode « un repère par trace » (dossier de GPX) : seul un repère par fichier est affiché ; un clic sur le repère affiche la trace et ses graphiques. Choix du repère : start (départ), finish (arrivée), highest (point culminant), first ou last (premier ou dernier waypoint du fichier), name (waypoint dont le nom contient Trackwptname)', ['"off"', '"start"', '"finish"', '"highest"', '"first"', '"last"', '"name"'], null],
					['js', 'Trackwptname', 'str', '""', 'Avec Trackwpt=name : texte cherché dans le nom des waypoints de chaque fichier (sans tenir compte des majuscules) ; à défaut, le premier waypoint du fichier, puis le départ', null, null],
				],
			],
			[
				'title' => 'Graphique combiné',
				'desc'  => 'Un seul graphique qui réunit dénivelé, pente et vitesse : le visiteur coche les courbes à afficher. Activé avec showcombined=1 ; la courbe du dénivelé est colorée dessous, celles de la pente et de la vitesse le sont sur leur tracé.',
				'tab'   => 'charts',
				'rows'  => [
					['plg', 'showcombined', 'pbool', null, 'Affiche un graphique unique qui combine dénivelé, pente et vitesse ; le visiteur coche les courbes à afficher', null, 'valeur par défaut : réglage de l’administration'],
					['plg', 'cmap_width', 'pstr', null, 'Largeur de la carte quand le graphique combiné est affiché (remplace %MAPWIDTH%) ; vide = map_width', null, 'ex. 100% ou 600px'],
					['plg', 'cmap_height', 'pstr', null, 'Hauteur de la carte quand le graphique combiné est affiché (remplace %MAPHEIGHT%) ; vide = map_height', null, 'ex. 400px'],
					['plg', 'cpmap_width', 'pstr', null, 'Largeur du graphique combiné (remplace %MAP_CP_WIDTH%)', null, 'ex. 100% ou 600px'],
					['plg', 'cpmap_height', 'pstr', null, 'Hauteur du graphique combiné (remplace %MAP_CP_HEIGHT%)', null, 'ex. 250px'],
					['plg', 'combcurves', 'pstr', null, 'Courbes affichées au départ dans le graphique combiné : h (dénivelé), s (pente), v (vitesse)', null, 'ex. h,s,v ; valeur par défaut : réglage de l’administration'],
					['plg', 'cpcolor_h', 'pstr', null, 'Graphique combiné : couleur de la courbe du dénivelé ; vide = couleur de chaque trace', null, 'code #rrggbb ; valeur par défaut : réglage de l’administration'],
					['plg', 'cpline_h', 'pstr', null, 'Graphique combiné : forme de la ligne de la courbe du dénivelé', null, 'solid / dashed / dotted / dashdot / longdash ; valeur par défaut : réglage de l’administration'],
					['plg', 'cpcolor_s', 'pstr', null, 'Graphique combiné : couleur de la courbe de la pente ; vide = couleur de chaque trace', null, 'code #rrggbb ; valeur par défaut : réglage de l’administration'],
					['plg', 'cpline_s', 'pstr', null, 'Graphique combiné : forme de la ligne de la courbe de la pente', null, 'solid / dashed / dotted / dashdot / longdash ; valeur par défaut : réglage de l’administration'],
					['plg', 'cpcolor_v', 'pstr', null, 'Graphique combiné : couleur de la courbe de la vitesse ; vide = couleur de chaque trace', null, 'code #rrggbb ; valeur par défaut : réglage de l’administration'],
					['plg', 'cpline_v', 'pstr', null, 'Graphique combiné : forme de la ligne de la courbe de la vitesse', null, 'solid / dashed / dotted / dashdot / longdash ; valeur par défaut : réglage de l’administration'],
				],
			],
			[
				'title' => 'Perlimpinpin Gallery (facultatif)',
				'tab'   => 'sigplus',
				'rows'  => [
					['plg', 'sigplus', 'pbool', null, 'Affiche les photos sous la carte avec la galerie du plugin Perlimpinpin Gallery (s’il est installé et activé) ; sinon l’affichage habituel est conservé', null, 'valeur par défaut : réglage de l’administration (non)'],
					['plg', 'sigplus_folder', 'pstr', null, 'Dossier des photos, dans le dossier images du site (par exemple randonnees/2026-12-06) ; vide = dossier portant le nom du fichier GPX', null, 'valeur par défaut : vide (automatique)'],
					['plg', 'sigplus_params', 'pstr', null, 'Variables de la balise {gallery} de Perlimpinpin Gallery, séparées par des espaces (par exemple layout=fixed preview_width=200 lightbox=boxplusx ; exemples : maxcount=1 (une seule miniature), trigger_text=Photos (lien texte, un seul mot))', null, 'valeur par défaut : vide (réglages de Perlimpinpin Gallery)'],
					['plg', 'sigplus_loop', 'pbool', null, 'Les images de la galerie Perlimpinpin Gallery défilent en boucle (la première suit la dernière) ; 0 : le défilement s’arrête à la première et à la dernière image', null, 'valeur par défaut : réglage de l’administration (oui)'],
				],
			],
			[
				'title' => 'Correction des altitudes (facultatif)',
				'desc'  => 'Quand les altitudes du fichier GPX sont fausses (altimètre qui dérive, altitude GPS imprécise), deux corrections facultatives sont possibles. Elles s’appliquent au graphique du dénivelé, au dénivelé cumulé, aux pentes et au graphique combiné, mais ne modifient jamais le fichier GPX.',
				'tab'   => 'charts',
				'rows'  => [
					['plg', 'eleloop', 'pbool', null, 'Fermeture de boucle : si l’arrivée est à moins de 150 m du départ, la différence d’altitude entre l’arrivée et le départ est retirée progressivement le long de la trace ; sans effet si la trace n’est pas une boucle', null, 'valeur par défaut : réglage de l’administration (non) ; ex. eleloop=1'],
					['plg', 'eleign', 'pbool', null, 'Altitudes du terrain : les altitudes sont remplacées par celles du modèle numérique de terrain de l’IGN (RGE ALTI, France) ; les coordonnées de la trace sont envoyées au service de l’IGN ; en cas d’échec, les altitudes du fichier sont conservées', null, 'valeur par défaut : réglage de l’administration (non) ; ex. eleign=1'],
				],
			],
			[
				'title' => 'Serveurs de cartes',
				'desc'  => 'Fonds de carte (serveurs) proposés sur la carte : carte affichée au départ, cartes du sélecteur et calque superposé. Ces variables se règlent aussi dans cet onglet. La feuille « Imprimer / PDF » reprend le fond de carte choisi (mêmes serveurs et mêmes licences) ; son QR code est calculé dans le navigateur.',
				'tab'   => 'mapcontrols',
				'rows'  => [
					['syn', 'fichier.gpx:Style', '', null, 'Type de carte, indiqué après le nom du fichier, par exemple {trackmap}trace.gpx:OSM{/trackmap}. Les noms s’écrivent sans tenir compte des majuscules. IGN_… : cartes de la France ; Open_Sea, Hiking et Cycling : calques à utiliser avec la variable Overlay', ['Satellit', 'OSM', 'Open_Topo', 'TopPlusOpen', 'IGN_Satellite', 'IGN_Plan', 'No_Map', 'Open_Sea', 'Hiking', 'Cycling'], null],
					['plg', 'mapstyle', 'pstr', null, 'Carte affichée par défaut : numéro ou nom. 0 = Satellit, 1 = OSM, 2 = Open Topo, 3 = TopPlusOpen, 4 = IGN Satellite, 5 = IGN Plan, 6 = Pas de carte', null, 'valeur par défaut : réglage de l’administration'],
					['plg', 'maps', 'pstr', null, 'Cartes proposées dans le sélecteur de cartes : numéros ou noms séparés par des virgules. Les numéros 0 à 6 sont les cartes de la variable mapstyle, 7 = Open Sea, 8 = Hiking, 9 = Cycling (calques) ; vide = toutes', null, 'ex. maps=0,1,2,7 ; valeur par défaut : réglage de l’administration'],
					['js', 'Overlay', 'str', '""', 'Calque affiché au départ au-dessus de la carte : Open_Sea, Hiking ou Cycling ; vide = aucun calque (le visiteur peut les cocher dans le sélecteur de cartes)', ['Open_Sea', 'Hiking', 'Cycling'], 'ex. Overlay=Hiking'],
					['js', 'Show_ign', 'bool', 'true', 'Propose les cartes IGN dans le sélecteur de cartes (France uniquement) ; activé par le plugin', null, null],
					['js', 'Showmaptypecontroll', 'bool', 'true', 'Affiche le sélecteur de cartes', null, null],
				],
			],
			[
				'title' => 'Tableau des traces d’un dossier',
				'desc'  => 'Affiche sous la carte la liste des traces (date, activité, distance, dénivelé, durée, difficulté en couleur et étoiles), triable par colonne et filtrable par nom, activité et difficulté ; les totaux suivent le filtre. Les durées estimées des traces sans heures (<code>Esttime=1</code>) sont précédées de « ≈ ». Exemple : <code>{trackmap}2026/;tmpl=tmpl-dossier.html;tracktable=1;activity=mtb{/trackmap}</code>',
				'tab'   => 'track',
				'rows'  => [
					['plg', 'tracktable', 'pbool', null, 'Affiche le tableau des traces sous la carte (1 = oui). Avec le modèle tmpl-dossier.html, il remplace la liste simple', null, 'valeur par défaut : réglage de l’administration'],
					['plg', 'exclude', 'pstr', null, 'Fichiers à ne pas afficher dans un dossier (ou une liste) : motifs séparés par « | », avec jokers * et ?, majuscules ou minuscules, extension .gpx facultative. Exemples : <code>exclude=test|brouillon*</code> ou <code>exclude=2026/essai.gpx</code>', null, 'valeur par défaut : aucun fichier exclu'],
					['plg', 'tablecols', 'pstr', null, 'Colonnes, dans l’ordre voulu : name (nom), date, act (activité), dist (distance), gain (dénivelé), dur (durée), diff (difficulté), gpx (téléchargement)', null, 'valeur par défaut : name,date,act,dist,gain,dur,diff,gpx'],
					['plg', 'tablesort', 'pstr', null, 'Tri au chargement : none (ordre des fichiers), name, date, dist, gain, dur ou diff ; un clic sur un titre de colonne change le tri', null, 'valeur par défaut : none'],
					['plg', 'tabledesc', 'pbool', null, 'Tri décroissant au chargement (1 = oui) : par exemple les sorties les plus récentes ou les plus difficiles en premier', null, 'valeur par défaut : 0'],
					['plg', 'tablefilter', 'pbool', null, 'Affiche la barre de recherche et les listes de filtres (activité, difficulté) au-dessus du tableau (0 = tableau seul)', null, 'valeur par défaut : 1'],
				],
			],
			[
				'title' => 'Indice de difficulté',
				'desc'  => 'Calcule un indice de difficulté à partir de la distance, du dénivelé positif et du type d’activité, et l’affiche dans un cadre coloré à côté des données du parcours (six niveaux : jaune très facile, vert facile, bleu moyen, rouge difficile, violet très difficile, noir extrême). Activé avec showdifficulty=1. La même activité sert à la durée estimée (Esttime=1).',
				'tab'   => 'difficulty',
				'rows'  => [
					['plg', 'showdifficulty', 'pbool', null, 'Affiche au-dessus de la carte le cadre « Difficulté » (indice et niveau), à droite des données du parcours ; seul, il occupe toute la largeur', null, 'valeur par défaut : réglage de l’administration'],
					['plg', 'activity', 'pstr', null, 'Activité : road (vélo de route), gravel (gravel), mtb (VTT), hike (marche) ou run (course). Avec auto, le plugin lit le type écrit dans le fichier GPX. Sert aussi à la durée estimée (Esttime=1)', null, 'valeurs : auto, road, gravel, mtb, hike, run'],
					['plg', 'activity_default', 'pstr', null, 'Activité utilisée avec activity=auto quand le type écrit dans le fichier GPX est inconnu (none : aucune, le cadre n’est pas affiché et aucune durée n’est estimée)', null, 'valeurs : none, road, gravel, mtb, hike, run'],
					['plg', 'diff_road', 'pstr', null, 'Vélo de route : deux coefficients séparés par une virgule, un par kilomètre puis un par mètre de dénivelé positif', null, 'valeur par défaut : 0.425,0.034'],
					['plg', 'diff_hike', 'pstr', null, 'Marche : deux coefficients séparés par une virgule, un par kilomètre puis un par mètre de dénivelé positif', null, 'valeur par défaut : 1.794,0.073'],
					['plg', 'diff_curve', 'pstr', null, 'Courbe de conversion de l’effort en indice : deux nombres a,b (indice = a × effort puissance b)', null, 'valeur par défaut : 0.0519,1.858'],
					['plg', 'diff_gravel', 'pstr', null, 'Multiplicateur de l’effort pour le gravel (chemins roulants), par rapport au vélo de route', null, 'valeur par défaut : 1.15'],
					['plg', 'diff_mtb', 'pstr', null, 'Multiplicateur de l’effort pour le VTT (chemins et sentiers), par rapport au vélo de route', null, 'valeur par défaut : 1.25'],
					['plg', 'diff_run', 'pstr', null, 'Multiplicateur de l’effort pour la course à pied, par rapport à la marche', null, 'valeur par défaut : 1'],
					['plg', 'diff_levels', 'pstr', null, 'Seuils entre les six niveaux (cinq nombres croissants séparés par des virgules) : très facile, facile, moyen, difficile, très difficile, extrême', null, 'valeur par défaut : 35,80,180,250,600'],
				],
			],
			[
				'title' => 'Liserés : carte, graphiques, données du parcours, difficulté et légendes',
				'desc'  => 'Entoure la carte, les graphiques, les données du parcours, le cadre Difficulté et les légendes d’un liseré aux coins arrondis, à la couleur de la trace ou à une couleur choisie. Ces variables s’écrivent dans la balise ; leur valeur par défaut se règle dans l’administration (onglet Apparence). La feuille « Imprimer / PDF » reprend les liserés de la carte et des graphiques ; la barre de lecture de l’animation n’en a pas.',
				'tab'   => 'templates',
				'part'  => 'frames',
				'red'   => true,
				'rows'  => [
					['plg', 'mapframe', 'pbool', null, 'Entoure la carte d’un liseré (1 = oui, 0 = non)', null, 'valeur par défaut : réglage de l’administration'],
					['plg', 'mapframe_color', 'pstr', null, 'Couleur du liseré de la carte ; vide = couleur de la trace', null, 'ex. #3e90c7 ; vide : couleur de la trace'],
					['plg', 'mapframe_width', 'pstr', null, 'Épaisseur du liseré de la carte, en pixels (0 à 60)', null, 'valeur par défaut : 3'],
					['plg', 'mapframe_radius', 'pstr', null, 'Rayon des coins arrondis de la carte, en pixels (0 à 60 ; 0 = angles droits)', null, 'valeur par défaut : 12'],
					['plg', 'chartframe', 'pbool', null, 'Entoure chaque graphique affiché d’un liseré (1 = oui, 0 = non)', null, 'valeur par défaut : réglage de l’administration'],
					['plg', 'chartframe_color', 'pstr', null, 'Couleur du liseré des graphiques ; vide = couleur de la trace', null, 'ex. #3e90c7 ; vide : couleur de la trace'],
					['plg', 'chartframe_width', 'pstr', null, 'Épaisseur du liseré des graphiques, en pixels (0 à 60)', null, 'valeur par défaut : 2'],
					['plg', 'chartframe_radius', 'pstr', null, 'Rayon des coins arrondis des graphiques, en pixels (0 à 60 ; 0 = angles droits)', null, 'valeur par défaut : 12'],
					['plg', 'infoframe', 'pbool', null, 'Entoure les données du parcours d’un liseré, avec fond et ombre (1 = oui) ; 0 = données sans cadre', null, 'valeur par défaut : réglage de l’administration (oui)'],
					['plg', 'infoframe_color', 'pstr', null, 'Couleur du liseré des données du parcours ; vide = couleur de la trace', null, 'ex. #3e90c7 ; vide : couleur de la trace'],
					['plg', 'infoframe_width', 'pstr', null, 'Épaisseur du liseré des données du parcours, en pixels (0 à 60)', null, 'valeur par défaut : 2'],
					['plg', 'infoframe_radius', 'pstr', null, 'Rayon des coins arrondis des données du parcours, en pixels (0 à 60 ; 0 = angles droits)', null, 'valeur par défaut : 14'],
					['plg', 'diffframe', 'pbool', null, 'Entoure le cadre Difficulté d’un liseré (1 = oui) ; 0 = difficulté sans cadre', null, 'valeur par défaut : réglage de l’administration (oui)'],
					['plg', 'diffframe_color', 'pstr', null, 'Couleur du liseré du cadre Difficulté ; vide = couleur du niveau', null, 'ex. #2e9e4f ; vide : couleur du niveau'],
					['plg', 'diffframe_width', 'pstr', null, 'Épaisseur du liseré du cadre Difficulté, en pixels (0 à 60)', null, 'valeur par défaut : 2'],
					['plg', 'diffframe_radius', 'pstr', null, 'Rayon des coins arrondis du cadre Difficulté, en pixels (0 à 60 ; 0 = angles droits)', null, 'valeur par défaut : 14'],
					['plg', 'legendframe', 'pbool', null, 'Entoure la légende au-dessus de la carte d’un liseré (1 = oui, 0 = non)', null, 'valeur par défaut : réglage de l’administration'],
					['plg', 'legendframe_color', 'pstr', null, 'Couleur du liseré de la légende au-dessus de la carte ; vide = couleur de la trace', null, 'ex. #3e90c7 ; vide : couleur de la trace'],
					['plg', 'legendframe_width', 'pstr', null, 'Épaisseur du liseré de la légende au-dessus de la carte, en pixels (0 à 60)', null, 'valeur par défaut : 2'],
					['plg', 'legendframe_radius', 'pstr', null, 'Rayon des coins arrondis de la légende au-dessus de la carte, en pixels (0 à 60 ; 0 = angles droits)', null, 'valeur par défaut : 8'],
					['plg', 'legendbelowframe', 'pbool', null, 'Entoure la légende au-dessous de la carte d’un liseré (1 = oui, 0 = non)', null, 'valeur par défaut : réglage de l’administration'],
					['plg', 'legendbelowframe_color', 'pstr', null, 'Couleur du liseré de la légende au-dessous de la carte ; vide = couleur de la trace', null, 'ex. #3e90c7 ; vide : couleur de la trace'],
					['plg', 'legendbelowframe_width', 'pstr', null, 'Épaisseur du liseré de la légende au-dessous de la carte, en pixels (0 à 60)', null, 'valeur par défaut : 2'],
					['plg', 'legendbelowframe_radius', 'pstr', null, 'Rayon des coins arrondis de la légende au-dessous de la carte, en pixels (0 à 60 ; 0 = angles droits)', null, 'valeur par défaut : 8'],
					['plg', 'replayframe', 'pbool', null, 'Entoure la barre de lecture de l’animation (Replay=1) d’un liseré (1 = oui, 0 = non)', null, 'valeur par défaut : réglage de l’administration'],
					['plg', 'replayframe_color', 'pstr', null, 'Couleur du liseré de la barre de lecture ; vide = couleur de la trace', null, 'ex. #3e90c7 ; vide : couleur de la trace'],
					['plg', 'replayframe_width', 'pstr', null, 'Épaisseur du liseré de la barre de lecture, en pixels (0 à 60)', null, 'valeur par défaut : 2'],
					['plg', 'replayframe_radius', 'pstr', null, 'Rayon des coins arrondis de la barre de lecture, en pixels (0 à 60 ; 0 = angles droits)', null, 'valeur par défaut : 8'],
				],
			],
			[
				'title' => 'QR code et impression',
				'desc'  => 'Un bouton « Imprimer / PDF » sur la carte ouvre, dans un nouvel onglet, une feuille A4 avec le titre, la carte, les données du parcours, les graphiques et un QR code qui rouvre la page sur un téléphone.',
				'tab'   => 'map',
				'red'   => true,
				'rows'  => [
					['js', 'Printbutton', 'bool', 'false', 'Affiche sur la carte un bouton « Imprimer / PDF » : il ouvre, dans un nouvel onglet, une feuille A4 (titre, carte, données du parcours, graphiques, QR code) à imprimer ou à enregistrer en PDF', null, 'ex. Printbutton=1'],
					['js', 'Printqr', 'bool', 'true', 'Ajoute à la feuille imprimée un QR code qui ouvre la page sur un téléphone (Printqr=0 pour le retirer)', null, 'ex. Printqr=0'],
					['js', 'Printurl', 'str', '""', 'Adresse codée dans le QR code ; vide = adresse de la page affichée (sans le #…). Au plus 410 caractères environ', null, 'ex. Printurl=https://www.exemple.fr/sortie'],
					['js', 'Printtitle', 'str', '""', 'Titre de la feuille imprimée ; vide = nom de la première trace du GPX, sinon titre de la page', null, 'ex. Printtitle=Tour du lac'],
				],
			],
			[
				'title' => 'Animation du parcours',
				'desc'  => 'Une barre de lecture sous la carte rejoue la sortie : un point parcourt la trace avec l’altitude, la vitesse et le temps écoulé en direct. Sans heures dans le fichier, <code>Esttime=1</code> fait suivre à la lecture un temps estimé (affiché avec « ≈ »).',
				'tab'   => 'map',
				'red'   => true,
				'rows'  => [
					['js', 'Replay', 'bool', 'false', 'Animation du parcours : ajoute sous la carte une barre de lecture (lecture / pause, curseur, vitesse) qui rejoue la sortie avec l\'altitude et la vitesse en direct', null, 'ex. Replay=1'],
					['js', 'Replayauto', 'bool', 'false', 'Départ automatique de la lecture dès que la carte est visible à l\'écran (sans appui sur le bouton)', null, 'ex. Replayauto=1'],
					['js', 'Replayspeed', 'num', '1', 'Vitesse de lecture au départ : 0.5, 1, 2, 4 ou 8 (×0,5 à ×8) ; le visiteur peut la changer avec la liste de la barre. Une autre valeur est ramenée à la plus proche', null, 'ex. Replayspeed=4'],
					['js', 'Replayduration', 'num', '60', 'Durée de la lecture complète, en secondes, à la vitesse ×1 (de 5 à 600)', null, 'ex. Replayduration=30'],
				],
			],
			[
				'title' => 'Durée estimée',
				'desc'  => 'Pour les traces sans horodatage (GPX dessiné à la main, KML), le plugin estime la durée d\'après la distance, le dénivelé et l\'activité, et l\'affiche avec « ≈ » dans les données du parcours, l\'animation et le tableau des traces. La durée s\’affiche dans le bloc de données (<code>Showtrackinfo=1</code>).',
				'tab'   => 'map',
				'red'   => true,
				'rows'  => [
					['js', 'Esttime', 'bool', 'false', 'Durée estimée des traces sans horodatage (GPX dessiné à la main, KML), d\'après la distance, le dénivelé et l\'activité (Activity=hike, run, road, gravel ou mtb) ; affichée avec « ≈ ». Sans activité connue, aucune estimation', null, 'ex. Esttime=1;Activity=hike;Showtrackinfo=1'],
					['js', 'Estspeed', 'num', '0', 'Vitesse à plat utilisée pour l\'estimation, en km/h ; 0 = vitesse de l\'activité (marche 4, course 10, vélo de route 22, gravel 18, VTT 14)', null, 'ex. Estspeed=20'],
					['js', 'Estclimb', 'num', '0', 'Vitesse de montée utilisée pour l\'estimation, en mètres de dénivelé positif par heure ; 0 = valeur de l\'activité (marche 300, course 1800, vélo de route 1300, gravel 800, VTT 450)', null, 'ex. Estclimb=600'],
				],
			],
			[
				'title' => 'Sélection d’un tronçon',
				'desc'  => 'On tire sur un graphique pour obtenir la distance, le dénivelé et la pente moyenne du tronçon, surligné sur la carte. Fonctionne aussi sans heures dans le fichier (sans la courbe de vitesse).',
				'tab'   => 'charts',
				'red'   => true,
				'rows'  => [
					['js', 'Chartselect', 'bool', 'false', 'Sélection d\'un tronçon : on tire sur un graphique pour obtenir la distance, le dénivelé et la pente moyenne du tronçon, surligné sur la carte (un clic efface). Chartselect=1 pour l\'activer (désactivée par défaut)', null, 'ex. Chartselect=1'],
				],
			],
		];
	}

	/**
	 * Variable de la balise qui correspond à chaque réglage de l'administration (nom du champ => nom de la variable).
	 * Utilisé pour afficher le nom de la variable sous chaque réglage.
	 */
	public static function paramHints(): array
	{
		// Réglages dont le nom diffère de celui de la variable
		$hints = [
			'phpFullscreenbutton' => 'Fullscreenbutton', 'usenavigator' => 'Currentlocationbutton', 'showstart' => 'Shtrstart',
			'showfinish' => 'Shtrziel', 'scrollwheelzoom' => 'Scrollwheelzoom', 'phpLegende' => 'Legende', 'trackwidth' => 'Twidth', 'gpxpath' => 'Gpxpfad',
			'gpximagepath' => 'Bildpfad', 'tmpl' => 'Template',
		];

		// Les autres réglages portent le nom de leur variable (insensible à la casse)
		$known = [];
		foreach (self::sections(null) as $section) {
			foreach ($section['rows'] as $row) {
				if (\in_array($row[0], ['js', 'plg'], true)) {
					$known[strtolower($row[1])] = $row[1];
				}
			}
		}
		foreach (['printbutton', 'printqr', 'printurl', 'printtitle', 'replay', 'replayduration', 'replayauto', 'replayspeed', 'esttime', 'estspeed', 'estclimb', 'chartselect', 'wpcluster', 'downloadgpx', 'downloadtext', 'downloadcolor', 'difcolors', 'profilecolor', 'satprofile', 'showelevation', 'showslope', 'showspeed',
			'showcombined', 'combcurves', 'eleloop', 'eleign', 'smoothele', 'smoothslope', 'smoothspeed', 'showimages', 'geoimg', 'recenter', 'mapstyle', 'maps', 'map_width', 'map_height', 'cmap_width', 'cmap_height', 'showtrackinfo', 'showclickalt',
			'imgwidth', 'imgheight', 'photo_radius', 'sigplus', 'sigplus_folder', 'sigplus_params', 'sigplus_loop'] as $name) {
			$hints[$name] ??= $known[$name] ?? $name;
		}

		foreach (['hpmap', 'spmap', 'vpmap', 'cpmap'] as $chart) {
			$hints[$chart . '_width']  = $chart . '_width';
			$hints[$chart . '_height'] = $chart . '_height';
		}
		foreach (['h', 's', 'v'] as $c) {
			$hints['cpcolor_' . $c] = 'cpcolor_' . $c;
			$hints['cpline_' . $c]  = 'cpline_' . $c;
		}
		foreach (['name', 'cmt', 'desc', 'dist', 'gain', 'alt', 'slope', 'slopeavg', 'date', 'time', 'moving', 'speed', 'speedmov', 'pace', 'pacemov', 'hr', 'cad', 'temp'] as $b) {
			$hints['bar_' . $b] = 'bar_' . $b;
		}

		// Informations de la trace (Shtr*), des waypoints (Shwp*), survol et clic, légende
		foreach ([
			'shtrname', 'shtrcmt', 'shtrdesc', 'shtrx', 'shtrcad', 'shtrhr', 'shtratemp', 'shtrt', 'shtrtwob', 'shtrtges', 'shtrtgeswob', 'shtrrr', 'shtrsavg', 'shtrs', 'shtrv',
			'shtrpace', 'shtrvmitt', 'shtrvmittwob', 'shtrvmittpace', 'shtrvmittpacewob', 'shtrlatlon', 'trackover', 'trackclick', 'legende_bas', 'legende_info',
			'shwpname', 'shwptooltip', 'shwplabel', 'shwpcmt', 'shwpdesc', 'shwptime', 'shwplatlon', 'defaulticon',
		] as $name) {
			$hints[$name] = $known[$name] ?? $name;
		}

		// Difficulté, liserés de la carte et des graphiques : le réglage porte le nom de la variable
		foreach (self::redHints() as $name) {
			$hints[$name] = $name;
		}

		// Variables du moteur JavaScript affichées en rouge : même écriture que dans les tableaux (Printbutton, Replay…)
		foreach (['printbutton', 'printqr', 'printurl', 'printtitle', 'replay', 'replayduration', 'replayauto', 'replayspeed', 'esttime', 'estspeed', 'estclimb', 'chartselect', 'wpcluster'] as $name) {
			$hints[$name] = $known[$name] ?? $name;
		}

		return $hints;
	}

	/**
	 * Réglages dont le nom de variable est affiché en rouge sous le réglage (onglets Difficulté et Apparence).
	 */
	public static function redHints(): array
	{
		return [
			'printbutton', 'printqr', 'printurl', 'printtitle', 'replay', 'replayduration', 'replayauto', 'replayspeed', 'esttime', 'estspeed', 'estclimb', 'chartselect', 'wpcluster',
			'exclude', 'photomatch', 'photooffset', 'photomaxgap', 'tracktable', 'tablecols', 'tablesort', 'tabledesc', 'tablefilter', 'showdifficulty', 'activity', 'activity_default', 'diff_road', 'diff_hike', 'diff_curve', 'diff_gravel', 'diff_mtb', 'diff_run', 'diff_levels',
			'mapframe', 'mapframe_color', 'mapframe_width', 'mapframe_radius', 'chartframe', 'chartframe_color', 'chartframe_width', 'chartframe_radius',
			'infoframe', 'infoframe_color', 'infoframe_width', 'infoframe_radius', 'diffframe', 'diffframe_color', 'diffframe_width', 'diffframe_radius',
			'legendframe', 'legendframe_color', 'legendframe_width', 'legendframe_radius',
			'legendbelowframe', 'legendbelowframe_color', 'legendbelowframe_width', 'legendbelowframe_radius',
			'replayframe', 'replayframe_color', 'replayframe_width', 'replayframe_radius',
		];
	}
}
