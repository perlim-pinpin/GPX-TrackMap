# Journal des modifications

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
- Fonction facultative et indépendante : sans SIG-Plus, désactivé ou sans dossier de photos, GPX-TrackMap garde son affichage habituel.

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
