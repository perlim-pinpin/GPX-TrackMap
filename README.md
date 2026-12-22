# GPX-TrackMap

**Show your GPS tracks on interactive maps, right inside your Joomla articles.**

GPX-TrackMap is a free Joomla content plugin. Put a GPX file on your site, write one tag in an article, and the visitor gets an interactive map with the track, elevation / gradient / speed profiles, track statistics, a difficulty index, waypoints, photos and a download button.

**Version 2.30.4** · Joomla 6 · PHP 8.3 or later · GNU/GPL v2 or later
🇫🇷 Français · 🇬🇧 English · 🇩🇪 Deutsch · 🇪🇸 Español · 🇳🇱 Nederlands · [Version française](README.fr.md)

---

## Features

**Map**
- Interactive map built on [Leaflet](https://leafletjs.com).
- Map backgrounds: OpenStreetMap, OpenStreetMap DE, OpenTopoMap, TopPlusOpen, IGN plan and satellite, ESRI satellite, Waymarked Trails, OpenSeaMap... with a map selector on the page.
- Full-screen button, location button, recentre button, start and end points, legend, track colour and width, direction arrows.
- Track colour by altitude, gradient, speed, heart rate, cadence or temperature, with a colour bar.
- Several GPX files on one map, each in its own colour, or every file of a folder (one marker per track; a click shows the track and its charts): `{gpxtrackmap}folder/{/gpxtrackmap}`.
- **Download GPX** button, with your own text and colour.
- Optional visitor consent before the external map backgrounds are loaded.

**Profiles and statistics**
- Elevation, gradient and speed charts, separate or combined in one chart where you choose the curves; the pointer moves a marker on the map.
- Track information above the map and in the click bubble: distance, times **to the second**, moving time, altitudes, elevation gain and loss, speeds, pace in min:s per km, **average uphill and downhill gradient**.
- Smoothing of elevation, gradient and speed.
- Optional altitude correction: **terrain altitudes from the IGN** (fetched once by the server, then cached in a small file) and **loop closure** to remove altimeter drift.

**Difficulty index (new)**
- A coloured **“Difficulty” frame** above the map, next to the track data, computed from the distance, the positive elevation gain and the activity (`activity=road`, `gravel`, `mtb`, `hike` or `run`; with `auto`, the type written in the GPX file is used).
- Six levels with their colours: very easy (yellow), easy (green), medium (blue), hard (red), very hard (violet), extreme (black). All the coefficients and thresholds can be changed.
- Switch it on for the whole site, or per map with `showdifficulty=1`.

**Photos without GPS (new)**: `photomatch=1` (with `geoimg=1`) places a photo that has no GPS on the map from its shooting time, compared with the track point times (the GPX file must contain times). `photooffset` fixes the camera clock (hours), `photomaxgap` limits the gap in minutes (default 30).

**Exclude files from a folder (new)**: add `exclude=test|draft*` to the tag to hide some GPX files (patterns separated by `|`, wildcards `*` and `?`, case-insensitive, `.gpx` optional; match the file name or the path such as `2026/test`).

**Track table for a folder (new)**
- With `tracktable=1`, a **sortable, filterable table** under the map lists every track of a folder: date, activity, distance, elevation gain, duration and **difficulty** (coloured level and stars). Click a column heading to sort; filter by name, activity or difficulty; the totals follow the filter; a click on a row recentres the map on the track.
- Columns, initial sort and search bar are set with `tablecols`, `tablesort`, `tabledesc` and `tablefilter`.

**Frames (new)**
- Rounded border around the **map**, the **charts**, the **track data**, the **difficulty frame** and the **legends**: colour of the track or a colour you choose, thickness and corner radius for each (`mapframe`, `chartframe`, `infoframe`, `diffframe`, `legendframe`, `legendbelowframe`).

**Waypoints and routes**
- Waypoints with custom symbols, labels, links and pictures; GPX routes.
- A waypoint file alone (`.wpt`, `.kml`) is displayed as a map of points; icon, name, comment and description options.

**Other formats**
- GPX, KML, KMZ, TCX, GeoJSON, GeoPackage, `.trk`, `.plt` and `.wpt` files are converted to GPX automatically (the copy is kept next to the original).

**Photos**
- **Geotagged photos on the map**, along the track. Nearby photos share **one marker with their count**, regrouped at every zoom level.
- **Photos below the map**: 2, 3 or 4 per row (`imgwidth`), with an optional fixed height (`imgheight`).
- Click a photo to **enlarge it in the page**; click or press Esc to close.
- **Optional SIG-Plus gallery**: if the [SIG-Plus](https://github.com/perlim-pinpin/SIG-Plus) plug-in is installed, the photos below the map can be shown as a SIG-Plus gallery (thumbnail grid, pop-up window, showplus slideshow). GPX-TrackMap works without it.

**Administration**
- Tabs: Status, GPX track, Size of the map, Charts, Routes, Legends, Difficulty, Waypoints, Photos, SIG-Plus, Appearance, Maptileserver, Variables.
- **GPX upload** from the plugin settings, with folder browsing (no FTP needed).
- **Status tab**: Joomla and PHP versions, PHP extensions, folders, Leaflet, SIG-Plus state; an orange **!** marks what to check. A switch turns the blue and yellow diagnostic frames (visible to administrators only) on or off.
- **Variables tab**: every setting of the other tabs, sorted by category, with its meaning and values; each can be changed for one map in the tag. In the Difficulty and Appearance tabs, the name of the variable is shown in red under each setting.
- Layout templates (`ctmpl=`), map texts in the language of the page.
- Updates through the Joomla update system, with release notes.

## Requirements

- Joomla 6
- PHP 8.3 or later, with the SimpleXML and mbstring extensions (EXIF for photo metadata, ZIP for KMZ, PDO SQLite for GeoPackage)
- Optional: SIG-Plus 1.8 or later for photo galleries

## Installation

1. Download `plg_content_gpxtm_vX.Y.Z_J6.zip` from the [Releases](../../releases).
2. In Joomla: **System > Install > Extensions**, upload the file.
3. **System > Plugins > Content - GPX-TrackMap**: enable the plugin.
4. Open the **Status** tab and check that everything is green.
5. Accept the map licences in the plugin settings.

Later versions are offered by **System > Update > Extensions**.

## Usage

Put your GPX files in the GPX folder (inside `/images`, set in the **GPX track** tab), then write in an article:

```
{gpxtrackmap}mytrack.gpx{/gpxtrackmap}
```

Settings for one map go after the file name, separated by semicolons:

```
{gpxtrackmap}mytrack.gpx;mapstyle=OSM;showcombined=1;downloadgpx=1{/gpxtrackmap}
```

Track data and difficulty side by side, for a mountain-bike ride:

```
{gpxtrackmap}mytrack.gpx;showtrackinfo=1;bar_dist=1;bar_gain=1;bar_alt=1;showdifficulty=1;activity=mtb{/gpxtrackmap}
```

All the tracks of a folder in a sortable, filterable table (most recent first, with the difficulty of each ride):

```
{gpxtrackmap}2026/;tmpl=tmpl-dossier.html;tracktable=1;activity=mtb;tablesort=date;tabledesc=1{/gpxtrackmap}
```

Rounded borders in the colour of the track:

```
{gpxtrackmap}mytrack.gpx;mapframe=1;chartframe=1;showelevation=1{/gpxtrackmap}
```

The **Variables** tab of the plugin lists all the variables with their default value.

### Photos

Photos below the map have the same name as the GPX file followed by a number: `mytrack1.jpg`, `mytrack2.jpg` or `mytrack(1).JPG`, `mytrack(2).JPG`. The EXIF title of a photo is shown as its caption.

With SIG-Plus, put the photos in a folder named like the GPX file, inside the photo folder: for `mytrack.gpx`, the folder `mytrack/`. Another folder can be set with `sigplus_folder=`.

## Licence

- GPX-TrackMap: © 2026 [perlimpinpin.fr](https://www.perlimpinpin.fr), GNU/GPL v2 or later.
- [Leaflet](https://leafletjs.com): BSD-2-Clause.
- Waypoint icons: public domain.
- Map backgrounds (OpenStreetMap, OpenTopoMap, IGN, BKG TopPlusOpen, ESRI...) are provided by third-party servers, each with its own licence and terms of use: keep their attribution visible.

Details in `LICENSE.txt`.

## Links

- Website and examples:  https://www.perlimpinpin.fr/software/gpx-trackmap
- Release notes: [CHANGELOG.md](CHANGELOG.md)
- Support: contact@perlimpinpin.fr
