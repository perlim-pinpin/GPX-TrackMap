# Journal des modifications

## 2.40.1 (2026-12)
### Modifications
- À l'installation et à la mise à jour, une fenêtre d'avertissement (popup) s'affiche dans la page de résultat de Joomla : fin de maintenance, remplacement par Perlimpinpin TrackMap (plugin distinct à installer à la main), liens de téléchargement et de notes de version, bouton « J'ai compris ». Français si l'administration est en français, anglais sinon. Le message d'avertissement en haut de page est conservé.

## 2.40.0 (2026-12)
### Modifications
- Dernière version : fin de maintenance. GPX-TrackMap est remplacé par Perlimpinpin TrackMap, un plugin distinct (élément perlimpinpintm) à installer à la main : il reprend les réglages et les modèles personnalisés, et désactive GPX-TrackMap. Cette version ajoute un avertissement de fin de maintenance à l'installation, à la mise à jour et à chaque ouverture des réglages du plugin (message en haut de page et bloc dans l'onglet Statut), avec les liens de téléchargement et les notes de version, dans les 11 langues. Le nom affiché redevient « GPX-TrackMap (fin de maintenance) » dans la liste des extensions. Aucune autre modification.

## 2.39.2 (2026-12)
### Corrections
- Réglages du plugin, onglet « Trace GPX » : le titre de la section de la balise s'appelait « Nom de la balise », comme le champ juste en dessous, qui apparaissait donc deux fois. Le titre devient « Balise utilisée dans les articles » (11 langues).

## 2.39.1 (2026-12)
### Modifications
- Les aides, les exemples, l'onglet Variables et la description du plugin dans la liste des extensions de Joomla écrivent maintenant la balise {trackmap}…{/trackmap} à la place de {gpxtrackmap}…{/gpxtrackmap}, dans les 11 langues. L'ancienne balise fonctionne toujours (réglage « Accepter aussi {gpxtrackmap} »).

## 2.39.0 (2026-12)
### Modifications
- La balise par défaut est maintenant {trackmap}…{/trackmap} (réglage « Nom de la balise », valeur par défaut trackmap). L'ancienne balise {gpxtrackmap}…{/gpxtrackmap} reste acceptée tant que le réglage « Accepter aussi {gpxtrackmap} » est sur Oui, ce qui est le cas par défaut : aucun article existant ne change. Si le nom de balise a déjà été enregistré dans les réglages (par exemple gpxtrackmap, avec la 2.38), il est conservé. Les textes d'aide et les exemples du plugin écrivent encore {gpxtrackmap}, qui fonctionne toujours.

## 2.38.1 (2026-12)
### Modifications
- Réglage « Nom de la balise » : un encadré sous le champ explique les règles du nom (caractères permis, longueur, noms réservés, nom complet, même nom à l'ouverture et à la fermeture) avec des exemples de noms valides et de noms refusés, dans les 11 langues.

## 2.38.0 (2026-12)
### Ajouts
- Nom de la balise au choix : dans les réglages du plugin, onglet « Trace GPX », le champ « Nom de la balise » permet d'écrire par exemple {carte}fichier.gpx{/carte} à la place de {gpxtrackmap}fichier.gpx{/gpxtrackmap} (lettres minuscules, chiffres, tiret et tiret bas, 3 à 30 caractères, commençant par une lettre ; un nom invalide ou déjà pris par Joomla ou un autre plugin, comme gallery, up, loadmodule ou readmore, est remplacé par gpxtrackmap). Le réglage « Accepter aussi {gpxtrackmap} », activé par défaut, garde les articles existants intacts ; désactivé, seule la balise choisie est reconnue. Par défaut rien ne change : la balise reste {gpxtrackmap}. Les variables écrites dans la balise sont les mêmes. Dans les blogs de catégorie et les flux, la balise choisie est retirée du texte comme l'était {gpxtrackmap}.

## 2.37.0 (2026-12)
### Modifications
- Le plugin s'appelle maintenant Perlimpinpin TrackMap (anciennement GPX-TrackMap). Le nom affiché change : liste des extensions de Joomla, réglages du plugin, messages, onglet Statut, aides et exemples, dans les 11 langues, ainsi que les en-têtes de fichiers et les licences. Rien d'autre ne change : l'élément du plugin (gpxtm), la balise {gpxtrackmap} et toutes ses variables, les réglages déjà enregistrés et le serveur de mises à jour restent identiques, et la mise à jour se fait comme d'habitude. Les noms de dossiers cités en exemple (GPX-TrackMap/…) sont ceux du site de l'auteur et ne sont pas modifiés.

## 2.36.0 (2026-12)
### Modifications
- Les libellés, aides et textes du plugin (onglet « Perlimpinpin Gallery », onglet Statut, variables, messages) disent Perlimpinpin Gallery au lieu de SIG-Plus, dans les 11 langues. Les variables de la balise ne changent pas : sigplus, sigplus_folder, sigplus_params et sigplus_loop s'écrivent comme avant, et la balise {gallery} de la galerie aussi.
- Le bouton de téléchargement de l'onglet « Perlimpinpin Gallery » ouvre la nouvelle page de téléchargement de la galerie.

### Corrections
- Galerie des photos : Perlimpinpin TrackMap reconnaît maintenant le plugin de galerie sous son nouveau nom, Perlimpinpin Gallery (élément perlimpinpingallery, version 2.0.0 de la galerie, anciennement SIG-Plus), et à défaut sous l'ancien (sigplus). Avant, seul l'ancien était reconnu : une fois Perlimpinpin Gallery installé et SIG-Plus désactivé, les cartes avec sigplus=1 revenaient à l'affichage habituel des photos et l'onglet Statut annonçait que la galerie n'était pas installée.

## 2.35.1 (2026-12)
### Modifications
- Mentions de licence : en tête de `js/gpxtm-qr.js` (générateur de QR code), mention de la bibliothèque publique « QR Code generator » de Project Nayuki (licence MIT) dont la structure est suivie, avec le texte de la licence ; `LICENSE.txt` la cite. Aucun changement de fonctionnement.

## 2.35.0 (2026-12)
### Ajouts
- Photos sans GPS (photomatch=1 avec geoimg=1) : les photos du dossier de la trace peuvent maintenant porter n'importe quel nom (jpg, jpeg, png, webp), et plus seulement le nom du fichier GPX suivi d'un numéro ; celles qui portent le nom du GPX restent en premier, 200 photos au plus. Sans photomatch, la règle de nommage ne change pas. Texte d'aide et réglage mis à jour dans les 11 langues (traductions autres que français et anglais par Claude, à faire relire).

## 2.34.3 (2026-12)
### Ajouts
- Galerie des photos : les infobulles et les libellés des flèches et de la croix (Fermer, Photo précédente, Photo suivante) sont traduits dans les 11 langues du plugin. Les traductions autres que le français et l'anglais sont de Claude (IA), à faire relire.

## 2.34.2 (2026-12)
### Ajouts
- Photos sous la carte (showimages) et photos des fenêtres de la carte : le clic ouvre maintenant une galerie. Les photos du même groupe se parcourent avec les flèches à l'écran, les touches gauche et droite du clavier, un clic sur la photo (suivante) ou un glissement du doigt ; un compteur (3 / 12) est affiché ; la croix, le fond ou la touche Échap ferment la fenêtre.

## 2.34.1 (2026-12)
### Ajouts
- Photos sous la carte (showimages) : le pointeur devient une main au survol, puisqu'un clic agrandit la photo (règle ajoutée à la feuille de style du plugin).

## 2.34.0 (2026-12)
### Ajouts
- Nouvelle variable photo_radius (réglage « Coins arrondis des photos (px) » de l'onglet Photos) : arrondit les coins des photos affichées sous la carte, de 0 à 60 pixels (0 = angles droits, comportement inchangé par défaut). Fonctionne aussi pour les photos de la galerie SIG-Plus affichées sous la carte. Textes et onglet Variables mis à jour dans les 11 langues ; les nouveaux textes des langues autres que le français et l'anglais sont de Claude (IA), à faire relire.

## 2.33.0 (2026-12)
### Ajouts
- Nouvelle langue : portugais du Portugal (pt-PT). L'interface d'administration, l'aide et les textes de la carte et des graphiques sont traduits (1 113 textes) ; la langue s'ajoute à la liste « Langue des textes de la carte et des graphiques ». Traduction faite par Claude (IA), à faire relire par un locuteur natif.

## 2.32.0 (2026-12)
### Ajouts
- Nouvelle langue : ukrainien (uk-UA). L'interface d'administration, l'aide et les textes de la carte et des graphiques sont traduits (1 113 textes) ; la langue s'ajoute à la liste « Langue des textes de la carte et des graphiques ». Traduction faite par Claude (IA), à faire relire par un locuteur natif.

## 2.31.0 (2026-12)
### Ajouts
- Nouvelles langues : italien (it-IT), polonais (pl-PL), russe (ru-RU) et arabe (ar-AA). L'interface d'administration, l'aide et les textes de la carte et des graphiques sont traduits (1 113 textes par langue) ; ces langues s'ajoutent à la liste « Langue des textes de la carte et des graphiques ». Traductions faites par Claude (IA), à faire relire par des locuteurs natifs ; l'arabe est écrit de droite à gauche et n'a pas été vérifié sur un site réel.

## 2.30.4 (2026-12)
### Sécurité
- Sécurité : les remarques de diagnostic (dossier de photos introuvable, erreur de SIG-Plus, fichier GPX absent, altitudes IGN) ne sont plus écrites dans le code source de la page pour les visiteurs : le commentaire HTML et l'encadré orange sont réservés aux administrateurs connectés. Aucun changement d'affichage pour les visiteurs.

## 2.30.3 (2026-12)
### Sécurité
- Sécurité (revue du code) : (1) un article contenant un texte pathologique (des milliers de balises {gpxtrackmap non fermées) pouvait faire échouer toute la page, la bibliothèque PCRE atteignant sa limite : les balises sont maintenant laissées telles quelles et la page reste affichée ; (2) l'onglet Statut lit les fichiers XML du plugin sans accès réseau (LIBXML_NONET). Aucun changement d'affichage.

## 2.30.2 (2026-12)
### Ajouts
- Bouton « Télécharger la trace » : avec plusieurs traces dans la balise, il y a maintenant un bouton par fichier (le nom du fichier suit le texte du bouton) ; avant, un seul bouton proposait toujours le premier fichier. Explications mises à jour (5 langues).

## 2.30.1 (2026-12)
### Ajouts
- Onglet SIG-Plus mis à jour : exemple de carte de photos (photomap=1) avec diaporama SIG-Plus sous la carte, et explication du dossier utilisé dans ce cas (5 langues).

## 2.30.0 (2026-12)
### Ajouts
- Carte de photos (photomap=1) et SIG-Plus : avec sigplus=1, la galerie SIG-Plus (diaporama ou aperçus, réglages sigplus_params) affiche sous la carte les photos du dossier de la balise, à la place de la grille de Perlimpinpin TrackMap ; le dossier se cherche dans le dossier des photos puis dans celui des fichiers GPX. Exemple et explication ajoutés dans l'onglet Photos (5 langues).

## 2.29.6 (2026-12)
### Ajouts
- Photos sur la carte : la fenêtre d'un groupe de photos prend la largeur de sa grille de vignettes même quand le thème du site impose une largeur aux fenêtres de la carte (la 4e vignette ne dépasse plus de la fenêtre, la croix de fermeture ne la recouvre plus). Règle ajoutée dans gpxtm-map.css.

## 2.29.5 (2026-12)
### Ajouts
- Photos sur la carte : la fenêtre d'un groupe de photos a la largeur exacte de sa grille de vignettes (la croix de fermeture ne recouvre plus la dernière vignette) ; la photo seule garde sa largeur après chargement. Carte de photos (photomap=1) : sans imgheight, les photos sous la carte ont toutes le même format 4/3 (recadrées), pour des lignes régulières.

## 2.29.4 (2026-12)
### Ajouts
- Photos : sous la carte, une largeur en pourcentage (imgwidth=25%) tient maintenant le nombre de photos annoncé par ligne (4 à 25 % ; les marges ne font plus passer la dernière à la ligne suivante). Dans la carte, les vignettes des photos regroupées gardent leur taille (80 × 60 px, en grille de 4 colonnes au plus) même si le thème du site agrandit les images.

## 2.29.3 (2026-12)
### Ajouts
- Carte de photos (photomap=1) : le dossier de photos se cherche dans le dossier des photos puis dans celui des fichiers GPX, comme les photos d'un fichier GPX (corrige « aucune photo trouvée » quand les photos sont à côté du GPX). Le message d'administration cite les deux chemins essayés.

## 2.29.2 (2026-12)
### Ajouts
- Carte de photos (photomap=1) : quand le dossier ne contient aucune photo avec des coordonnées GPS, la carte affiche « Aucune photo avec des coordonnées GPS n'a été trouvée dans ce dossier » au lieu du message sur les fichiers GPX (5 langues).

## 2.29.1 (2026-12)
### Ajouts
- Carte de photos (photomap=1) : quand aucune photo n'est placée, les administrateurs voient pourquoi (dossier introuvable avec le chemin cherché, dossier sans photo, ou photos sans coordonnées GPS), avec les outils de diagnostic activés dans l'onglet Statut (5 langues).

## 2.29.0 (2026-12)
### Ajouts
- Carte de photos sans fichier GPX : avec photomap=1, le contenu de la balise est un dossier de photos (dans le dossier des photos) ; les photos qui ont des coordonnées GPS (EXIF) sont placées sur la carte, regroupées quand elles sont proches, et la carte se cadre sur elles. 200 photos au plus par dossier, plusieurs dossiers possibles. Onglet Photos : nouvelle section avec titre, description, exemples et variable (5 langues). Nouveau modèle tmpl-photos.html.

## 2.28.1 (2026-12)
### Ajouts
- Onglet Apparence : le liseré de la barre de lecture de l'animation a sa propre section, séparée par un trait, avec un titre, un cadre grisé de description et des exemples (5 langues).

## 2.28.0 (2026-12)
### Ajouts
- Barre de lecture de l'animation : elle peut maintenant suivre le liseré de la carte. Nouveau réglage dans l'onglet Apparence, sous « Liserés : carte, graphiques, données du parcours, difficulté et légendes » : Liseré autour de la barre de lecture (replayframe, replayframe_color, replayframe_width, replayframe_radius). Par défaut Non : la barre garde son cadre gris fin. Description, exemple et variables ajoutés dans les 5 langues.

## 2.27.8 (2026-12)
### Ajouts
- Onglet Trace GPX, cadre grisé « Tableau des traces d'un dossier » : ajout de l'explication « Quand l'utiliser » (inutile avec une seule trace ; réglage conseillé sur Non ; Tracktable=1 dans l'appel des articles à plusieurs traces, Tracktable=0 pour le retirer), dans les 5 langues.

## 2.27.8 (2026-12)
### Ajouts
- Onglet Trace GPX, cadre grisé « Tableau des traces d'un dossier » : ajout de l'explication « Quand l'utiliser » (inutile avec une seule trace ; réglage conseillé sur Non ; Tracktable=1 dans l'appel des articles à plusieurs traces, Tracktable=0 pour le retirer), dans les 5 langues.

## 2.27.7 (2026-12)
### Ajouts
- Onglet Trace GPX : l'aide du réglage « Afficher le tableau des traces sur tout le site » précise que le tableau est inutile avec une seule trace et qu'il vaut mieux le laisser sur Non et mettre Tracktable=1 dans l'appel des articles à plusieurs traces (5 langues).

## 2.27.6 (2026-12)
### Ajouts
- Onglet Trace GPX : l'aide du réglage « Afficher le tableau des traces sur tout le site » est réécrite clairement (Non = seulement avec Tracktable=1 ; Oui = sous toutes les cartes, même à une seule trace ; Tracktable=0 pour en retirer un), dans les 5 langues.

## 2.27.5 (2026-12)
### Ajouts
- Onglet Waypoints : la liste des icônes était tombée sous le tableau des variables depuis la 2.26.0, et le titre « Liste des icônes » semblait vide ; la liste est remise sous son titre.

## 2.27.4 (2026-12)
### Ajouts
- Onglet Trace GPX : les explications du téléchargement du GPX et de l'avertissement sont dans un cadre grisé sous « Téléchargement du GPX au-dessus de la carte », avec trois exemples de balise, dans les 5 langues.

## 2.27.3 (2026-12)
### Ajouts
- Onglet Trace GPX : le réglage « Avertissement concernant d'éventuelles modifications » n'apparaît que si le téléchargement du GPX est actif ; explications ajoutées pour le bouton et l'avertissement ; phrase corrigée (espace avant le point, double point) ; textes mis à jour dans les 5 langues.

## 2.27.2 (2026-12)
### Ajouts
- Onglet Statut : la répartition des fichiers d'altitudes par sous-dossier donne tous les sous-dossiers (du plus fourni au moins fourni), et non plus les 10 premiers, dans les 5 langues.

## 2.27.1 (2026-12)
### Ajouts
- Licences des cartes : la liste complète est donnée sans « … » (Leaflet, OpenStreetMap, Esri, Maxar, Earthstar Geographics, IGN, OpenTopoMap, BKG TopPlusOpen, OpenSeaMap, Waymarked Trails) dans l'administration et dans la fenêtre d'autorisation du visiteur, dans les 5 langues.

## 2.27.0 (2026-12)
### Ajouts
- Cartes renumérotées sans trou : 0 Satellit, 1 OSM, 2 Open Topo, 3 TopPlusOpen, 4 IGN Satellite, 5 IGN Plan, 6 Pas de carte, 7 Open Sea, 8 Hiking, 9 Cycling. Les réglages déjà enregistrés (mapstyle, maps) sont convertis à la mise à jour ; les numéros écrits dans les balises des articles ne le sont pas (les noms, eux, ne changent pas).

## 2.26.10 (2026-12)
### Ajouts
- Cartes : le fond OSM Deutschland (numéro 2, OSMDE) est supprimé ; les autres numéros ne changent pas, et le numéro 2 est ignoré. Mention des licences complétée (Esri, Maxar, Earthstar Geographics, OpenSeaMap, Waymarked Trails) dans l'administration et dans la fenêtre d'autorisation du visiteur, dans les 5 langues.

## 2.26.9 (2026-12)
### Ajouts
- Onglet Serveurs : l'autorisation du visiteur avant le chargement des cartes est maintenant activée par défaut (nouvelles installations seulement ; un réglage déjà enregistré ne change pas).

## 2.26.8 (2026-12)
### Ajouts
- Sécurité (audit) : un fichier GPX envoyé qui contient un script, du XHTML ou du SVG est refusé ; fichiers GeoPackage ouverts avec un schéma non fiable désactivé ; données EXIF mal formées sans erreur fatale ; lien des photos géolocalisées échappé ; fichiers GPX démesurés non lus en entier à l'affichage.

## 2.26.7 (2026-12)
### Ajouts
- Langues : 18 textes de variables (photomatch, photooffset, photomaxgap, tracktable, exclude, tablecols, tablesort, tabledesc, tablefilter) s'affichaient en français dans toutes les langues ; ils sont traduits en anglais, allemand, espagnol et néerlandais ; corrections des descriptions des dossiers GPX et photos.

## 2.26.6 (2026-12)
### Ajouts
- Onglet Variables : le champ « Variables par défaut » donne un exemple et signale les variables récentes (QR code et impression, animation du parcours, durée estimée, sélection d'un tronçon) en bas de la liste, dans les 5 langues.

## 2.26.5 (2026-12)
### Ajouts
- Onglet Serveurs et tableau des variables : nouvelle explication « Serveurs de cartes et feuille imprimée » (même fond de carte sur la feuille Imprimer / PDF, QR code calculé dans le navigateur) avec deux exemples, dans les 5 langues.

## 2.26.4 (2026-12)
### Ajouts
- Onglet Aide et exemples : cinq rubriques de plus, chacune avec deux exemples à copier : imprimer / PDF avec QR code, animation du parcours, sélection d'un tronçon, durée estimée et waypoints regroupés, dans les 5 langues.

## 2.26.3 (2026-12)
### Ajouts
- Onglet Apparence et tableau des variables : les liserés sont expliqués pour la feuille « Imprimer / PDF » (elle reprend les liserés de la carte et des graphiques ; la barre de lecture de l'animation n'en a pas), dans les 5 langues.

## 2.26.2 (2026-12)
### Ajouts
- Onglet SIG-Plus et tableau des variables : explication des variables récentes de SIG-Plus dans sigplus_params (maxcount, trigger_text, depth, folders, alignment ; un seul mot, sans accents) et deux exemples de plus (une seule miniature, lien texte), dans les 5 langues.

## 2.26.1 (2026-12)
### Ajouts
- Onglet Photos et tableau des variables : explication des photos sans GPS placées d'après l'heure (le fichier GPX doit contenir des heures ; la durée estimée ne sert pas à cela) et deux exemples de plus (photomatch ; photooffset et photomaxgap), dans les 5 langues.

## 2.26.0 (2026-12)
### Ajouts
- Onglet Waypoints : nouveau réglage « Regrouper les waypoints proches » (variable Wpcluster, désactivé par défaut) avec explications, exemples, nom de variable en rouge et tableau des variables mis à jour, dans les 5 langues. Avant, Wpcluster n'existait que dans la balise.

## 2.25.11 (2026-12)
### Ajouts
- Onglet Difficulté et tableau des variables : l'activité (Activity, activity_default) est expliquée comme servant aussi à la durée estimée (Esttime=1), sans avoir besoin d'afficher le cadre Difficulté, dans les 5 langues.

## 2.25.10 (2026-12)
### Ajouts
- Onglet Légendes et tableau des variables : le cadre « Parcours » explique la tuile « Durée estimée ≈ … » (Esttime=1, même si Durée n'est pas cochée), avec un exemple ; la ligne Bar_time précise ce qui se passe sans heures, dans les 5 langues.

## 2.25.9 (2026-12)
### Ajouts
- Onglet Routes et tableau des variables : nouvelle explication « Routes et traces » (ce qui concerne les traces seulement : graphiques, données du parcours, durée estimée ; l'animation fonctionne aussi sur les routes) avec exemples, dans les 5 langues.

## 2.25.8 (2026-12)
### Ajouts
- Graphique de vitesse : un fichier GPX sans heures sur les points mais avec une heure dans l'en-tête (<metadata>) n'affiche plus un cadre vide « Aucune courbe sélectionnée » avec Showspeed=1 ; les heures sont maintenant cherchées à partir du premier point. Onglet Graphiques et tableau des variables : la sélection de tronçon est expliquée aussi pour les traces sans heures, dans les 5 langues.

## 2.25.7 (2026-12)
### Ajouts
- Onglet Carte et tableau des variables : la section « Durée estimée » explique où la durée s'affiche (Showtrackinfo=1, onglet Légendes) et la section « Animation du parcours » indique que la lecture suit le temps estimé avec Esttime=1, dans les 5 langues.

## 2.25.6 (2026-12)
### Ajouts
- Onglet Trace GPX et tableau des variables : l'explication du tableau des traces décrit les durées estimées (Esttime=1, précédées de « ≈ », total compris) avec un exemple, dans les 5 langues.

## 2.25.5 (2026-12)
### Ajouts
- Onglet Statut : la liste des fichiers d'altitudes orphelins (sans fichier GPX) est affichée, dans les 5 langues.

## 2.25.4 (2026-12)
### Ajouts
- Onglet Statut : les fichiers d'altitudes IGN sont maintenant comptés en totalité (la liste s'arrêtait à 50), avec leur taille, la distinction entre ceux qui ont encore leur fichier GPX et les orphelins, la répartition par sous-dossier et les 5 plus récents, dans les 5 langues.

## 2.25.3 (2026-12)
### Ajouts
- Onglet Statut : nouveau tableau « Moteur de la carte » (version du moteur JavaScript comparée à celle du plugin, présence des fichiers js et css) et tableau « Fonctions facultatives » (réglages par défaut du site : impression et QR code, animation, sélection de tronçon, durée estimée), dans les 5 langues.

## 2.25.2 (2026-12)
### Ajouts
- Durée estimée : Esttime=1 écrit dans la balise transmet maintenant bien l'activité (Activity) à la carte ; la 2.25.1 ne le faisait que lorsque Esttime était activé dans l'administration.

## 2.25.1 (2026-12)
### Ajouts
- Durée estimée : la variable Activity (hike, run, road, gravel, mtb) est maintenant transmise à la carte quand Esttime=1, même sans cadre de difficulté ni tableau. Avant, l'estimation n'apparaissait pas avec Esttime=1;Activity=hike.

## 2.25.0 (2026-12)
### Ajouts
- Durée estimée : pour les traces sans horodatage (GPX dessiné à la main, KML), nouvelles variables Esttime=1, Estspeed et Estclimb. La durée est estimée d'après la distance, le dénivelé et l'activité (marche selon DIN 33466, course, vélo de route, gravel, VTT), affichée avec « ≈ » dans les données du parcours, l'animation et le tableau des traces. Désactivée par défaut ; réglages dans l'onglet Carte (section « Durée estimée »), tableaux des variables et 5 langues mis à jour.

## 2.24.4 (2026-12)
### Ajouts
- Animation du parcours : nouvelle variable Replayspeed (0.5, 1, 2, 4 ou 8 ; 1 par défaut) qui choisit la vitesse de lecture au départ ; le visiteur peut toujours la changer avec la liste de la barre. Réglage par défaut du site dans l'onglet Carte (section « Animation du parcours »), explications, exemple et tableaux des variables mis à jour dans les 5 langues.

## 2.24.3 (2026-12)
### Ajouts
- Animation du parcours : nouvelle variable Replayauto (désactivée par défaut) qui démarre la lecture toute seule dès que la moitié de la carte est visible à l'écran, sans appui sur le bouton. Réglage par défaut du site dans l'onglet Carte (section « Animation du parcours »), explications, exemple et tableaux des variables mis à jour dans les 5 langues.

## 2.24.2 (2026-12)
### Ajouts
- Animation du parcours : un fichier qui ne contient qu'une route (balises rte, sans trace) est maintenant rejoué aussi, avec la distance, l'altitude et le temps s'ils sont dans le fichier ; auparavant la barre de lecture n'apparaissait pas.

## 2.24.1 (2026-12)
### Ajouts
- Administration : le nom de la variable de la balise (Printbutton, Printqr, Printurl, Printtitle, Replay, Replayduration, Chartselect) s'affiche en rouge sous chacun de ces réglages. Tableaux des variables : trois sections en rouge en bas des onglets Carte (« QR code et impression », « Animation du parcours ») et Graphiques (« Sélection d'un tronçon »), reprises dans l'onglet Variables. Correction : les titres et descriptions de sections de l'onglet Variables étaient décalés d'un cran à partir de « Tableau des traces d'un dossier » (clé de traduction manquante) ; ajoutée dans les 5 langues.

## 2.24.0 (2026-12)
### Ajouts
- Animation du parcours : une barre de lecture sous la carte (Replay=1) rejoue la sortie. Un point parcourt la trace, qui se colore derrière lui ; l'altitude, la vitesse, la distance et le temps écoulé s'affichent en direct et la barre verticale des graphiques suit le point. Lecture / pause, curseur déplaçable à la main, vitesses ×0,5 à ×8. Variables Replay (désactivée par défaut) et Replayduration (durée de la lecture complète à ×1, 60 s par défaut) ; réglages par défaut et explications dans l'onglet Carte (section « Animation du parcours »), textes dans les 5 langues.

## 2.23.2 (2026-12)
### Ajouts
- La sélection de tronçon sur les graphiques est désormais désactivée par défaut : elle s'active pour tout le site (onglet Graphiques, « Sélection d'un tronçon ») ou carte par carte avec Chartselect=1. Explications et exemples mis à jour dans les 5 langues.

## 2.23.1 (2026-12)
### Ajouts
- Onglet Graphiques, sous « Lissage des courbes » : nouvelle section « Sélection d'un tronçon » avec explications, exemples de balises et le réglage par défaut du site (variable Chartselect). Textes en français, anglais, allemand, espagnol et néerlandais.

## 2.23.0 (2026-12)
### Ajouts
- Sélection d'un tronçon sur les graphiques : on tire sur le profil d'altitude (ou la pente, la vitesse) pour obtenir la distance, le dénivelé positif et négatif, la pente moyenne et les altitudes de départ et d'arrivée du tronçon. Le tronçon est surligné sur la carte et sur les autres graphiques ; un simple clic efface la sélection. Variable Chartselect (activée par défaut, Chartselect=0 pour la désactiver).

## 2.22.2 (2026-12)
### Ajouts
- Bouton « Imprimer / PDF » : la feuille A4 s'ouvre maintenant dans un nouvel onglet (ou une nouvelle fenêtre) et non plus par-dessus la page, qui reste intacte. Le nouvel onglet recrée la carte, les données et les graphiques avec les mêmes réglages. Si le navigateur bloque les fenêtres, l'ancienne feuille par-dessus la page sert de repli.

## 2.22.1 (2026-12)
### Ajouts
- Onglet Carte, sous « Éléments affichés sur la carte » : nouvelle section « QR code et impression » avec explications, exemples de balises et quatre réglages par défaut (bouton Imprimer / PDF, QR code, adresse du QR code, titre de la feuille). Les variables Printbutton, Printqr, Printurl et Printtitle figurent dans les tableaux des onglets Carte et Variables, et les textes sont en français, anglais, allemand, espagnol et néerlandais.

## 2.22.0 (2026-12)
### Ajouts
- Impression et PDF : nouveau bouton « Imprimer / PDF » sur la carte (Printbutton=1). Il ouvre une feuille A4 avec le titre, la date, la carte, les données du parcours, les graphiques et un QR code qui rouvre la page sur un téléphone. L'impression ou « Enregistrer au format PDF » se fait depuis la fenêtre d'impression du navigateur. Variables : Printbutton, Printqr (QR code, activé par défaut), Printurl (adresse codée dans le QR code, par défaut celle de la page), Printtitle (titre de la feuille). Le QR code est généré par le nouveau script js/gpxtm-qr.js, sans service extérieur ni envoi de données.

## 2.21.1 (2026-12)
### Ajouts
- Carte : trois nouvelles variables. Zoom=14 règle le niveau de zoom de départ (1 à 19), avec la vue centrée sur le point donné dans la balise (latitude,longitude,rayon) ou, à défaut, sur la trace ; le bouton Recentrer ramène toujours à tout le GPX. Maxzoom et Minzoom limitent le zoom que le visiteur peut atteindre ; 0 = limite du fond de carte. Retrait de la variable Maxzoomemove du tableau d'aide et des 5 langues : elle y était décrite mais jamais lue par le moteur de la carte.

## 2.21.0 (2026-12)
### Ajouts
- Waypoints : la variable Wpcluster (décrite dans le tableau d'aide mais jusque-là sans effet) fonctionne enfin. Avec Wpcluster=1, les waypoints trop proches pour être distingués à l'échelle de la carte sont regroupés sous une icône rouge portant leur nombre, comme les photos. Un clic sur l'icône zoome sur eux ; à l'échelle maximale, il ouvre la liste de leurs noms. Le regroupement se refait à chaque zoom. Texte d'aide mis à jour dans les 5 langues.

## 2.20.3 (2026-12)
### Corrections
- Tableau des variables : retrait de Maptype et Defaultmaptype, décrites mais jamais lues par le moteur de la carte (la carte de départ se règle avec mapstyle, ou fichier.gpx:Style dans la balise). Les textes d'aide correspondants sont retirés des 5 langues.

## 2.20.2 (2026-12)
### Corrections
- Variable Overlay : elle était décrite dans le tableau des variables mais n'était pas lue par le moteur de la carte. Elle fonctionne maintenant : Overlay=Hiking, Overlay=Cycling ou Overlay=Open_Sea affiche ce calque au départ au-dessus de la carte (comme gpx:Hiking), même si la liste « maps » ne le propose pas. Texte d'aide corrigé dans les 5 langues.

## 2.20.1 (2026-12)
### Ajouts
- Trace colorée (Trcolmod) : contour autour de la trace, pour qu'elle ressorte sur tous les fonds de carte. Nouvelle variable Tcasing : couleur du contour, blanc par défaut (Tcasing=#000000 pour un contour noir, Tcasing=none pour le supprimer). Dans l'onglet Variables et dans les 5 langues.
### Corrections
- Trace colorée (Trcolmod) : la trace n'est plus crénelée dans les virages (segments aux extrémités arrondies), et l'opacité (Topac) s'applique à l'ensemble de la trace, sans points plus foncés aux jonctions des segments.
- Exemple de l'onglet SIG-Plus, de l'onglet Variables et du README : sigplus_params=layout=fixed preview_width=200 preview_height=150 (width et height ne sont pas des variables de galerie SIG-Plus et étaient ignorés).

## 2.20.0 (2026-12)
### Ajouts
- Onglet Carte : nouveau réglage Oui/Non « Zoom à la molette de la souris » (variable Scrollwheelzoom, Oui par défaut). Avec Non, la molette fait défiler la page sans zoomer sur la carte ; Scrollwheelzoom=0 ou 1 dans la balise remplace le réglage pour une seule carte.
- Onglet Carte : le tableau des variables, en bas, reprend maintenant toutes les variables des réglages de l'onglet (largeur et hauteur de la carte, plein écran, localisation, début et fin de la trace, bouton recentrer, zoom à la molette), qui ne figurent plus dans les catégories Template et Affichage de la trace de l'onglet Variables. Cinq langues mises à jour.

## 2.19.0 (2026-12)
### Ajouts
- Photos sans GPS : avec photomatch=1 (et geoimg=1), une photo sans coordonnées est placée sur la carte d'après son heure de prise de vue, comparée à l'heure des points de la trace ; réglages photooffset (décalage de l'horloge de l'appareil, en heures) et photomaxgap (écart maximal en minutes) ; nouvelle section dans l'onglet Aide et exemples

## 2.18.0 (2026-12)
### Ajouts
- Nouvel onglet « Aide et exemples » dans les réglages du plugin : 6 thèmes (une trace, plusieurs traces ou dossier, tableau des traces, réglage du tableau, exclusion de fichiers, indice de difficulté) avec des balises prêtes à copier, dans les 5 langues

## 2.17.0 (2026-12)
### Ajouts
- Nouvelle variable exclude : exclut certains fichiers GPX de l'affichage d'un dossier ou d'une liste (exclude=test|brouillon*, jokers * et ?, majuscules ou minuscules, extension facultative)

## 2.16.3 (2026-12)
### Ajouts
- Tableau des traces : un clic sur le nom d'une trace centre et zoome la carte sur la trace complète (le nom est un lien souligné ; un clic sur la ligne fait de même)

## 2.16.2 (2026-12)
### Ajouts
- Correction : les variables du tableau des traces (tracktable, tablecols, tablesort, tabledesc, tablefilter) écrites dans la balise {gpxtrackmap} étaient ignorées (non déclarées dans la liste des variables acceptées) : le tableau n'apparaissait donc pas avec tracktable=1 ; elles sont maintenant prises en compte

## 2.16.1 (2026-12)
### Ajouts
- Tableau des traces (tracktable=1) : il remplace maintenant aussi la liste simple dessinée par une ancienne copie personnalisée du modèle tmpl-dossier.html (dossier /media/gpxtm/tmpl/), qui n'a ni tri, ni filtres, ni étoiles ; plus besoin de recopier le nouveau modèle
- Étoiles de difficulté du tableau : affichage renforcé (indépendant des réglages de style du site)

## 2.16.0 (2026-12)
### Ajouts
- Nouveau : tableau des traces d'un dossier (tracktable=1), sous la carte : date, activité, distance, dénivelé, durée et difficulté (niveau en couleur et étoiles) de chaque trace, triable en cliquant sur un titre de colonne et filtrable par nom, activité et difficulté ; les totaux (nombre de traces, kilomètres, dénivelé, durée) suivent le filtre ; un clic sur une ligne recentre la carte sur la trace
- Variables : tracktable (Oui/Non), tablecols (colonnes et leur ordre : name, date, act, dist, gain, dur, diff, gpx), tablesort (tri au chargement), tabledesc (tri décroissant) et tablefilter (barre de recherche et de filtres) ; réglages dans l'onglet Trace GPX, avec explications, exemples et onglet Variables, dans les cinq langues
- Avec le modèle tmpl-dossier.html, le tableau remplace la liste simple des traces ; sans tracktable=1, rien ne change

## 2.15.24 (2026-12)
### Ajouts
- Plus d'onglet « Description » dans la configuration du plugin : la description, raccourcie (moins de 500 caractères), s'affiche en entier en haut de l'onglet Plugin ; elle garde l'exemple de balise, le renvoi vers l'onglet Variables et les licences (5 langues)

## 2.15.23 (2026-12)
### Ajouts
- Cadre Difficulté : le niveau s'écrit « Difficulté » suivi de six étoiles ; autant d'étoiles de la couleur du niveau que de niveaux (très facile = 1 jaune, facile = 2 vertes, moyen = 3 bleues, difficile = 4 rouges, très difficile = 5 violettes, extrême = 6 noires), les autres en gris clair. Le nom complet du niveau reste dans l'info-bulle et pour les lecteurs d'écran
- Onglet Difficulté : explication mise à jour dans les 5 langues

## 2.15.22 (2026-12)
### Ajouts
- Sécurité : les commentaires HTML de diagnostic, lisibles par tous dans le code source de la page, ne contiennent plus le chemin du serveur (/home/…/public_html) ni de balises
- Sécurité : le calcul des altitudes IGN refuse comme les autres lecteurs un fichier GPX contenant une déclaration d'entités XML
- Sécurité : un fichier index.html vide dans chaque dossier du plugin empêche l'affichage de la liste des fichiers sur les serveurs qui l'autorisent

## 2.15.21 (2026-12)
### Ajouts
- Onglet Apparence : le tableau des variables, en bas, reprend maintenant aussi les 24 variables des liserés (carte, graphiques, données du parcours, difficulté, légendes) sous celles des modèles
- Titre et description de la section « Liserés » mis à jour (cadre Difficulté) dans l'onglet Variables et dans les 5 langues

## 2.15.20 (2026-12)
### Ajouts
- Correction : diffframe=0, diffframe_color, diffframe_width et diffframe_radius écrits dans la balise étaient ignorés (variable non déclarée) ; seul le réglage de l'administration agissait

## 2.15.19 (2026-12)
### Ajouts
- Cadre Difficulté : liseré réglable (onglet Apparence) : Oui/Non (diffframe), couleur (diffframe_color, vide = couleur du niveau), épaisseur (diffframe_width) et coins arrondis (diffframe_radius)
- Le cadre Difficulté ne reprend plus l'épaisseur et les coins du cadre des données du parcours : il a ses propres réglages
- Textes, onglet Variables et 5 langues mis à jour

## 2.15.18 (2026-12)
### Ajouts
- Données du parcours : nouveau réglage Oui/Non « Liseré autour des données du parcours » (variable infoframe, onglet Apparence) ; infoframe=0 supprime le liseré, le fond et l'ombre du cadre « Parcours »
- Textes, onglet Variables et 5 langues mis à jour

## 2.15.17 (2026-12)
### Ajouts
- Onglet Apparence : liseré réglable pour le cadre « Données du parcours » (infoframe_color, infoframe_width, infoframe_radius ; épaisseur et coins aussi appliqués au cadre Difficulté)
- Liserés distincts pour la légende au-dessus de la carte (legendframe) et la légende au-dessous de la carte (legendbelowframe) ; onglet Variables et cinq langues mis à jour

## 2.15.16 (2026-12)
### Ajouts
- Onglet Apparence : liseré arrondi autour des légendes (sur la carte et sous la carte), couleur de la trace ou couleur choisie, épaisseur et coins réglables (variables legendframe, legendframe_color, legendframe_width, legendframe_radius) ; onglet Variables et cinq langues mis à jour

## 2.15.15 (2026-12)
### Ajouts
- Textes manquants ajoutés dans les cinq langues : description des variables imgwidth, imgheight, sigplus, sigplus_folder et sigplus_params, et message « Image introuvable » sous la carte

## 2.15.14 (2026-12)
### Ajouts
- Cadre Difficulté : l’activité (marche, VTT…) est en premier, sur la même ligne que la pastille « Difficulté … » et le score

## 2.15.13 (2026-12)
### Ajouts
- Onglet Difficulté : la liste des variables est de nouveau en bas de l’onglet
- Onglet Photos : nom de la variable sous « Largeur » et « Hauteur des photos sous la carte » ; onglet SIG-Plus : nom de la variable sous chaque réglage (sigplus, sigplus_folder, sigplus_params, sigplus_loop)

## 2.15.12 (2026-12)
### Ajouts
- Onglets Difficulté et Apparence : le nom de la variable s’affiche en rouge sous chaque réglage (les deux tableaux de variables sont retirés de ces onglets ; ils restent dans l’onglet Variables)

## 2.15.11 (2026-12)
### Ajouts
- Onglet Difficulté : cadre « Indice de difficulté » en haut, réglages dessous, puis les variables en rouge, sans titre de section
- Onglet Apparence : variables des liserés en rouge juste sous leurs réglages

## 2.15.10 (2026-12)
### Ajouts
- Onglet Difficulté : réglages en haut, puis le cadre « Indice de difficulté » (description et exemples réunis) et, dessous, les variables en rouge
- Onglet « Templates » renommé « Apparence » ; modèles tmpl-cote et tmpl-dossier : trois exemples chacun
- Cinq langues mises à jour

## 2.15.9 (2026-12)
### Ajouts
- Liserés arrondis autour de la carte et des graphiques : couleur de la trace ou couleur choisie, épaisseur et coins réglables (variables mapframe et chartframe)
- Onglet Templates : nouveaux réglages avec leurs variables en rouge ; onglet Variables et cinq langues mis à jour

## 2.15.8 (2026-12)
### Ajouts
- Cadre Difficulté : activité centrée en grand au-dessus, pastille « Difficulté … » puis score à sa droite, traits de l’échelle plus épais
- Onglet Difficulté : tableau des variables en haut, noms des variables en rouge

## 2.15.7 (2026-12)
### Ajouts
- Cadre « Difficulté » : la pastille s’accorde (« Difficulté moyenne ») dans les cinq langues, et les deux cadres au-dessus de la carte ont de nouveau la même hauteur.

## 2.15.6 (2026-12)
### Ajouts
- Cadre « Difficulté » : l’activité est placée en haut du cadre (en majuscules, dans la couleur du niveau) et la pastille indique « Difficulté très facile », « Difficulté facile », « Difficulté moyen »… ; le titre « Difficulté » du cadre est supprimé car il est repris dans la pastille.

## 2.15.5 (2026-12)
### Ajouts
- Cadre « Difficulté » : l’activité (VTT, vélo de route, gravel, marche, course) est écrite plus grande, en gras et dans la couleur du niveau.

## 2.15.4 (2026-12)
### Ajouts
- Cadre « Difficulté » plus compact : le niveau (chiffre et pastille) est à gauche et l’échelle à droite sur une même ligne, avec moins d’espace vide ; les deux cadres ne sont plus étirés à la même hauteur.

## 2.15.3 (2026-12)
### Ajouts
- Difficulté : quand le cadre ne peut pas s’afficher (type d’activité du fichier GPX inconnu, distance ou dénivelé introuvable), les administrateurs connectés voient maintenant un encadré jaune qui donne la cause et le réglage à choisir, sans avoir à activer les outils de diagnostic.

## 2.15.2 (2026-12)
### Ajouts
- Onglet Difficulté : nouveau réglage « Si le type du fichier est inconnu » (activity_default) : avec l’activité « automatique », un fichier GPX dont le type est inconnu (par exemple « cycling ») n’affichait aucun cadre ; on peut maintenant choisir l’activité à utiliser dans ce cas, pour tout le site.

## 2.15.1 (2026-12)
### Ajouts
- Onglet Difficulté : le bouton Oui/Non « Afficher la difficulté sur tout le site » affiche le cadre sur toutes les cartes (Non : seulement les balises avec showdifficulty=1) ; les réglages de chaque variable sont toujours visibles juste dessous.
- Textes de l’onglet Difficulté et de l’onglet Variables simplifiés (cinq langues).

## 2.15.0 (2026-12)
### Ajouts
- Nouvel indice de difficulté : cadre « Difficulté » au-dessus de la carte, calculé à partir de la distance, du dénivelé positif et de l’activité (activity=road, gravel, mtb, hike ou run ; avec auto, le type écrit dans le fichier GPX est lu). Six niveaux colorés (jaune très facile, vert facile, bleu moyen, rouge difficile, violet très difficile, noir extrême), avec échelle et repère. Activé par showdifficulty=1. Cet indice est propre à Perlimpinpin TrackMap (ce n’est pas l’indice IBP) ; ses coefficients et ses seuils se règlent (diff_road, diff_hike, diff_curve, diff_gravel, diff_mtb, diff_run, diff_levels).
- Nouvel onglet « Difficulté » (après Légendes) : explications, choix de l’activité, réglages du calcul et exemples ; variables ajoutées à l’onglet Variables ; textes dans les cinq langues.
- Données de la trace au-dessus de la carte : présentées dans un cadre arrondi « Parcours », à gauche du cadre « Difficulté » ; le pourtour prend la couleur de la trace. Un seul cadre demandé : il occupe toute la largeur ; sur téléphone, les cadres passent l’un sous l’autre.

## 2.14.4 (2026-12)
### Corrections
- Altitudes du terrain (IGN) : l’appel au serveur de l’IGN passe par Joomla\Http\HttpFactory, la classe qui remplace Joomla\CMS\Http\HttpFactory, dépréciée depuis Joomla 6.0 (alerte du contrôleur du Joomla Extensions Directory).

## 2.14.3 (2026-12)
### Ajouts
- Mises à jour : le bouton « Notes de version » s’affiche maintenant dans Système > Mettre à jour (adresse du journal des modifications ajoutée au fichier updates.xml du serveur de mises à jour).

## 2.14.2 (2026-12)
### Ajouts
- Carte : plus de cadre de focus (jaune dans certains gabarits, notamment avec Chrome) autour des traces et des marqueurs après un clic.

## 2.14.1 (2026-12)
### Ajouts
- Onglet Serveurs : les variables des fonds de carte (fichier.gpx:Style, mapstyle, maps, Showmaptypecontroll) sont de nouveau affichées en bas de l’onglet, avec leur signification et leurs valeurs ; elles forment aussi la catégorie « Serveurs » de l’onglet Variables et ne sont plus dans la catégorie « Carte ».

## 2.14.0 (2026-12)
### Ajouts
- Onglet Variables : il est maintenant en dernière position (après Serveurs) et réunit toutes les variables des autres onglets, classées par catégorie (Trace GPX, Carte, Graphiques, Routes, Légendes, Waypoint, Photos, SIG-Plus, Templates) avec un index cliquable, le nombre de variables de chaque catégorie et l'onglet où se règlent les réglages. Les tableaux des autres onglets sont conservés. Les variables « Affichage au suivi de la souris » (Ocol, Owidth) apparaissent aussi dans l'onglet Trace GPX. Traduit dans les cinq langues.

## 2.13.19 (2026-12)
### Ajouts
- Onglet SIG-Plus : le bouton « Notes de version » ouvre la même page que « Télécharger SIG-Plus » (https://www.perlimpinpin.fr/software/sig-plus/sig-plus-telechargement).

## 2.13.18 (2026-12)
### Ajouts
- Onglet SIG-Plus : le bouton « Télécharger SIG-Plus » ouvre la page https://www.perlimpinpin.fr/software/sig-plus/sig-plus-telechargement.

## 2.13.17 (2026-12)
### Ajouts
- Onglet SIG-Plus : les boutons « Télécharger SIG-Plus » et « Notes de version » sont de nouveau lisibles (texte bleu sur fond bleu à cause du style des liens des encadrés) ; couleurs imposées, sans soulignement.

## 2.13.16 (2026-12)
### Ajouts
- Onglet SIG-Plus : en haut, boutons « Télécharger SIG-Plus » (page de téléchargement du paquet et des zips séparés) et « Notes de version », avec les étapes d’installation (Système › Installer › Extensions, puis activer le plugin « Contenu - SIG-Plus ») ; si SIG-Plus est déjà installé, le bloc indique que les mises à jour arrivent par Système › Mises à jour. Traduit dans les cinq langues. Vocabulaire français aligné sur SIG-Plus 1.12.4 : « aperçus » à la place de « vignettes ».

## 2.13.15 (2026-12)
### Ajouts
- Onglet Statut : explication de la signification des couleurs (pastilles verte et orange, encadrés bleu et jaune).

## 2.13.14 (2026-12)
### Ajouts
- Onglet Statut : le bouton « Outils de diagnostic » est placé en haut de l'onglet.

## 2.13.13 (2026-12)
### Ajouts
- Onglet Statut : bouton Oui/Non « Outils de diagnostic (administrateurs) » (Non par défaut) qui active ou masque les encadrés de diagnostic visibles des administrateurs seulement (fichier introuvable, IGN, SIG-Plus, script ancien, résumé des waypoints). Shwplabel : intitulés dessinés comme des marqueurs.

## 2.13.12 (2026-12)
### Ajouts
- Shwplabel : l'intitulé permanent est maintenant dessiné comme un marqueur avec ses styles intégrés, car certains thèmes masquent les info-bulles Leaflet permanentes (diagnostic : intitulé de 0x0 px, display=none).

## 2.13.11 (2026-12)
### Ajouts
- Administrateurs : l'encadré bleu des waypoints affiche en direct les clics reçus par les icônes, les fenêtres ouvertes, la taille et la visibilité du premier intitulé et la version de Leaflet.

## 2.13.10 (2026-12)
### Ajouts
- Administrateurs : un encadré bleu indique le nombre de waypoints lus, combien ont un texte et le premier (nom, commentaire, description, symbole), pour trouver pourquoi aucun intitulé ne s'affiche.

## 2.13.9 (2026-12)
### Ajouts
- Les fichiers .gpx issus d'une conversion (KML, WPT, TCX…) sont refaits automatiquement quand ils viennent d'une version plus ancienne du convertisseur (repères sans nom). Un waypoint sans texte affiche ses coordonnées au clic.

## 2.13.8 (2026-12)
### Ajouts
- Administrateurs : un contrôle indépendant du fichier JavaScript signale au-dessus de la carte si le script gpxtm.js n'est pas chargé, s'il est resté en cache dans une version plus ancienne, ou si Leaflet manque.

## 2.13.7 (2026-12)
### Ajouts
- Fichier introuvable : la balise ne disparaît plus en silence ; les administrateurs voient le chemin cherché. Le nom du fichier est aussi retrouvé sans tenir compte des majuscules (Waypoints.wpt / waypoints.wpt).
- Administrateurs : un avertissement apparaît au-dessus de la carte si le script JavaScript de la page (cache) est plus ancien que le plugin installé.

## 2.13.6 (2026-12)
### Ajouts
- Un fichier à convertir (.wpt, .kml…) qui ne peut pas être converti n’efface plus la balise sans rien dire : la raison est affichée aux administrateurs sous la carte.
- Fichiers .wpt enregistrés en ANSI (signe degré sur un octet) : maintenant lus.

## 2.13.5 (2026-12)
### Ajouts
- Shwplabel : un clic sur l’icône masque l’intitulé, un second clic le réaffiche ; l’intitulé est mieux protégé contre les styles du thème.

## 2.13.4 (2026-12)
### Ajouts
- Altitudes du terrain (IGN) : un fichier sans trace (waypoints seuls, KML de repères) n’affiche plus de message d’erreur orange ; il n’y a rien à corriger.

## 2.13.3 (2026-12)
### Ajouts
- Waypoints : l’icône est toujours cliquable (sans option d’information choisie, le clic affiche l’intitulé : nom, sinon commentaire, sinon description).
- Nouvelle option Shwplabel : affiche en permanence l’intitulé de chaque waypoint à côté de son icône, sans cliquer.
- KML : un repère sans nom mais avec une courte description (export Géoportail) prend cette description comme intitulé.

## 2.13.2 (2026-12)
### Ajouts
- Fichiers de langue mis à jour (cinq langues, 716 clés identiques) : la liste des formats acceptés par l’envoi de fichiers mentionne maintenant PLT et WPT.

## 2.13.1 (2026-12)
### Ajouts
- Onglet Waypoints : nouveau bloc « D’où viennent les waypoints » avec quatre exemples (balises <wpt>, repères enregistrés dans la trace, fichier .wpt, trace et .wpt ensemble), dans les cinq langues.

## 2.13.0 (2026-12)
### Ajouts
- Nouveau format : les fichiers de waypoints .wpt (CompeGPS et OziExplorer) sont convertis automatiquement en GPX et affichés comme waypoints, avec leur nom et leur altitude.

## 2.12.9 (2026-12)
### Ajouts
- Icône par défaut (Defaulticon) : un symbole générique « Waypoint » dans le fichier GPX (export CompeGPS) ne remplace plus l’icône choisie ; avant, il imposait l’icône « point d’intérêt ».

## 2.12.8 (2026-12)
### Ajouts
- Waypoints : les points de la trace ou de la route qui portent un commentaire, un nom, une description ou un symbole (export CompeGPS : « <cmt> » et « <sym>Waypoint</sym> » dans les points de trace) sont maintenant affichés comme waypoints ; avant, seules les balises <wpt> étaient lues.
- Info-bulle des waypoints : elle affiche le commentaire quand le waypoint n’a pas de nom.

## 2.12.7 (2026-12)
### Ajouts
- Onglet SIG-Plus : nouvelle option « Défilement en boucle » (variable sigplus_loop=0) pour que les images de la galerie SIG-Plus s’arrêtent à la première et à la dernière image.

## 2.12.6 (2026-12)
### Ajouts
- Un fichier GPX introuvable ou vide sur le serveur est maintenant signalé sous la carte (administrateurs connectés seulement), avec le chemin exact cherché ; avant, la carte restait vide sans explication.

## 2.12.5 (2026-12)
### Ajouts
- Onglet Statut : affiche le dossier du site sur le serveur, le chemin complet du dossier des altitudes (ign) et la liste des fichiers .ign.json déjà créés, pour retrouver les fichiers.

## 2.12.4 (2026-12)
### Ajouts
- Altitudes du terrain (eleign=1) : si le fichier d’altitudes ne peut pas être créé (dossier non accessible en écriture, appels sortants bloqués par l’hébergement, IGN injoignable…), les administrateurs voient la raison au-dessus des photos ; l’onglet Statut indique l’état du dossier ign.

## 2.12.3 (2026-12)
### Ajouts
- Altitudes du terrain (eleign=1) : les fichiers .ign.json sont rangés dans un dossier « ign » créé dans le dossier racine des fichiers GPX, puis le chemin de l’appel est suivi (appel 2026/fichier.gpx : ign/2026/fichier.gpx.ign.json ; appel fichier.gpx : ign/fichier.gpx.ign.json).

## 2.12.2 (2026-12)
### Ajouts
- Altitudes du terrain (eleign=1) : les fichiers .ign.json sont rangés dans un dossier « ign » créé dans le dossier racine de l’appel (appel 2026/rando/fichier.gpx : 2026/ign/rando/fichier.gpx.ign.json ; appel fichier.gpx : ign/fichier.gpx.ign.json) au lieu d’être à côté du fichier GPX.

## 2.12.1 (2026-12)
### Ajouts
- Altitudes du terrain (eleign=1) : elles sont désormais demandées UNE SEULE FOIS à l’IGN par le serveur et rangées dans un fichier nom.gpx.ign.json à côté du fichier GPX ; les affichages suivants et tous les visiteurs relisent ce fichier (plus aucune requête vers l’IGN depuis le navigateur). Recalcul seulement si le fichier GPX change.
- Onglet Statut : ligne sur les appels HTTP sortants du serveur.

## 2.12.0 (2026-12)
### Ajouts
- Onglet Graphiques : correction facultative des altitudes, entre le graphique combiné et le lissage des courbes. « Fermeture de boucle » (eleloop=1) retire la dérive de l’altimètre sur un parcours en boucle ; « Altitudes du terrain (IGN) » (eleign=1) remplace les altitudes par celles du modèle numérique de terrain de l’IGN. Explications, exemples et variables dans l’onglet ; le fichier GPX n’est jamais modifié.

## 2.11.8 (2026-12)
### Ajouts
- SIG-Plus : le dossier de photos de sigplus_folder se compte à partir de /images, puis du dossier des fichiers GPX, puis du dossier des photos (exemple : sigplus_folder=GPX-TrackMap/sig-plus/images trouve /images/gpxtracks/GPX-TrackMap/sig-plus/images).
- Si la galerie SIG-Plus ne peut pas s’afficher, les administrateurs voient la raison au-dessus de la carte (commentaire HTML pour les autres).

## 2.11.7 (2026-12)
### Ajouts
- Fichiers de langue actualisés : les cinq langues (fr-FR, en-GB, de-DE, es-ES, nl-NL) contiennent exactement les mêmes clés (onglets Statut, SIG-Plus et Photos compris) ; clés manquantes en espagnol ajoutées ; mise en forme uniformisée.

## 2.11.6 (2026-12)
### Corrections
- Correction de la version 2.11.5 : la carte restait vide (ni fond, ni trace) quand des photos géolocalisées étaient regroupées avant que la carte soit positionnée.

## 2.11.5 (2026-12)
### Ajouts
- Photos géolocalisées : les photos trop proches pour être distinguées sur la carte sont regroupées sous une seule icône portant leur nombre ; la fenêtre affiche toutes les vignettes, et le regroupement se défait en zoomant.

## 2.11.4 (2026-12)
### Ajouts
- Photos : un clic sur une photo (dans la fenêtre de la carte ou sous la carte) l’agrandit dans la page, sans ouvrir de nouvelle fenêtre ; fermeture par clic ou Échap.
- Onglet Photos : conseil de taille (environ 1600 px, moins de 500 Ko).

## 2.11.3 (2026-12)
### Corrections
- Photos sous la carte : adresses des photos encodées (espaces, parenthèses, accents) ; une photo introuvable affiche désormais son adresse dans le cadre pour faciliter le diagnostic.

## 2.11.2 (2026-12)
### Corrections
- Photos sous la carte : la largeur en pourcentage (imgwidth=33%) ne réduit plus les photos à une bande étroite dans les gabarits où le conteneur se contracte ; les photos sont disposées en lignes qui passent à la ligne.

## 2.11.1 (2026-12)
### Ajouts
- Nouvel onglet « Statut » : version du plugin, Joomla, PHP, extensions nécessaires (SimpleXML, Zip, pdo_sqlite, mbstring, exif), dossier des fichiers GPX, et état de SIG-Plus (installé, activé, version, dossier de base).

## 2.11.0 (2026-12)
### Ajouts
- Nouvel onglet « SIG-Plus » : si le plugin SIG-Plus est installé et activé, les photos sous la carte peuvent être affichées avec sa galerie (vignettes en grille, fenêtre pop-up, diaporama, légendes). Réglages sigplus, sigplus_folder et sigplus_params, dans l’administration et dans la balise.
- Fonction facultative et indépendante : sans SIG-Plus, désactivé ou sans dossier de photos, Perlimpinpin TrackMap garde son affichage habituel.

## 2.10.14 (2026-12)
### Corrections
- Contrôle JAMSS : les marques d’ordre d’octets (BOM) des fichiers texte sont repérées sans notation hexadécimale dans le code.

## 2.10.13 (2026-12)
### Ajouts
- Photos sous la carte : la largeur (imgwidth) et la hauteur (imgheight) des photos se règlent dans l’onglet Photos et dans la balise ; chargement différé des photos (loading="lazy").

## 2.10.12 (2026-12)
### Corrections
- Photos sous la carte : elles sont cherchées à côté du fichier GPX puis dans le dossier des photos ; noms acceptés nom1.jpg, nom-01.jpg, nom_2.jpg, nom(3).JPG ; formats jpg, jpeg, png, webp, gif ; ordre des numéros ; une numérotation à trous ne coupe plus la liste.

## 2.10.11 (2026-12)
### Ajouts
- Fichiers .trk au format texte Garmin (lignes « T  A 43.58ºN 3.41ºE date heure altitude »).

## 2.10.10 (2026-12)
### Ajouts
- Fichiers .trk et .plt : le contenu décide du format (GPX, KML ou TCX portant cette extension, GeoJSON, Magellan $PMGNTRK, OziExplorer).

## 2.10.9 (2026-12)
### Ajouts
- Format TCX (Garmin Training Center) : activités et parcours, avec altitude, heure et points de passage.
### Corrections
- KML exporté par Garmin : les centaines de points isolés ne sont plus affichés comme repères ; ils servent de trace s’il n’y en a pas d’autre.
- Les fichiers KML, KMZ, TCX… déjà convertis sont reconvertis automatiquement quand le convertisseur est mis à jour.

Les versions antérieures sont décrites dans https://www.perlimpinpin.fr/media/GPX-TrackMap/changelog.html
