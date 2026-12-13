# GPX-TrackMap

Plugin de contenu **Joomla 5/6** : affiche vos traces GPX sur une carte interactive (Leaflet, OpenStreetMap, IGN…), avec graphiques de dénivelé, pente et vitesse, photos, waypoints et bouton de téléchargement.

Version actuelle : **2.14.1** · PHP 8.3 ou plus · Licence GNU GPL v2 ou ultérieure · [perlimpinpin.fr](https://www.perlimpinpin.fr)

## Installation

1. Téléchargez `plg_content_gpxtm_vX.Y.Z_J6.zip` dans les [Releases](../../releases) (ou depuis https://www.perlimpinpin.fr/media/GPX-TrackMap/telechargements/).
2. Joomla : *Système > Installer > Extensions*, déposez le zip.
3. Activez le plugin *Contenu - GPX-TrackMap*.
4. Les mises à jour arrivent par le serveur de mises à jour : `https://www.perlimpinpin.fr/media/GPX-TrackMap/updates.xml`.

## Utilisation

Déposez vos fichiers dans `/images/gpx/` (dossier réglable), puis dans un article :

```
{gpxtrackmap}trace.gpx{/gpxtrackmap}
{gpxtrackmap}trace.gpx;mapstyle=OSM;showimages=1;imgwidth=25%;imgheight=200px{/gpxtrackmap}
{gpxtrackmap}dossier/{/gpxtrackmap}
```

Les variables se séparent par des points-virgules. La liste complète est dans l'onglet *Variables* du plugin.

## Formats acceptés

GPX, KML, KMZ, TCX, GeoJSON, GeoPackage, `.trk` (texte Garmin, Magellan, OziExplorer ou XML) et `.plt`. Les formats autres que GPX sont convertis en `.gpx` à côté de l'original.

## Photos sous la carte

Dans le même dossier que le GPX (ou dans le dossier des photos des réglages), avec le nom du GPX suivi d'un numéro : `trace1.jpg`, `trace-01.jpg`, `trace_2.jpg`, `trace(3).JPG` (jpg, jpeg, png, webp, gif). Avec `showimages=1`, elles s'affichent sous la carte ; `imgwidth` et `imgheight` règlent leur taille. Avec `geoimg=1`, celles qui contiennent des coordonnées GPS apparaissent sur la carte.

## Intégration facultative avec SIG-Plus

Si le plugin [SIG-Plus](https://github.com/perlim-pinpin/SIG-Plus) est installé et activé, l'onglet *SIG-Plus* permet d'afficher les photos sous la carte avec sa galerie :

```
{gpxtrackmap}trace.gpx;sigplus=1{/gpxtrackmap}
{gpxtrackmap}trace.gpx;sigplus=1;sigplus_params=layout=fixed width=200 lightbox=boxplusx{/gpxtrackmap}
```

Les photos sont dans un dossier portant le nom du fichier GPX (ou celui de `sigplus_folder`). GPX-TrackMap reste utilisable sans SIG-Plus : s'il est absent, désactivé ou si le dossier n'existe pas, l'affichage habituel est conservé.

## Développement

Le code du plugin est dans `plg_content_gpxtm/`. Pour fabriquer le zip d'installation :

```
cd plg_content_gpxtm && zip -r ../plg_content_gpxtm_vX.Y.Z_J6.zip .
```

Publier une version : mettre à jour `<version>` dans `gpxtm.xml` et `CHANGELOG.md`, puis pousser une étiquette `vX.Y.Z` : l'action GitHub fabrique le zip et crée la release.

## Licences

Code du plugin : GPL v2 ou ultérieure. Bibliothèques et icônes tierces : voir `LICENSE.txt` et `plg_content_gpxtm/icons/LICENSE.txt`.
