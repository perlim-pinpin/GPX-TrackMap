/**
 * GPX-TrackMap : moteur d'affichage des traces GPX sur une carte Leaflet.
 * Code original du plugin (licence GNU/GPL v2 ou ultérieure), écrit pour GPX-TrackMap ; il utilise la bibliothèque Leaflet (licence BSD-2).
 *
 * Chaque carte est une division « .gpxtm-map » dont les réglages sont des attributs data-*.
 * Après la lecture des fichiers GPX, l'événement « gpxtm:tracks » est envoyé sur la division (voir les modèles).
 */
(function (global) {
	'use strict';

	var L = global.L;
	if (!L) { return; }
	var JS_VERSION = '2.14.2';

	// La configuration (langue, textes) est écrite dans la page après le chargement du script : relue au démarrage
	var CFG = {}, T = {};
	function loadCfg() { CFG = global.GPXTM_CONFIG || {}; T = CFG.t || {}; }
	loadCfg();

	// ---------------------------------------------------------------------------------------------
	// Outils
	// ---------------------------------------------------------------------------------------------

	function tr(key, fallback) { return T[key] !== undefined ? T[key] : (fallback !== undefined ? fallback : key); }
	function esc(s) { return String(s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
	function num(v, d) { var n = parseFloat(v); return isFinite(n) ? n : d; }
	function bool(v, d) {
		if (v === undefined || v === null || v === '') { return d; }
		v = String(v).toLowerCase();
		return v === 'true' || v === '1' || v === 'yes' || v === 'oui' || v === 'on';
	}
	function rad(d) { return d * Math.PI / 180; }

	// Distance en km entre deux points (formule de haversine)
	function haversine(a, b) {
		var dLat = rad(b.lat - a.lat), dLon = rad(b.lon - a.lon);
		var h = Math.sin(dLat / 2) * Math.sin(dLat / 2) + Math.cos(rad(a.lat)) * Math.cos(rad(b.lat)) * Math.sin(dLon / 2) * Math.sin(dLon / 2);
		return 12742 * Math.asin(Math.min(1, Math.sqrt(h)));
	}

	// Durée « 1 h 05 min 12 s » à partir de secondes (les secondes sont toujours affichées)
	function fmtDur(sec) {
		sec = Math.round(sec);
		var h = Math.floor(sec / 3600), m = Math.floor((sec % 3600) / 60), s = sec % 60;
		var ss = (s < 10 ? '0' : '') + s + ' s';
		if (h > 0) { return h + ' h ' + (m < 10 ? '0' : '') + m + ' min ' + ss; }
		if (m > 0) { return m + ' min ' + ss; }
		return s + ' s';
	}
	// Date et heure avec les secondes
	function fmtDate(ms) {
		try { return new Date(ms).toLocaleString(CFG.lang || undefined, { dateStyle: 'medium', timeStyle: 'medium' }); } catch (e) { return new Date(ms).toISOString(); }
	}
	// Allure « 12:18 min/km » (minutes et secondes) à partir d'une vitesse en km/h
	function fmtPace(kmh) {
		var sec = Math.round(3600 / kmh), m = Math.floor(sec / 60), s = sec % 60;
		return m + ':' + (s < 10 ? '0' : '') + s + ' min/km';
	}
	function fmtNum(v, d) { return Number(v).toLocaleString(CFG.lang || undefined, { maximumFractionDigits: d, minimumFractionDigits: 0 }); }

	// Échelle de couleurs bleu -> vert -> rouge (valeur de 0 à 1), la même que l'aperçu de l'administration
	function scaleColor(t) {
		t = Math.max(0, Math.min(1, t));
		function g(pos) { var x = (t - pos) * 3; return Math.min(255, Math.round(255 * Math.exp(-x * x))); }
		return 'rgb(' + g(0.75) + ',' + g(0.5) + ',' + g(0.25) + ')';
	}

	// ---------------------------------------------------------------------------------------------
	// Lecture d'un fichier GPX
	// ---------------------------------------------------------------------------------------------

	function childText(node, name) {
		var list = node.getElementsByTagNameNS('*', name);
		for (var i = 0; i < list.length; i++) { if (list[i].parentNode === node) { return (list[i].textContent || '').trim(); } }
		return '';
	}
	function extValue(node, name) {
		var list = node.getElementsByTagNameNS('*', name);
		if (!list.length) { return NaN; }
		return parseFloat(list[0].textContent);
	}

	function readPoint(node, withExt) {
		var p = { lat: parseFloat(node.getAttribute('lat')), lon: parseFloat(node.getAttribute('lon')) };
		if (!isFinite(p.lat) || !isFinite(p.lon)) { return null; }
		var ele = childText(node, 'ele');
		if (ele !== '' && isFinite(parseFloat(ele))) { p.ele = parseFloat(ele); }
		var time = childText(node, 'time');
		if (time) { var ms = Date.parse(time); if (isFinite(ms)) { p.time = ms; } }
		if (withExt) {
			var hr = extValue(node, 'hr'), cad = extValue(node, 'cad'), at = extValue(node, 'atemp');
			if (isFinite(hr)) { p.hr = hr; }
			if (isFinite(cad)) { p.cad = cad; }
			if (isFinite(at)) { p.atemp = at; }
		}
		return p;
	}

	// Point de trace ou de route qui porte un nom, un commentaire, une description ou un symbole (export CompeGPS) : c'est un waypoint
	function pointAsWaypoint(node, p) {
		var name = childText(node, 'name'), cmt = childText(node, 'cmt'), desc = childText(node, 'desc'), sym = childText(node, 'sym');
		if (!name && !cmt && !desc && !sym) { return null; }
		return { lat: p.lat, lon: p.lon, ele: p.ele, time: p.time, name: name, cmt: cmt, desc: desc, sym: sym, type: childText(node, 'type') };
	}

	function parseGpx(text, file) {
		var doc = new DOMParser().parseFromString(text, 'application/xml');
		if (doc.getElementsByTagName('parsererror').length) { return null; }
		var out = { tracks: [], routes: [], waypoints: [] }, inner = [];

		var trks = doc.getElementsByTagNameNS('*', 'trk');
		for (var i = 0; i < trks.length; i++) {
			var segs = trks[i].getElementsByTagNameNS('*', 'trkseg'), pts = [], segStarts = [];
			for (var s = 0; s < segs.length; s++) {
				var nodes = segs[s].getElementsByTagNameNS('*', 'trkpt');
				segStarts.push(pts.length);
				for (var k = 0; k < nodes.length; k++) { var p = readPoint(nodes[k], true); if (p) { pts.push(p); var tw = pointAsWaypoint(nodes[k], p); if (tw) { inner.push(tw); } } }
			}
			if (pts.length > 1) {
				out.tracks.push({ name: childText(trks[i], 'name'), cmt: childText(trks[i], 'cmt'), desc: childText(trks[i], 'desc'), pts: pts, file: file });
			}
		}
		var rtes = doc.getElementsByTagNameNS('*', 'rte');
		for (var r = 0; r < rtes.length; r++) {
			var rn = rtes[r].getElementsByTagNameNS('*', 'rtept'), rp = [];
			for (var q = 0; q < rn.length; q++) { var pp = readPoint(rn[q], false); if (pp) { rp.push(pp); var rw = pointAsWaypoint(rn[q], pp); if (rw) { inner.push(rw); } } }
			if (rp.length > 1) { out.routes.push({ name: childText(rtes[r], 'name'), cmt: childText(rtes[r], 'cmt'), desc: childText(rtes[r], 'desc'), pts: rp, file: file }); }
		}
		var wpts = doc.getElementsByTagNameNS('*', 'wpt');
		for (var w = 0; w < wpts.length; w++) {
			var wp = readPoint(wpts[w], false);
			if (wp) { wp.name = childText(wpts[w], 'name'); wp.cmt = childText(wpts[w], 'cmt'); wp.desc = childText(wpts[w], 'desc'); wp.sym = childText(wpts[w], 'sym'); wp.type = childText(wpts[w], 'type'); out.waypoints.push(wp); }
		}
		// waypoints cachés dans la trace ou la route : ajoutés sauf s'ils figurent déjà dans les <wpt> (même position et même nom)
		inner.forEach(function (iw) {
			var dup = out.waypoints.some(function (w) { return Math.abs(w.lat - iw.lat) < 0.00001 && Math.abs(w.lon - iw.lon) < 0.00001 && w.name === iw.name; });
			if (!dup) { out.waypoints.push(iw); }
		});
		return out;
	}

	// ---------------------------------------------------------------------------------------------
	// Calculs sur une trace : distance, altitude lissée, dénivelé, pente, vitesse, durées
	// ---------------------------------------------------------------------------------------------

	// ---------------------------------------------------------------------------------------------
	// Correction facultative des altitudes (avant tout calcul : graphiques, dénivelé, pentes)
	// ---------------------------------------------------------------------------------------------

	// Distances cumulées en km (tableau parallèle aux points)
	function cumulDist(pts) {
		var x = [0], i;
		for (i = 1; i < pts.length; i++) { x.push(x[i - 1] + haversine(pts[i - 1], pts[i])); }
		return x;
	}

	// Option « fermeture de boucle » : si l'arrivée est à moins de 150 m du départ, la dérive de l'altimètre
	// (différence d'altitude entre l'arrivée et le départ) est retirée progressivement le long de la trace
	function loopCorrection(track) {
		var pts = track.pts, n = pts.length, i;
		var withEle = pts.filter(function (p) { return p.ele !== undefined; }).length;
		if (n < 10 || withEle < n * 0.5 || haversine(pts[0], pts[n - 1]) > 0.15) { return false; }
		var x = cumulDist(pts), total = x[n - 1];
		if (!(total > 0)) { return false; }
		function mean(from, to) {
			var sum = 0, c = 0, k;
			for (k = from; k < to; k++) { if (pts[k].ele !== undefined) { sum += pts[k].ele; c++; } }
			return c ? sum / c : NaN;
		}
		var drift = mean(n - 5, n) - mean(0, 5);
		if (!isFinite(drift) || Math.abs(drift) < 0.5) { return false; }
		for (i = 0; i < n; i++) { if (pts[i].ele !== undefined) { pts[i].ele = Math.round((pts[i].ele - drift * x[i] / total) * 10) / 10; } }
		track.eleCorrection = 'loop';
		return true;
	}

	// Chemin du fichier d'altitudes (relatif au dossier racine des fichiers GPX) pour un fichier appelé « 2026/fichier.gpx » :
	// « ign/2026/fichier.gpx.ign.json » ; même règle que Helper/Elevation.php
	function ignPath(call) {
		var parts = String(call).replace(/\\/g, '/').split('/').filter(function (p) { return p !== '' && p !== '.' && p !== '..'; });
		return 'ign/' + (parts.length ? parts.join('/') : 'trace.gpx') + '.ign.json';
	}

	// Option « altitudes du terrain » : les altitudes de l'IGN ont été demandées une seule fois par le serveur et rangées dans
	// un dossier « ign » du dossier racine des fichiers GPX (« ign/2026/fichier.gpx.ign.json ») ; on les relit ici (aucune requête vers l'IGN depuis le navigateur).
	// Une altitude par point, dans l'ordre des traces du fichier. Renvoie une promesse : true si elles ont été appliquées.
	function terrainCorrection(g, url) {
		return fetch(url, { cache: 'no-cache' }).then(function (r) { if (!r.ok) { throw new Error(r.status); } return r.json(); }).then(function (data) {
			var list = data && data.tracks;
			if (!list || list.length !== g.tracks.length) { return false; }
			var i, k;
			for (i = 0; i < g.tracks.length; i++) { if (!list[i] || list[i].length !== g.tracks[i].pts.length) { return false; } }
			for (i = 0; i < g.tracks.length; i++) {
				for (k = 0; k < g.tracks[i].pts.length; k++) { g.tracks[i].pts[k].ele = list[i][k]; }
				g.tracks[i].eleCorrection = 'ign';
			}
			return true;
		}).catch(function () { return false; });
	}

	// Applique les corrections demandées à toutes les traces ; si les altitudes du terrain sont absentes ou ne correspondent pas
	// au fichier, la fermeture de boucle (si demandée) la remplace
	function correctElevations(results, o) {
		if ((!o.eleLoop && !o.eleIgn) || !o.tracks) { return results; }
		var tasks = [];
		results.forEach(function (g, gi) {
			if (!g) { return; }
			var url = o.base + ignPath(o.files[gi]).split('/').map(encodeURIComponent).join('/');
			var job = o.eleIgn ? terrainCorrection(g, url) : Promise.resolve(false);
			tasks.push(job.then(function (done) { if (!done && o.eleLoop) { g.tracks.forEach(loopCorrection); } }));
		});
		return Promise.all(tasks).then(function () { return results; });
	}

	function computeTrack(track, minSpeed) {
		if (minSpeed === undefined) { minSpeed = 1.8; }
		var pts = track.pts, n = pts.length, i, j;

		// Distance cumulée (km)
		pts[0].x = 0;
		for (i = 1; i < n; i++) { pts[i].x = pts[i - 1].x + haversine(pts[i - 1], pts[i]); }

		var hasEle = pts.filter(function (p) { return p.ele !== undefined; }).length > n * 0.5;
		var hasTime = pts.filter(function (p) { return p.time !== undefined; }).length > n * 0.5;
		var st = { dist: pts[n - 1].x, gain: 0, loss: 0 };

		// Altitude lissée sur 5 points, puis dénivelé avec un seuil de 3 m (évite de compter le bruit du GPS)
		if (hasEle) {
			var last = 0;
			for (i = 0; i < n; i++) { if (pts[i].ele === undefined) { pts[i].ele = last; } last = pts[i].ele; }
			for (i = 0; i < n; i++) {
				var sum = 0, c = 0;
				for (j = Math.max(0, i - 2); j <= Math.min(n - 1, i + 2); j++) { sum += pts[j].ele; c++; }
				pts[i].h = sum / c;
			}
			var ref = pts[0].h;
			st.hmin = Infinity; st.hmax = -Infinity;
			for (i = 0; i < n; i++) {
				var h = pts[i].h;
				if (h < st.hmin) { st.hmin = h; }
				if (h > st.hmax) { st.hmax = h; }
				if (h - ref >= 3) { st.gain += h - ref; ref = h; } else if (ref - h >= 3) { st.loss += ref - h; ref = h; }
				pts[i].g = st.gain; pts[i].l = st.loss;
			}
			// Pente en %, calculée sur au moins 40 m
			st.smin = Infinity; st.smax = -Infinity;
			for (i = 0; i < n; i++) {
				var a = i, b = i;
				while (a > 0 && pts[i].x - pts[a].x < 0.02) { a--; }
				while (b < n - 1 && pts[b].x - pts[i].x < 0.02) { b++; }
				var dx = (pts[b].x - pts[a].x) * 1000;
				if (dx >= 10) {
					var s = Math.max(-60, Math.min(60, (pts[b].h - pts[a].h) / dx * 100));
					pts[i].s = s;
					if (s < st.smin) { st.smin = s; }
					if (s > st.smax) { st.smax = s; }
				}
			}
			// Pente moyenne en montée et en descente (%) : dénivelé / distance des passages qui montent (pente >= 1 %)
			// ou qui descendent (pente <= -1 %) ; les passages plats ne comptent pas
			var upX = 0, upH = 0, downX = 0, downH = 0;
			for (i = 1; i < n; i++) {
				var ps = pts[i].s, sx = (pts[i].x - pts[i - 1].x) * 1000, sh = pts[i].h - pts[i - 1].h;
				if (ps === undefined || sx <= 0) { continue; }
				if (ps >= 1 && sh > 0) { upX += sx; upH += sh; } else if (ps <= -1 && sh < 0) { downX += sx; downH += sh; }
			}
			if (upX >= 50) { st.savgUp = upH / upX * 100; }
			if (downX >= 50) { st.savgDown = downH / downX * 100; }
		}

		// Vitesse (km/h) sur au moins 20 m et 5 s, durée totale et durée en mouvement
		if (hasTime) {
			var t0 = null, t1 = null;
			for (i = 0; i < n; i++) { if (pts[i].time !== undefined) { if (t0 === null) { t0 = pts[i].time; } t1 = pts[i].time; } }
			st.t0 = t0;
			st.dur = (t1 - t0) / 1000;
			st.vmax = 0;
			for (i = 0; i < n; i++) {
				if (pts[i].time === undefined) { continue; }
				var a2 = i, b2 = i;
				while (a2 > 0 && (pts[i].x - pts[a2].x < 0.02 || pts[i].time - pts[a2].time < 5000)) { a2--; }
				while (b2 < n - 1 && (pts[b2].x - pts[i].x < 0.02 || pts[b2].time - pts[i].time < 5000)) { b2++; }
				var dt = (pts[b2].time - pts[a2].time) / 3600000;
				if (dt > 0 && isFinite(dt)) {
					var v = (pts[b2].x - pts[a2].x) / dt;
					if (v >= 0 && v < 150) { pts[i].v = v; }
				}
			}
			var mov = 0;
			for (i = 1; i < n; i++) {
				if (pts[i].time === undefined || pts[i - 1].time === undefined) { continue; }
				var d = (pts[i].time - pts[i - 1].time) / 1000;
				if (d > 0 && (pts[i].x - pts[i - 1].x) * 3600 / d >= minSpeed) { mov += d; }
			}
			st.durMoving = mov;
			if (st.dur > 0) { st.vavg = st.dist / (st.dur / 3600); }
			if (mov > 0) { st.vavgMoving = st.dist / (mov / 3600); }
		}

		// Pouls, cadence et température : moyennes
		['hr', 'cad', 'atemp'].forEach(function (k) {
			var vals = pts.filter(function (p) { return p[k] !== undefined; }).map(function (p) { return p[k]; });
			if (vals.length) { st[k + 'Avg'] = vals.reduce(function (x, y) { return x + y; }, 0) / vals.length; }
		});

		track.stats = st;
		track.has = { h: hasEle, s: hasEle, v: hasTime, hr: st.hrAvg !== undefined, cad: st.cadAvg !== undefined, atemp: st.atempAvg !== undefined };
		return track;
	}

	// ---------------------------------------------------------------------------------------------
	// Fonds de carte
	// ---------------------------------------------------------------------------------------------

	var OSM_ATTR = '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a>';
	function ign(layer, fmt) {
		return 'https://data.geopf.fr/wmts?SERVICE=WMTS&REQUEST=GetTile&VERSION=1.0.0&LAYER=' + layer + '&STYLE=normal&FORMAT=' + fmt + '&TILEMATRIXSET=PM&TILEMATRIX={z}&TILEROW={y}&TILECOL={x}';
	}
	var PROVIDERS = {
		osm: { label: 'OpenStreetMap', url: 'https://tile.openstreetmap.org/{z}/{x}/{y}.png', o: { maxZoom: 19, attribution: OSM_ATTR } },
		osmde: { label: 'OSM Deutschland', url: 'https://tile.openstreetmap.de/{z}/{x}/{y}.png', o: { maxZoom: 19, attribution: OSM_ATTR } },
		opentopo: { label: 'OpenTopoMap', url: 'https://{s}.tile.opentopomap.org/{z}/{x}/{y}.png', o: { maxZoom: 17, subdomains: 'abc', attribution: OSM_ATTR + ', SRTM | &copy; <a href="https://opentopomap.org" target="_blank" rel="noopener">OpenTopoMap</a> (CC-BY-SA)' } },
		topplusopen: { label: 'TopPlusOpen', url: 'https://sgx.geodatenzentrum.de/wmts_topplus_open/tile/1.0.0/web/default/WEBMERCATOR/{z}/{y}/{x}.png', o: { maxZoom: 18, attribution: '&copy; <a href="https://www.bkg.bund.de" target="_blank" rel="noopener">BKG</a> (dl-de/by-2-0)' } },
		satellit: { label: 'Satellite (Esri)', url: 'https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', o: { maxZoom: 19, attribution: 'Tiles &copy; <a href="https://www.esri.com" target="_blank" rel="noopener">Esri</a> &mdash; Source: Esri, Maxar, Earthstar Geographics' } },
		ignsatellite: { label: 'IGN Satellite', url: ign('ORTHOIMAGERY.ORTHOPHOTOS', 'image/jpeg'), o: { maxZoom: 19, attribution: '&copy; IGN / Geoplateforme' } },
		ignplan: { label: 'IGN Plan', url: ign('GEOGRAPHICALGRIDSYSTEMS.PLANIGNV2', 'image/png'), o: { maxZoom: 19, attribution: '&copy; IGN / Geoplateforme' } },
		nomap: { label: '—', url: null, o: {} }
	};
	var OVERLAYS = {
		opensea: { label: 'OpenSeaMap', url: 'https://tiles.openseamap.org/seamark/{z}/{x}/{y}.png', o: { maxZoom: 18, attribution: '&copy; <a href="https://www.openseamap.org" target="_blank" rel="noopener">OpenSeaMap</a> contributors' } },
		hiking: { label: 'Waymarked Trails (hiking)', url: 'https://tile.waymarkedtrails.org/hiking/{z}/{x}/{y}.png', o: { maxZoom: 18, attribution: '&copy; <a href="https://waymarkedtrails.org" target="_blank" rel="noopener">Waymarked Trails</a> (CC-BY-SA)' } },
		cycling: { label: 'Waymarked Trails (cycling)', url: 'https://tile.waymarkedtrails.org/cycling/{z}/{x}/{y}.png', o: { maxZoom: 18, attribution: '&copy; <a href="https://waymarkedtrails.org" target="_blank" rel="noopener">Waymarked Trails</a> (CC-BY-SA)' } }
	};
	function layerFor(def) { return def.url ? L.tileLayer(def.url, def.o) : L.layerGroup(); }

	// ---------------------------------------------------------------------------------------------
	// Accord du visiteur avant le chargement des cartes (licences des fonds de carte)
	// ---------------------------------------------------------------------------------------------

	var consent = null;
	function consentOk() {
		if (consent !== null) { return consent; }
		if (!CFG.consent || global.location.protocol === 'file:') { consent = true; return true; }
		try { if (global.localStorage && global.localStorage.getItem('GPXTM_OK')) { consent = true; return true; } } catch (e) { /* stockage bloqué */ }
		consent = !!global.confirm(tr('consentQ'));
		if (consent) { try { global.localStorage.setItem('GPXTM_OK', '1'); } catch (e) { /* mémorisation impossible */ } }
		return consent;
	}

	// ---------------------------------------------------------------------------------------------
	// Carte
	// ---------------------------------------------------------------------------------------------

	function options(el) {
		var d = el.dataset, o = {};
		o.files = (d.files || '').split(',').filter(Boolean);
		o.base = d.gpxpath || '';
		o.imgBase = d.imgpath || '';
		o.style = (d.style || 'osm').toLowerCase().replace(/[^a-z]/g, '');
		o.maplist = d.maplist ? d.maplist.split(',').map(function (s) { return s.trim().toLowerCase(); }) : null;
		o.tcols = (d.tcols || '#ff0000,#00ff00,#0000ff,#eeee00,#ff00ff,#00ffff,#000000').split(',');
		o.twidth = num(d.twidth, 3);
		o.topac = num(d.topac, 0.8);
		o.trcolmod = (d.trcolmod || '').toLowerCase();
		o.trcolgraph = bool(d.trcolgraph, false);
		// Lissage des courbes des graphiques (0 = aucun, 10 = maximum) : altitude, pente, vitesse
		o.smooth = { h: Math.max(0, Math.min(10, Math.round(num(d.smoothele, 0)))), s: Math.max(0, Math.min(10, Math.round(num(d.smoothslope, 0)))), v: Math.max(0, Math.min(10, Math.round(num(d.smoothspeed, 0)))) };
		var gi = (d.gintensity || '').toLowerCase();
		o.gint = ['h', 's', 'v'].indexOf(gi) !== -1 ? gi : (gi && ['false', '0', 'off', 'no', 'non'].indexOf(gi) === -1 ? 'own' : '');
		o.pick = (d.trackwpt || 'off').toLowerCase();
		o.pickname = (d.trackwptname || '').toLowerCase().trim();
		o.rcols = (d.rcols || '#0000ff').split(',');
		o.rwidth = num(d.rwidth, 2);
		o.ropac = num(d.ropac, 0.7);
		o.tracks = bool(d.gpxtracks, true);
		o.routes = bool(d.gpxroutes, true);
		o.wpts = bool(d.gpxwaypoints, true);
		o.scrollzoom = bool(d.scrollzoom, true);
		o.layerctl = bool(d.layercontrol, true);
		o.fullscreen = bool(d.fullscreenbutton, true);
		o.locate = bool(d.locatebutton, false);
		o.recenter = bool(d.recenter, true);
		o.arrow = bool(d.arrowtrack, false);
		o.minspeed = Math.max(0, num(d.minspeed, 1.8));
		o.arrowspace = Math.max(60, Math.min(1000, parseFloat(d.arrowspace) || 220));
		o.arrowcol = d.arrowtrackcol || '';
		o.arrowsym = d.arrowsymbol || '➤';
		o.legend = bool(d.legend, true);
		o.legendTrk = bool(d.legend_trk, true);
		o.legendRte = bool(d.legend_rte, true);
		o.legendWpt = bool(d.legend_wpt, true);
		o.legendInfo = bool(d.legend_info, false);
		o.legendBas = bool(d.legend_bas, false);
		o.start = bool(d.shtrstart, true);
		o.finish = bool(d.shtrfinish, true);
		o.trackover = bool(d.trackover, true);
		o.trackclick = bool(d.trackclick, true);
		o.center = d.center ? d.center.split(',').map(parseFloat) : null;
		o.thumb = num(d.thumbsize, 200);
		o.eleLoop = bool(d.eleloop, false);
		o.eleIgn = bool(d.eleign, false);
		o.defaulticon = (d.defaulticon || '').toLowerCase();
		o.sw = {};
		Object.keys(d).forEach(function (k) { if (k.indexOf('shtr') === 0 || k.indexOf('shwp') === 0) { o.sw[k] = bool(d[k], false); } });
		return o;
	}

	// Ligne « libellé : valeur » des informations d'un point de trace (bulle au clic)
	function pointInfo(trk, p, o) {
		var sw = o.sw, st = trk.stats, rows = [];
		function row(label, val) { rows.push('<tr><td>' + esc(label) + '</td><td>' + esc(val) + '</td></tr>'); }
		var head = '';
		if (sw.shtrname && trk.name) { head += '<strong>' + esc(trk.name) + '</strong><br>'; }
		if (sw.shtrcmt && trk.cmt) { head += esc(trk.cmt) + '<br>'; }
		if (sw.shtrdesc && trk.desc) { head += esc(trk.desc) + '<br>'; }
		if (sw.shtrx) { row(tr('dist'), fmtNum(p.x, 2) + ' km'); }
		if (sw.shtrh && p.h !== undefined) { row(tr('alt'), Math.round(p.h) + ' m'); }
		if (sw.shtrt && p.time !== undefined) { row(tr('time'), fmtDate(p.time)); }
		if (sw.shtrtwob && p.time !== undefined && st.t0 !== undefined) { row(tr('elapsed'), fmtDur((p.time - st.t0) / 1000)); }
		if (sw.shtrrr && st.gain !== undefined) {
			// Dénivelé cumulé depuis le départ jusqu'au point cliqué 
			var g = p.g !== undefined ? p.g : st.gain, l = p.l !== undefined ? p.l : st.loss;
			row(tr('gainpos', 'Dénivelé positif cumulé'), '+' + Math.round(g) + ' m' + (Math.round(st.gain) !== Math.round(g) ? ' / ' + Math.round(st.gain) + ' m' : ''));
			row(tr('lossneg', 'Dénivelé négatif cumulé'), '-' + Math.round(l) + ' m' + (Math.round(st.loss) !== Math.round(l) ? ' / ' + Math.round(st.loss) + ' m' : ''));
		}
		if (sw.shtrsavg && st.savgUp !== undefined) { row(tr('slopeup'), '+' + fmtNum(st.savgUp, 1) + ' %'); }
		if (sw.shtrsavg && st.savgDown !== undefined) { row(tr('slopedown'), fmtNum(st.savgDown, 1) + ' %'); }
		if (sw.shtrs && p.s !== undefined) { row(tr('slope'), fmtNum(p.s, 1) + ' %'); }
		if (sw.shtrv && p.v !== undefined) { row(tr('speed'), fmtNum(p.v, 1) + ' km/h'); }
		if (sw.shtrpace && p.v > 0.3) { row(tr('pace'), fmtPace(p.v)); }
		if (sw.shtrhr && p.hr !== undefined) { row(tr('hr'), Math.round(p.hr) + ' bpm'); }
		if (sw.shtrcad && p.cad !== undefined) { row(tr('cad'), Math.round(p.cad) + ' rpm'); }
		if (sw.shtratemp && p.atemp !== undefined) { row(tr('temp'), Math.round(p.atemp) + ' °C'); }
		if (sw.shtrlatlon) { row(tr('coord'), p.lat.toFixed(5) + ', ' + p.lon.toFixed(5)); }
		if (sw.shtrtges && st.dur !== undefined) { row(tr('dur'), fmtDur(st.dur)); }
		if (sw.shtrtgeswob && st.durMoving !== undefined) { row(tr('moving'), fmtDur(st.durMoving)); }
		if (sw.shtrvmitt && st.vavg !== undefined) { row(tr('avgspeed'), fmtNum(st.vavg, 1) + ' km/h'); }
		if (sw.shtrvmittwob && st.vavgMoving !== undefined) { row(tr('avgspeedmov'), fmtNum(st.vavgMoving, 1) + ' km/h'); }
		if (sw.shtrvmittpace && st.vavg > 0) { row(tr('avgpace'), fmtPace(st.vavg)); }
		if (sw.shtrvmittpacewob && st.vavgMoving > 0) { row(tr('avgpacemov'), fmtPace(st.vavgMoving)); }
		return head + (rows.length ? '<table class="gpxtm-pop">' + rows.join('') + '</table>' : '');
	}

	function nearest(trk, latlng, map) {
		var best = null, bd = Infinity, pt = map.latLngToLayerPoint(latlng);
		trk.pts.forEach(function (p) {
			var q = map.latLngToLayerPoint([p.lat, p.lon]), d = (q.x - pt.x) * (q.x - pt.x) + (q.y - pt.y) * (q.y - pt.y);
			if (d < bd) { bd = d; best = p; }
		});
		return best;
	}

	function icon(cls, html) { return L.divIcon({ className: 'gpxtm-icon ' + cls, html: html || '', iconSize: [22, 22], iconAnchor: [11, 11], popupAnchor: [0, -10] }); }
	function pin(color) {
		return L.divIcon({ className: 'gpxtm-pin', html: '<svg viewBox="0 0 24 34" width="24" height="34"><path d="M12 1C6 1 1.5 5.5 1.5 11.2 1.5 19 12 33 12 33s10.5-14 10.5-21.8C22.5 5.5 18 1 12 1z" fill="' + color + '" stroke="#fff" stroke-width="1.5"/><circle cx="12" cy="11" r="4" fill="#fff"/></svg>', iconSize: [24, 34], iconAnchor: [12, 33], popupAnchor: [0, -30] });
	}

	// Icône d'un waypoint : nom d'icône, clé=valeur d'OpenStreetMap ou mot courant, trouvé dans la balise <sym> puis <type>, sinon icône par défaut
	function iconName(w, def) {
		var I = global.GPXTM_ICONS;
		if (!I) { return null; }
		var found = null;
		[w.sym, w.type, def].forEach(function (raw) {
			if (found || !raw) { return; }
			var k = String(raw).toLowerCase().trim(), u = k.replace(/[\s\-]+/g, '_');
			// symbole générique (« Waypoint » des exports CompeGPS, par exemple) : il ne doit pas l'emporter sur l'icône par défaut choisie
			if (def && raw !== def && /^(waypoint|waypoints|wpt|default|generic|symbol|marker)$/.test(k)) { return; }
			if (I.names.indexOf(u) !== -1) { found = u; return; }
			found = I.osm[k] || I.words[k] || I.osm[u] || I.words[u.replace(/_/g, ' ')] || null;
			if (!found && k.indexOf('=') !== -1) { found = I.words[k.split('=')[1].trim()] || null; }
		});
		return found;
	}
	function wptIcon(w, def) {
		var n = iconName(w, def), base = CFG.iconUrl;
		if (!n || !base) { return pin('#d9534f'); }
		return L.icon({ iconUrl: base + n + '.png', iconSize: [28, 28], iconAnchor: [14, 14], popupAnchor: [0, -14], tooltipAnchor: [14, 0], className: 'gpxtm-wpt' });
	}

	function fullscreenControl(map, el) {
		var Ctl = L.Control.extend({
			options: { position: 'topleft' },
			onAdd: function () {
				var box = L.DomUtil.create('div', 'leaflet-bar'), a = L.DomUtil.create('a', 'gpxtm-fs', box);
				a.href = '#'; a.setAttribute('role', 'button'); a.title = tr('fullscreen'); a.setAttribute('aria-label', tr('fullscreen'));
				a.innerHTML = '<svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true"><path d="M3 9V3h6M15 3h6v6M21 15v6h-6M9 21H3v-6" fill="none" stroke="currentColor" stroke-width="2"/></svg>';
				L.DomEvent.disableClickPropagation(box);
				L.DomEvent.on(a, 'click', function (e) {
					L.DomEvent.preventDefault(e);
					var wrap = el, on = wrap.classList.toggle('gpxtm-full');
					if (on && wrap.requestFullscreen) { wrap.requestFullscreen().catch(function () { /* mode plein écran CSS seulement */ }); }
					else if (!on && document.fullscreenElement && document.exitFullscreen) { document.exitFullscreen(); }
					setTimeout(function () { map.invalidateSize(); }, 150);
				});
				return box;
			}
		});
		document.addEventListener('fullscreenchange', function () {
			if (!document.fullscreenElement) { el.classList.remove('gpxtm-full'); }
			setTimeout(function () { map.invalidateSize(); }, 150);
		});
		new Ctl().addTo(map);
	}

	function buttonControl(map, pos, label, svg, onClick) {
		var Ctl = L.Control.extend({
			options: { position: pos },
			onAdd: function () {
				var box = L.DomUtil.create('div', 'leaflet-bar'), a = L.DomUtil.create('a', '', box);
				a.href = '#'; a.title = label; a.setAttribute('role', 'button'); a.setAttribute('aria-label', label); a.innerHTML = svg;
				L.DomEvent.disableClickPropagation(box);
				L.DomEvent.on(a, 'click', function (e) { L.DomEvent.preventDefault(e); onClick(); });
				return box;
			}
		});
		return new Ctl().addTo(map);
	}

	function build(el) {
		if (el._gpxtm) { return; }
		var o = options(el);
		// Version du plugin différente de celle de ce script (réservé aux administrateurs : l'attribut n'est écrit que pour eux)
		if (el.dataset.gpxtmver && el.dataset.gpxtmver !== JS_VERSION) {
			var warn = document.createElement('div');
			warn.className = 'alert alert-warning';
			warn.textContent = 'GPX-TrackMap : le script chargé par cette page est en version ' + JS_VERSION + ', le plugin installé est en version ' + el.dataset.gpxtmver + '. Videz le cache du navigateur (Ctrl+F5) et celui du site ou de l\u2019hébergeur.';
			el.parentNode.insertBefore(warn, el);
		}
		if (!o.files.length) { return; }
		if (!consentOk()) { el.innerHTML = '<p class="gpxtm-refused">' + esc(tr('consentNo')) + '</p>'; return; }

		var inst = { el: el, options: o, L: L, tracks: [], routes: [], waypoints: [] };
		el._gpxtm = inst;
		el.classList.add('gpxtm-ready');

		// Lecture de tous les fichiers GPX
		var jobs = o.files.map(function (f) {
			var url = o.base + f.split('/').map(encodeURIComponent).join('/');
			return fetch(url).then(function (r) { if (!r.ok) { throw new Error(r.status); } return r.text(); }).then(function (t) { return parseGpx(t, f); }).catch(function () { return null; });
		});

		Promise.all(jobs).then(function (results) { return correctElevations(results, o); }).then(function (results) {
			var ci = 0;
			results.forEach(function (g, gi) {
				if (!g) { return; }
				if (o.tracks) { g.tracks.forEach(function (t) { t.color = o.tcols[ci % o.tcols.length].trim(); ci++; computeTrack(t, o.minspeed); inst.tracks.push(t); }); }
				if (o.routes) { g.routes.forEach(function (r, i) { r.color = o.rcols[i % o.rcols.length].trim(); inst.routes.push(r); }); }
				if (o.wpts) { g.waypoints.forEach(function (w) { w.file = o.files[gi]; inst.waypoints.push(w); }); }
			});
			if (!inst.tracks.length && !inst.routes.length && !inst.waypoints.length) { el.innerHTML = '<p class="gpxtm-refused">' + esc(tr('nodata')) + '</p>'; return; }
			draw(inst);
		});
	}

	function draw(inst) {
		var el = inst.el, o = inst.options;
		el.innerHTML = '';
		var map = L.map(el, { scrollWheelZoom: o.scrollzoom, zoomSnap: 0.25, zoomControl: false });
		L.control.zoom({ zoomInTitle: tr('zoomIn', 'Zoom in'), zoomOutTitle: tr('zoomOut', 'Zoom out') }).addTo(map);
		inst.map = map;
		L.control.scale({ imperial: false }).addTo(map);

		// Fonds de carte et calques
		var styleName = o.style, base = PROVIDERS[styleName] ? styleName : 'osm', baseLayers = {}, overlays = {}, firstOverlay = OVERLAYS[styleName] ? styleName : null;
		var allowed = function (k) { return !o.maplist || o.maplist.indexOf(k) !== -1 || k === base; };
		Object.keys(PROVIDERS).forEach(function (k) { if (allowed(k)) { baseLayers[PROVIDERS[k].label === '—' ? tr('nomap') : PROVIDERS[k].label] = k; } });
		var made = {};
		Object.keys(baseLayers).forEach(function (label) { var k = baseLayers[label]; made[k] = layerFor(PROVIDERS[k]); baseLayers[label] = made[k]; });
		var ovMade = {};
		Object.keys(OVERLAYS).forEach(function (k) { if (allowed(k)) { ovMade[k] = layerFor(OVERLAYS[k]); overlays[OVERLAYS[k].label] = ovMade[k]; } });
		(made[base] || made.osm || layerFor(PROVIDERS.osm)).addTo(map);
		if (firstOverlay && ovMade[firstOverlay]) { ovMade[firstOverlay].addTo(map); }
		if (o.layerctl && (Object.keys(baseLayers).length > 1 || Object.keys(overlays).length)) { L.control.layers(baseLayers, overlays, { collapsed: true }).addTo(map); }

		// Traces
		var all = L.featureGroup().addTo(map), groups = { tracks: [], routes: [], wpts: L.layerGroup().addTo(map) };
		var scale = null, arrowSets = [], wptByFile = {};
		// Mode « un repère par trace » (variable Trackwpt) : seuls les repères sont visibles, un clic affiche la trace et ses graphiques
		var pickMode = ['start', 'finish', 'first', 'last', 'highest', 'name'].indexOf(o.pick) !== -1 && inst.tracks.length > 0;
		inst.pickMode = pickMode; inst.shown = null; inst.selected = -1;
		if (pickMode) { o.legendTrk = false; o.legendWpt = false; }
		if (o.trcolmod && ['h', 's', 'v', 'hr', 'cad', 'atemp'].indexOf(o.trcolmod) !== -1) {
			var mn = Infinity, mx = -Infinity;
			inst.tracks.forEach(function (t) { t.pts.forEach(function (p) { var v = p[o.trcolmod]; if (v !== undefined) { if (v < mn) { mn = v; } if (v > mx) { mx = v; } } }); });
			if (mn < mx) { scale = { key: o.trcolmod, min: mn, max: mx }; }
		}
		inst.scale = scale;

		inst.tracks.forEach(function (t, idx) {
			var layer = L.featureGroup(), latlngs = t.pts.map(function (p) { return [p.lat, p.lon]; }), lines = [];
			if (scale) {
				for (var i = 1; i < t.pts.length; i++) {
					var v = t.pts[i][scale.key], c = v === undefined ? t.color : scaleColor((v - scale.min) / (scale.max - scale.min));
					lines.push(L.polyline([latlngs[i - 1], latlngs[i]], { color: c, weight: o.twidth, opacity: o.topac, lineCap: 'butt' }));
				}
			} else {
				lines.push(L.polyline(latlngs, { color: t.color, weight: o.twidth, opacity: o.topac }));
			}
			lines.forEach(function (ln) {
				ln.addTo(layer);
				if (o.trackover && (t.name || t.file)) { ln.bindTooltip(esc(t.name || t.file), { sticky: true }); }
				if (o.trackclick) {
					ln.on('click', function (e) {
						var p = nearest(t, e.latlng, map);
						if (!p) { return; }
						var html = pointInfo(t, p, o);
						if (html) { L.popup().setLatLng([p.lat, p.lon]).setContent(html).openOn(map); }
					});
				}
			});
			if (o.start) { L.marker(latlngs[0], { icon: icon('gpxtm-start', ''), title: tr('start'), keyboard: false }).bindTooltip(esc(tr('start'))).addTo(layer); }
			if (o.finish) { L.marker(latlngs[latlngs.length - 1], { icon: icon('gpxtm-finish', ''), title: tr('finish'), keyboard: false }).bindTooltip(esc(tr('finish'))).addTo(layer); }
			if (!pickMode) { layer.addTo(all); }
			if (o.arrow) { arrowSets.push({ pts: latlngs, color: o.arrowcol || t.color, group: L.featureGroup().addTo(layer) }); }
			t.layer = layer;
			groups.tracks.push(layer);
		});

		inst.routes.forEach(function (r) {
			var rl = r.pts.map(function (p) { return [p.lat, p.lon]; });
			var layer = L.polyline(rl, { color: r.color, weight: o.rwidth, opacity: o.ropac, dashArray: '8 6' }).addTo(all);
			if (o.arrow) { arrowSets.push({ pts: rl, color: o.arrowcol || r.color, group: L.layerGroup().addTo(map) }); }
			if (r.name) { layer.bindTooltip(esc(r.name), { sticky: true }); }
			r.layer = layer;
			groups.routes.push(layer);
		});

		// Diagnostic (administrateurs seulement) : clics reçus par les icônes, fenêtres ouvertes, état des intitulés
		var diag = { clicks: 0, popups: 0, err: '', box: null, show: function () {
			if (!diag.box) { return; }
			var t = el.querySelectorAll('.gpxtm-wpt-lbl span'), st = '';
			if (t.length) { var r = t[0].getBoundingClientRect(), c = window.getComputedStyle(t[0]); st = ' ; 1er intitulé : ' + Math.round(r.width) + 'x' + Math.round(r.height) + ' px, display=' + c.display + ', visibility=' + c.visibility + ', opacity=' + c.opacity; }
			diag.box.textContent = diag.base + ' | Leaflet ' + L.version + ' ; intitulés dans la page : ' + t.length + st + ' ; clics sur icônes : ' + diag.clicks + ' ; fenêtres ouvertes : ' + diag.popups + (diag.err ? ' ; ERREUR : ' + diag.err : '');
		} };
		inst.waypoints.forEach(function (w) {
			var m = L.marker([w.lat, w.lon], { icon: wptIcon(w, o.defaulticon), keyboard: false });
			var sw = o.sw, html = '';
			if (sw.shwpname !== false && w.name) { html += '<strong>' + esc(w.name) + '</strong><br>'; }
			if (sw.shwpcmt && w.cmt) { html += esc(w.cmt) + '<br>'; }
			if (sw.shwpdesc && w.desc) { html += esc(w.desc) + '<br>'; }
			if (sw.shwptime && w.time !== undefined) { html += esc(fmtDate(w.time)) + '<br>'; }
			if (sw.shwplatlon) { html += w.lat.toFixed(5) + ', ' + w.lon.toFixed(5); }
			// intitulé du waypoint : nom, sinon commentaire, sinon description (les fichiers KML de Géoportail n'ont qu'une description)
			var label = w.name || w.cmt || w.desc;
			// sans option d'info choisie, un clic affiche quand même l'intitulé : l'icône est toujours cliquable
			if (!html && label && !sw.shwplabel) { html = '<strong>' + esc(label) + '</strong>'; }
			// aucun texte dans le fichier : un clic affiche au moins les coordonnées
			if (!html && !label) { html = '<em>' + w.lat.toFixed(5) + ', ' + w.lon.toFixed(5) + '</em>'; }
			if (html) { m.bindPopup(html); }
			m.on('click', function () { diag.clicks++; diag.show(); });
			var lab = null;
			if (sw.shwplabel && label) {
				// intitulé affiché en permanence, dessiné comme un marqueur (et non comme une info-bulle Leaflet, que certains thèmes masquent) ;
				// un clic sur l'icône le masque, un second clic le réaffiche
				try {
					lab = L.marker([w.lat, w.lon], { interactive: false, keyboard: false, zIndexOffset: 500,
						icon: L.divIcon({ className: 'gpxtm-wpt-lbl', iconSize: [0, 0], html: '<span style="position:absolute;left:16px;top:-11px;display:block;white-space:nowrap;max-width:240px;overflow:hidden;text-overflow:ellipsis;font:600 12px/1.3 sans-serif;color:#222;background:#fff;border:1px solid #888;border-radius:3px;padding:1px 6px;box-shadow:0 1px 3px rgba(0,0,0,.3);pointer-events:none;">' + esc(label) + '</span>' }) });
				} catch (e) { diag.err = String(e && e.message || e); }
			}
			else if (sw.shwptooltip && label) { m.bindTooltip(esc(label)); }
			var wgrp = pickMode ? (wptByFile[w.file] = wptByFile[w.file] || L.layerGroup()) : groups.wpts;
			wgrp.addLayer(m);
			if (lab) {
				wgrp.addLayer(lab);
				m.on('click', function () { if (wgrp.hasLayer(lab)) { wgrp.removeLayer(lab); } else { wgrp.addLayer(lab); } diag.show(); });
			}
		});

		// Administrateurs : résumé des waypoints lus (aide au diagnostic quand rien ne s'affiche)
		if (el.dataset.gpxtmver && inst.waypoints.length) {
			var withText = inst.waypoints.filter(function (w) { return w.name || w.cmt || w.desc; }).length;
			var first = inst.waypoints[0];
			var info = document.createElement('div');
			info.className = 'alert alert-info';
			info.textContent = 'GPX-TrackMap (visible des administrateurs) : ' + inst.waypoints.length + ' waypoint(s) lus, ' + withText + ' avec un texte ; Shwplabel=' + (o.sw.shwplabel ? 'oui' : 'non') +
				' ; premier : nom « ' + (first.name || '') + ' », commentaire « ' + (first.cmt || '') + ' », description « ' + (first.desc || '') + ' », symbole « ' + (first.sym || '') + ' ».';
			el.parentNode.insertBefore(info, el);
			diag.box = info; diag.base = info.textContent;
			map.on('popupopen', function () { diag.popups++; diag.show(); });
			setTimeout(diag.show, 1000);
		}

		// Photos géolocalisées (liens <a data-geo="lat:..,lon:..">).
		// Les photos trop proches pour être distinguées à l'échelle actuelle sont regroupées sous une seule icône
		// (avec le nombre de photos) ; la fenêtre affiche toutes leurs vignettes. Le regroupement se refait à chaque zoom.
		var imgBox = document.getElementById(el.id + '_img');
		if (imgBox) {
			var photos = [];
			Array.prototype.forEach.call(imgBox.querySelectorAll('a[data-geo]'), function (a) {
				var m = /lat:\s*(-?[\d.]+)\s*,\s*lon:\s*(-?[\d.]+)/.exec(a.getAttribute('data-geo') || '');
				if (!m) { return; }
				photos.push({ lat: parseFloat(m[1]), lon: parseFloat(m[2]), src: a.href, cap: a.textContent || '' });
			});
			if (photos.length) {
				var camera = '<svg viewBox="0 0 24 24" width="14" height="14" aria-hidden="true"><path fill="#fff" d="M9 4 7.2 6H4a2 2 0 0 0-2 2v10a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V8a2 2 0 0 0-2-2h-3.2L15 4zm3 5a4 4 0 1 1 0 8 4 4 0 0 1 0-8z"/></svg>';
				var photoLayer = L.layerGroup().addTo(groups.wpts);
				var drawPhotos = function () {
					// La carte n'a pas encore de position : le tracé sera fait à son affichage (événement « load »)
					if (!map._loaded) { return; }
					photoLayer.clearLayers();
					var clusters = [];
					photos.forEach(function (ph) {
						var pt = map.latLngToLayerPoint([ph.lat, ph.lon]);
						for (var k = 0; k < clusters.length; k++) {
							var c = clusters[k];
							if (Math.abs(c.pt.x - pt.x) < 26 && Math.abs(c.pt.y - pt.y) < 26) { c.items.push(ph); return; }
						}
						clusters.push({ pt: pt, items: [ph] });
					});
					clusters.forEach(function (c) {
						var n = c.items.length, lat = 0, lon = 0, html = '';
						c.items.forEach(function (ph) { lat += ph.lat; lon += ph.lon; });
						lat /= n; lon /= n;
						if (n === 1) {
							var ph = c.items[0];
							html = '<a href="' + esc(ph.src) + '" class="gpxtm-zoom"><img src="' + esc(ph.src) + '" alt="' + esc(ph.cap) + '" style="max-width:' + o.thumb + 'px;height:auto;display:block"></a>' + (ph.cap ? '<div>' + esc(ph.cap) + '</div>' : '');
						} else {
							html = '<div style="display:flex;flex-wrap:wrap;gap:4px;max-width:' + Math.min(320, n * 84) + 'px">';
							c.items.forEach(function (ph) {
								html += '<a href="' + esc(ph.src) + '" class="gpxtm-zoom" title="' + esc(ph.cap) + '"><img src="' + esc(ph.src) + '" alt="' + esc(ph.cap) + '" loading="lazy" style="width:80px;height:60px;object-fit:cover;display:block"></a>';
							});
							html += '</div>';
						}
						var inner = n === 1 ? camera : '<b style="color:#fff;font:bold 12px/1 Arial,sans-serif">' + n + '</b>';
						L.marker([lat, lon], { icon: icon('gpxtm-photo', inner) }).bindPopup(html, { minWidth: n === 1 ? 120 : 90 }).addTo(photoLayer);
					});
				};
				map.whenReady(drawPhotos);
				map.on('zoomend', drawPhotos);
			}
		}

		// Repères : un par trace, au point choisi par Trackwpt (waypoint du fichier ou point de la trace)
		var pickMarkers = [];
		function chosenPoint(t) {
			var ws = inst.waypoints.filter(function (w) { return w.file === t.file; }), w = null, p = null;
			if (o.pick === 'first') { w = ws[0]; }
			else if (o.pick === 'last') { w = ws[ws.length - 1]; }
			else if (o.pick === 'name') {
				if (o.pickname) { w = ws.filter(function (x) { return (x.name || '').toLowerCase().indexOf(o.pickname) !== -1; })[0]; }
				if (!w) { w = ws[0]; }
			}
			if (w) { return { lat: w.lat, lon: w.lon, wpt: w }; }
			if (o.pick === 'finish') { p = t.pts[t.pts.length - 1]; }
			else if (o.pick === 'highest') { t.pts.forEach(function (q) { if (q.h !== undefined && (!p || q.h > p.h)) { p = q; } }); }
			p = p || t.pts[0];
			return { lat: p.lat, lon: p.lon, wpt: null };
		}
		if (pickMode) {
			inst.tracks.forEach(function (t, i) {
				var c = chosenPoint(t), nm = t.name || t.file || ('#' + (i + 1));
				var m = L.marker([c.lat, c.lon], { icon: c.wpt ? wptIcon(c.wpt, o.defaulticon) : pin(t.color), keyboard: true, title: nm });
				m.bindTooltip(esc((c.wpt && c.wpt.name ? c.wpt.name + ' \u00b7 ' : '') + nm));
				m.on('click', function () { inst.select(i); });
				m.addTo(all);
				pickMarkers.push(m);
			});
		}

		// Vue initiale
		function fit() {
			if (inst.selected >= 0) {
				var sb = inst.tracks[inst.selected].layer.getBounds();
				if (sb.isValid()) { map.fitBounds(sb, { padding: [20, 20], animate: false }); return; }
			}
			if (o.center && isFinite(o.center[0]) && isFinite(o.center[1])) {
				var r = (o.center[2] || 1) * 1000;
				map.fitBounds(L.latLng(o.center[0], o.center[1]).toBounds(r * 2), { animate: false });
				return;
			}
			var b = all.getBounds();
			if (!b.isValid() && groups.wpts.getLayers().length) { b = L.featureGroup(groups.wpts.getLayers()).getBounds(); }
			if (b.isValid()) { map.fitBounds(b, pickMode ? { paddingTopLeft: [30, 50], paddingBottomRight: [30, 30], animate: false } : { padding: [20, 20], animate: false }); } else { map.setView([46.6, 2.4], 5); }
		}
		fit();
		inst.fit = fit;

		// Flèches de direction : une flèche tous les ~90 pixels, recalculée à chaque zoom
		function drawArrows() {
			arrowSets.forEach(function (s) {
				s.group.clearLayers();
				var acc = 0, step = o.arrowspace, prev = map.latLngToLayerPoint(s.pts[0]);
				for (var i = 1; i < s.pts.length; i++) {
					var cur = map.latLngToLayerPoint(s.pts[i]), dx = cur.x - prev.x, dy = cur.y - prev.y, seg = Math.sqrt(dx * dx + dy * dy);
					if (seg < 1) { continue; }
					acc += seg;
					if (acc >= step) {
						var ang = Math.atan2(dy, dx) * 180 / Math.PI;
						L.marker(s.pts[i], { interactive: false, keyboard: false, icon: L.divIcon({ className: 'gpxtm-arrow', html: '<span style="color:' + esc(s.color) + ';transform:rotate(' + ang.toFixed(0) + 'deg)">' + esc(o.arrowsym) + '</span>', iconSize: [16, 16], iconAnchor: [8, 8] }) }).addTo(s.group);
						acc = 0;
					}
					prev = cur;
				}
			});
		}
		if (arrowSets.length) { map.on('zoomend', drawArrows); drawArrows(); }

		// Sélection d'une trace (mode Trackwpt) : trace + waypoints de son fichier + graphiques ; le bouton du coin ramène à tous les repères
		var cbar = null, selWpts = null, pickBar = null;
		function setColourBar(on) {
			if (!scale) { return; }
			if (on && !cbar) { cbar = colourBar(map, scale); } else if (!on && cbar) { cbar.remove(); cbar = null; }
		}
		function updatePickBar() {
			if (!pickBar) { return; }
			var t = inst.selected >= 0 ? inst.tracks[inst.selected] : null;
			pickBar.box.style.display = t ? '' : 'none';
			if (t) { pickBar.a.textContent = '\u2715 ' + tr('showAll', 'All tracks') + ' \u2014 ' + (t.name || t.file || ''); }
		}
		inst.select = function (i) {
			if (!pickMode) { return; }
			if (inst.selected >= 0) { inst.tracks[inst.selected].layer.remove(); }
			if (selWpts) { selWpts.remove(); selWpts = null; }
			if (inst.hideMarker) { inst.hideMarker(); }
			inst.selected = i;
			inst.shown = i >= 0 ? [inst.tracks[i]] : null;
			if (i >= 0) {
				var t = inst.tracks[i];
				t.layer.addTo(map);
				selWpts = wptByFile[t.file] || null;
				if (selWpts) { selWpts.addTo(map); }
			}
			pickMarkers.forEach(function (m, k) { var e = m.getElement(); if (e) { e.classList.toggle('gpxtm-sel', k === i); } });
			setColourBar(i >= 0);
			updatePickBar();
			fit();
			if (global.GPXTMCharts) { global.GPXTMCharts.refresh(inst); }
			el.dispatchEvent(new CustomEvent('gpxtm:select', { bubbles: true, detail: { index: i, track: i >= 0 ? inst.tracks[i] : null, instance: inst } }));
		};
		inst.clear = function () { inst.select(-1); };
		if (pickMode) {
			var PickCtl = L.Control.extend({
				options: { position: 'bottomright' },
				onAdd: function () {
					var box = L.DomUtil.create('div', 'gpxtm-pickbar'), a = L.DomUtil.create('a', '', box);
					box.style.display = 'none'; a.href = '#'; a.setAttribute('role', 'button');
					L.DomEvent.disableClickPropagation(box);
					L.DomEvent.on(a, 'click', function (e) { L.DomEvent.preventDefault(e); inst.clear(); });
					pickBar = { box: box, a: a };
					return box;
				}
			});
			new PickCtl().addTo(map);
		}

		// Boutons
		if (o.fullscreen) { fullscreenControl(map, el); }
		if (o.recenter) {
			buttonControl(map, 'topleft', tr('recenter'), '<svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true"><circle cx="12" cy="12" r="6" fill="none" stroke="currentColor" stroke-width="2"/><path d="M12 1v5M12 18v5M1 12h5M18 12h5" stroke="currentColor" stroke-width="2" fill="none"/></svg>', function () { all.getLayers().length || groups.wpts.getLayers().length ? fit() : null; });
		}
		if (o.locate && navigator.geolocation) {
			var here = null;
			buttonControl(map, 'topleft', tr('locate'), '<svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true"><circle cx="12" cy="12" r="4" fill="currentColor"/><circle cx="12" cy="12" r="8" fill="none" stroke="currentColor" stroke-width="2"/></svg>', function () {
				navigator.geolocation.getCurrentPosition(function (pos) {
					var ll = [pos.coords.latitude, pos.coords.longitude];
					if (here) { here.remove(); }
					here = L.circleMarker(ll, { radius: 8, color: '#fff', weight: 2, fillColor: '#1a73e8', fillOpacity: 1 }).addTo(map);
					map.setView(ll, Math.max(map.getZoom(), 14));
				}, function () { /* localisation refusée */ });
			});
		}

		// Légende : liste des traces, routes et waypoints avec cases à cocher
		if (o.legend) { legend(inst, map, groups, o, false); }
		if (o.legendBas) { legend(inst, map, groups, o, true); }

		// Barre de couleurs (variable Trcolmod)
		if (scale && !pickMode) { setColourBar(true); }

		// Marqueur de suivi (graphiques)
		var follow = null;
		inst.showAt = function (p, html) {
			if (!follow) { follow = L.circleMarker([p.lat, p.lon], { radius: 7, color: '#fff', weight: 2, fillColor: '#111', fillOpacity: 1, interactive: false }).addTo(map); }
			follow.setLatLng([p.lat, p.lon]);
			follow.unbindTooltip();
			if (html) { follow.bindTooltip(html, { permanent: true, direction: 'top', offset: [0, -8], className: 'gpxtm-follow' }).openTooltip(); }
			if (!map.getBounds().contains([p.lat, p.lon])) { map.panTo([p.lat, p.lon], { animate: false }); }
		};
		inst.hideMarker = function () { if (follow) { follow.remove(); follow = null; } };

		// Graphiques
		if (global.GPXTMCharts) { global.GPXTMCharts.initAll(inst); }

		trackInfoBar(inst);
		el.dispatchEvent(new CustomEvent('gpxtm:tracks', { bubbles: true, detail: { tracks: inst.tracks, routes: inst.routes, waypoints: inst.waypoints, map: map, instance: inst, options: o } }));
		setTimeout(function () { map.invalidateSize(); }, 100);
	}

	function legend(inst, map, groups, o, below) {
		var items = [];
		if (o.legendTrk) { inst.tracks.forEach(function (t, i) { items.push({ label: t.name || t.file || ('#' + (i + 1)), color: t.color, layer: t.layer, info: o.legendInfo ? t : null }); }); }
		if (o.legendRte) { inst.routes.forEach(function (r, i) { items.push({ label: r.name || r.file || ('#' + (i + 1)), color: r.color, layer: r.layer, dashed: true }); }); }
		if (o.legendWpt && inst.waypoints.length) { items.push({ label: tr('waypoints'), color: '#d9534f', layer: groups.wpts }); }
		if (!items.length) { return; }
		function build(box) {
			items.forEach(function (it) {
				var lab = L.DomUtil.create('label', '', box), cb = L.DomUtil.create('input', '', lab), sw = L.DomUtil.create('span', 'gpxtm-sw', lab), tx = L.DomUtil.create('span', '', lab);
				cb.type = 'checkbox'; cb.checked = map.hasLayer(it.layer);
				sw.style.background = it.dashed ? 'repeating-linear-gradient(90deg,' + it.color + ' 0 4px,transparent 4px 7px)' : it.color;
				tx.textContent = it.label;
				if (it.info) {
					var s = it.info.stats, bits = [fmtNum(s.dist, 2) + ' km'];
					if (s.gain !== undefined) { bits.push('+' + Math.round(s.gain) + ' m'); }
					if (s.dur !== undefined) { bits.push(fmtDur(s.dur)); }
					var sm = L.DomUtil.create('small', '', lab); sm.textContent = ' ' + bits.join(' · ');
				}
				cb.addEventListener('change', function () { if (cb.checked) { it.layer.addTo(map); } else { it.layer.remove(); } });
			});
		}
		// Légende sous la carte : division <mapid>legend du modèle, sinon créée juste après la carte
		if (below) {
			var host = document.getElementById(inst.el.id + 'legend');
			if (!host) {
				host = document.createElement('div');
				host.id = inst.el.id + 'legend';
				inst.el.parentNode.insertBefore(host, inst.el.nextSibling);
			}
			host.className = 'gpxtm-legend gpxtm-legend-below';
			host.innerHTML = '';
			host.style.boxSizing = 'border-box';
			host.style.maxWidth = inst.el.offsetWidth ? inst.el.offsetWidth + 'px' : '100%';
			build(host);
			return;
		}
		var Ctl = L.Control.extend({
			options: { position: 'bottomleft' },
			onAdd: function () {
				var box = L.DomUtil.create('div', 'gpxtm-legend');
				build(box);
				L.DomEvent.disableClickPropagation(box);
				return box;
			}
		});
		new Ctl().addTo(map);
	}

	function colourBar(map, sc) {
		var labels = { h: tr('alt') + ' (m)', s: tr('slope') + ' (%)', v: tr('speed') + ' (km/h)', hr: tr('hr'), cad: tr('cad'), atemp: tr('temp') + ' (°C)' };
		var Ctl = L.Control.extend({
			options: { position: 'topright' },
			onAdd: function () {
				var box = L.DomUtil.create('div', 'gpxtm-colbar'), st = [], k;
				for (k = 0; k <= 20; k++) { st.push(scaleColor(k / 20) + ' ' + (k * 5) + '%'); }
				box.innerHTML = '<div class="gpxtm-colbar-max">' + fmtNum(sc.max, 0) + '</div><div class="gpxtm-colbar-bar" style="background:linear-gradient(to top,' + st.join(',') + ')"></div><div class="gpxtm-colbar-min">' + fmtNum(sc.min, 0) + '</div><div class="gpxtm-colbar-t">' + esc(labels[sc.key] || '') + '</div>';
				return box;
			}
		});
		return new Ctl().addTo(map);
	}

	// ---------------------------------------------------------------------------------------------
	// Informations de chaque trace au-dessus de la carte (division <mapid>trackinfo ; éléments dans data-items)
	// ---------------------------------------------------------------------------------------------
	function trackInfoBar(inst) {
		var box = document.getElementById(inst.el.id + 'trackinfo');
		if (!box) { return; }
		var items = String(box.getAttribute('data-items') || 'dist,gain,alt,slope,date,hr,cad,temp').split(',');
		function on(key) { return items.indexOf(key) !== -1; }
		box.innerHTML = '';
		inst.tracks.forEach(function (t) {
			var s = t.stats || {}, line = document.createElement('div');
			line.className = 'gpxtm-trk';
			line.style.borderLeftColor = t.color || '#888';
			function item(text, bold) {
				var e = document.createElement(bold ? 'strong' : 'span');
				e.className = 'gpxtm-titem';
				e.textContent = text;
				line.appendChild(e);
			}
			if (on('name') && t.name) { item(t.name, true); }
			if (on('cmt') && t.cmt) { item(t.cmt); }
			if (on('desc') && t.desc) { item(t.desc); }
			if (on('dist') && s.dist !== undefined) { item(tr('dist') + ' : ' + fmtNum(s.dist, 2) + ' km'); }
			if (on('gain') && s.gain !== undefined) { item(tr('gain') + ' : +' + Math.round(s.gain) + ' m / -' + Math.round(s.loss) + ' m'); }
			if (on('alt') && s.hmin !== undefined) { item(tr('alt') + ' : ' + Math.round(s.hmin) + ' / ' + Math.round(s.hmax) + ' m'); }
			if (on('slope') && s.smin !== undefined) { item(tr('slope') + ' : ' + fmtNum(s.smin, 1) + ' % / ' + fmtNum(s.smax, 1) + ' %'); }
			if (on('slopeavg') && (s.savgUp !== undefined || s.savgDown !== undefined)) {
				var sa = [];
				if (s.savgUp !== undefined) { sa.push('+' + fmtNum(s.savgUp, 1) + ' %'); }
				if (s.savgDown !== undefined) { sa.push(fmtNum(s.savgDown, 1) + ' %'); }
				item(tr('slopeavg') + ' : ' + sa.join(' / '));
			}
			if (on('date') && s.t0 !== undefined) { item(tr('start') + ' : ' + fmtDate(s.t0)); }
			if (on('time') && s.dur !== undefined) { item(tr('dur') + ' : ' + fmtDur(s.dur)); }
			if (on('moving') && s.durMoving !== undefined) { item(tr('moving') + ' : ' + fmtDur(s.durMoving)); }
			if (on('speed') && s.vavg !== undefined) { item(tr('avgspeed') + ' : ' + fmtNum(s.vavg, 1) + ' km/h'); }
			if (on('speedmov') && s.vavgMoving !== undefined) { item(tr('avgspeedmov') + ' : ' + fmtNum(s.vavgMoving, 1) + ' km/h'); }
			if (on('pace') && s.vavg > 0) { item(tr('avgpace') + ' : ' + fmtPace(s.vavg)); }
			if (on('pacemov') && s.vavgMoving > 0) { item(tr('avgpacemov') + ' : ' + fmtPace(s.vavgMoving)); }
			if (on('hr') && s.hrAvg !== undefined) { item('\u00d8 ' + tr('hr') + ' : ' + Math.round(s.hrAvg)); }
			if (on('cad') && s.cadAvg !== undefined) { item('\u00d8 ' + tr('cad') + ' : ' + Math.round(s.cadAvg)); }
			if (on('temp') && s.atempAvg !== undefined) { item('\u00d8 ' + tr('temp') + ' : ' + Math.round(s.atempAvg) + ' \u00b0C'); }
			if (line.childNodes.length) { box.appendChild(line); }
		});
	}

	// ---------------------------------------------------------------------------------------------
	// Démarrage
	// ---------------------------------------------------------------------------------------------

	function start() {
		loadCfg();
		Array.prototype.forEach.call(document.querySelectorAll('.gpxtm-map'), build);
	}
	// Agrandissement des photos dans la page (fenêtre superposée) : photos de la carte et photos sous la carte.
	// Clic ou touche Échap pour fermer. Écouteur en phase de capture : les fenêtres de Leaflet bloquent la propagation des clics.
	function gpxtmLightbox(src, caption) {
		var box = document.createElement('div');
		box.setAttribute('role', 'dialog');
		box.style.cssText = 'position:fixed;inset:0;z-index:100000;background:rgba(0,0,0,.88);display:flex;flex-direction:column;align-items:center;justify-content:center;padding:2vh 2vw;cursor:zoom-out';
		var img = document.createElement('img');
		img.src = src;
		img.alt = caption || '';
		img.style.cssText = 'max-width:96vw;max-height:88vh;width:auto;height:auto;object-fit:contain;box-shadow:0 0 20px #000';
		box.appendChild(img);
		if (caption) {
			var cap = document.createElement('div');
			cap.textContent = caption;
			cap.style.cssText = 'color:#fff;margin-top:.6em;font:16px Arial,sans-serif;text-align:center';
			box.appendChild(cap);
		}
		var x = document.createElement('div');
		x.textContent = '\u00d7';
		x.style.cssText = 'position:absolute;top:8px;right:18px;color:#fff;font:36px/1 Arial,sans-serif';
		box.appendChild(x);
		function close() { document.removeEventListener('keydown', onKey, true); if (box.parentNode) { box.parentNode.removeChild(box); } }
		function onKey(ev) { if (ev.key === 'Escape') { close(); } }
		box.addEventListener('click', close);
		document.addEventListener('keydown', onKey, true);
		document.body.appendChild(box);
	}
	document.addEventListener('click', function (ev) {
		var t = ev.target && ev.target.closest ? ev.target.closest('a.gpxtm-zoom, .gpxtmcol img') : null;
		if (!t) { return; }
		var img = t.tagName === 'IMG' ? t : t.querySelector('img');
		if (!img) { return; }
		ev.preventDefault();
		ev.stopPropagation();
		var cap = '';
		var holder = img.parentNode;
		if (holder) { var d = holder.querySelector('.gpxtmbot, div'); cap = d ? d.textContent : ''; }
		gpxtmLightbox(img.currentSrc || img.src, cap || (img.alt && img.alt.indexOf('Image introuvable') !== 0 ? img.alt : ''));
	}, true);

	if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', start); } else { start(); }

	global.GPXTM_JS_VERSION = JS_VERSION;
	global.GPXTM = { loopCorrection: loopCorrection, terrainCorrection: terrainCorrection, build: build, start: start, parseGpx: parseGpx, computeTrack: computeTrack, scaleColor: scaleColor, fmtDur: fmtDur, fmtDate: fmtDate, fmtPace: fmtPace, fmtNum: fmtNum, tr: tr, esc: esc };
})(window);
