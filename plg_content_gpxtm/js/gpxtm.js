/**
 * Perlimpinpin TrackMap : moteur d'affichage des traces GPX sur une carte Leaflet.
 * Code original du plugin (licence GNU/GPL v2 ou ultérieure), écrit pour Perlimpinpin TrackMap ; il utilise la bibliothèque Leaflet (licence BSD-2).
 *
 * Chaque carte est une division « .gpxtm-map » dont les réglages sont des attributs data-*.
 * Après la lecture des fichiers GPX, l'événement « gpxtm:tracks » est envoyé sur la division (voir les modèles).
 */
(function (global) {
	'use strict';

	var L = global.L;
	if (!L) { return; }
	var JS_VERSION = '2.40.1';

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
				out.tracks.push({ name: childText(trks[i], 'name'), cmt: childText(trks[i], 'cmt'), desc: childText(trks[i], 'desc'), type: childText(trks[i], 'type'), pts: pts, file: file });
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

	// ---------------------------------------------------------------------------------------------
	// Durée estimée des traces sans horodatage, d'après la distance, le dénivelé et l'activité
	// ---------------------------------------------------------------------------------------------

	// v : vitesse à plat (km/h) ; up : montée par heure (m/h) ; down : descente par heure (m/h, marche seulement)
	var EST = { hike: { v: 4, up: 300, down: 500 }, run: { v: 10, up: 1800 }, road: { v: 22, up: 1300 }, gravel: { v: 18, up: 800 }, mtb: { v: 14, up: 450 } };

	function estimateTrack(t, act, o) {
		var st = t.stats, pts = t.pts, n = pts.length, i;
		if (!st || !(st.dist > 0) || st.dur !== undefined || !EST[act]) { return; }
		var c = EST[act], v = o.estspeed > 0 ? o.estspeed : c.v, up = o.estclimb > 0 ? o.estclimb : c.up;
		var hasH = st.hmin !== undefined, gain = hasH ? st.gain : 0, loss = hasH ? st.loss : 0, T;
		if (act === 'hike') {
			// Norme DIN 33466 : on retient le plus long des temps horizontal et vertical, plus la moitié du plus court
			var hh = st.dist / v, vv = gain / up + loss / c.down;
			T = Math.max(hh, vv) + Math.min(hh, vv) / 2;
		} else { T = st.dist / v + gain / up; }
		// Le temps total est réparti sur la trace selon la distance et la pente de chaque tronçon
		var w = [0], tot = 0;
		for (i = 1; i < n; i++) {
			var dx = pts[i].x - pts[i - 1].x, dh = hasH ? pts[i].h - pts[i - 1].h : 0;
			tot += dx / v + (dh > 0 ? dh / up : 0) + (act === 'hike' && dh < 0 ? -dh / c.down : 0);
			w.push(tot);
		}
		if (!(tot > 0)) { return; }
		var secs = T * 3600;
		for (i = 0; i < n; i++) { pts[i].et = secs * w[i] / tot; }
		// Vitesse estimée (km/h) sur au moins 50 m
		for (i = 0; i < n; i++) {
			var a = i, b = i;
			while (a > 0 && pts[i].x - pts[a].x < 0.05) { a--; }
			while (b < n - 1 && pts[b].x - pts[i].x < 0.05) { b++; }
			var dt = (pts[b].et - pts[a].et) / 3600;
			if (dt > 0) { pts[i].ev = (pts[b].x - pts[a].x) / dt; }
		}
		st.est = { dur: secs, act: act, flat: !hasH };
	}

	// Temps à la minute (« 2 h 05 min », « 0 min ») pour l'animation
	function fmtMin(sec) {
		var m = Math.round(sec / 60), h = Math.floor(m / 60);
		m = m % 60;
		return h > 0 ? h + ' h ' + (m < 10 ? '0' : '') + m + ' min' : m + ' min';
	}

	// Durée estimée arrondie à 5 minutes (« 4 h 05 min », « 35 min »)
	function fmtEst(sec) {
		var m = Math.max(5, Math.round(sec / 300) * 5), h = Math.floor(m / 60);
		m = m % 60;
		return h > 0 ? h + ' h ' + (m < 10 ? '0' : '') + m + ' min' : m + ' min';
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
		o.photomap = d.photomap === '1';
		o.base = d.gpxpath || '';
		o.imgBase = d.imgpath || '';
		o.style = (d.style || 'osm').toLowerCase().replace(/[^a-z]/g, '');
		o.overlay = (d.overlay || '').toLowerCase().replace(/[^a-z]/g, '');
		o.maplist = d.maplist ? d.maplist.split(',').map(function (s) { return s.trim().toLowerCase(); }) : null;
		o.mapFrame = d.mapframe === '1'; o.mapFrameColor = d.mapframecolor || ''; o.mapFrameW = num(d.mapframewidth, 3); o.mapFrameR = num(d.mapframeradius, 12);
		o.chartFrame = d.chartframe === '1'; o.chartFrameColor = d.chartframecolor || ''; o.chartFrameW = num(d.chartframewidth, 2); o.chartFrameR = num(d.chartframeradius, 12);
		o.legendFrame = d.legendframe === '1'; o.legendFrameColor = d.legendframecolor || ''; o.legendFrameW = num(d.legendframewidth, 2); o.legendFrameR = num(d.legendframeradius, 8);
		o.legendBelowFrame = d.legendbelowframe === '1'; o.legendBelowFrameColor = d.legendbelowframecolor || ''; o.legendBelowFrameW = num(d.legendbelowframewidth, 2); o.legendBelowFrameR = num(d.legendbelowframeradius, 8);
		o.replayFrame = d.replayframe === '1'; o.replayFrameColor = d.replayframecolor || ''; o.replayFrameW = num(d.replayframewidth, 2); o.replayFrameR = num(d.replayframeradius, 8);
		o.diffFrame = d.diffframe !== '0'; o.diffFrameColor = d.diffframecolor || ''; o.diffFrameW = num(d.diffframewidth, 2); o.diffFrameR = num(d.diffframeradius, 14); o.infoFrame = d.infoframe !== '0'; o.infoFrameColor = d.infoframecolor || ''; o.infoFrameW = num(d.infoframewidth, 2); o.infoFrameR = num(d.infoframeradius, 14);
		o.tcols = (d.tcols || '#ff0000,#00ff00,#0000ff,#eeee00,#ff00ff,#00ffff,#000000').split(',');
		o.twidth = num(d.twidth, 3);
		o.topac = num(d.topac, 0.8);
		// Contour de la trace colorée (Trcolmod) : couleur CSS ; « none », « non » ou 0 = sans contour
		o.tcasing = d.tcasing === undefined || d.tcasing === null ? '#ffffff' : String(d.tcasing).trim();
		if (/^(none|non|no|off|false|0)?$/i.test(o.tcasing)) { o.tcasing = ''; }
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
		o.wpcluster = bool(d.wpcluster, false);
		o.scrollzoom = bool(d.scrollzoom, true);
		o.layerctl = bool(d.layercontrol, true);
		o.fullscreen = bool(d.fullscreenbutton, true);
		o.locate = bool(d.locatebutton, false);
		o.recenter = bool(d.recenter, true);
		o.chartselect = bool(d.chartselect, false);
		o.replay = bool(d.replay, false);
		o.replayauto = bool(d.replayauto, false);
		o.replayspeed = num(d.replayspeed, 1);
		o.esttime = bool(d.esttime, false);
		o.estspeed = Math.max(0, num(d.estspeed, 0));
		o.estclimb = Math.max(0, num(d.estclimb, 0));
		o.replayduration = Math.max(5, Math.min(600, num(d.replayduration, 60)));
		o.printbtn = bool(d.printbutton, false);
		o.printqr = bool(d.printqr, true);
		o.printurl = String(d.printurl || '').trim();
		o.printtitle = String(d.printtitle || '').trim();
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
		o.zoom = num(d.zoom, 0);  // niveau de zoom de départ (0 = la vue s'ajuste à la trace)
		o.maxzoom = num(d.maxzoom, 0);  // 0 = limite du fond de carte
		o.minzoom = num(d.minzoom, 0);  // 0 = limite du fond de carte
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

	// Lecture du parcours : un curseur rejoue la sortie sur la carte, avec l'altitude et la vitesse en direct
	function replayBar(inst) {
		var o = inst.options, map = inst.map, track = null, i;
		inst.tracks.forEach(function (t) { if (!track && t.pts && t.pts.length > 1) { track = t; } });
		// Fichier sans trace mais avec une route : la lecture suit la première route (distance et altitude)
		if (!track) {
			inst.routes.forEach(function (r) {
				if (track || !r.pts || r.pts.length < 2) { return; }
				var c = r.pts.map(function (p) { return { lat: p.lat, lon: p.lon, h: p.ele, time: p.time }; });
				c[0].x = 0;
				for (i = 1; i < c.length; i++) { c[i].x = c[i - 1].x + haversine(c[i - 1], c[i]); }
				track = { pts: c };
			});
		}
		if (!track) { return; }
		var pts = track.pts, n = pts.length, ll = pts.map(function (p) { return [p.lat, p.lon]; });
		var useTime = pts.every(function (p, k) { return p.time !== undefined && (k === 0 || p.time >= pts[k - 1].time); }) && pts[n - 1].time > pts[0].time;
		// Sans heures dans le fichier : temps estimé (variable Esttime) si le plugin a pu le calculer
		var useEst = !useTime && pts.every(function (p, k) { return p.et !== undefined && (k === 0 || p.et >= pts[k - 1].et); }) && pts[n - 1].et > 0;
		var t0 = useTime ? pts[0].time : 0, total = useTime ? pts[n - 1].time - t0 : (useEst ? pts[n - 1].et : pts[n - 1].x);
		if (!(total > 0)) { return; }
		function key(k) { return useTime ? pts[k].time - t0 : (useEst ? pts[k].et : pts[k].x); }
		function at(f) {
			var target = f * total, lo = 0, hi = n - 1;
			while (hi - lo > 1) { var mid = (lo + hi) >> 1; if (key(mid) <= target) { lo = mid; } else { hi = mid; } }
			var a = pts[lo], b = pts[hi], span = key(hi) - key(lo), r = span > 0 ? Math.max(0, Math.min(1, (target - key(lo)) / span)) : 0;
			function mix(u, v) { return (u !== undefined && v !== undefined) ? u + (v - u) * r : (u !== undefined ? u : v); }
			return { idx: lo, lat: a.lat + (b.lat - a.lat) * r, lon: a.lon + (b.lon - a.lon) * r, x: a.x + (b.x - a.x) * r, h: mix(a.h, b.h), v: useEst ? mix(a.ev, b.ev) : mix(a.v, b.v), time: useTime ? t0 + target : undefined, sec: useTime ? target / 1000 : (useEst ? target : undefined) };
		}
		var bar = el('div', 'gpxtm-replay'), play = el('button', 'gpxtm-rplay', '\u25b6'), range = document.createElement('input'), speed = document.createElement('select'), out = el('div', 'gpxtm-rout');
		play.type = 'button'; play.title = tr('replayPlay', 'Lecture');
		range.type = 'range'; range.min = '0'; range.max = '1000'; range.value = '0'; range.className = 'gpxtm-rrange';
		var speeds = [0.5, 1, 2, 4, 8], speed0 = 1;
		speeds.forEach(function (m) { if (Math.abs(m - o.replayspeed) < Math.abs(speed0 - o.replayspeed)) { speed0 = m; } });
		speeds.forEach(function (m) { var op = document.createElement('option'); op.value = String(m); op.textContent = '\u00d7' + m; if (m === speed0) { op.selected = true; } speed.appendChild(op); });
		speed.title = tr('replaySpeed', 'Vitesse de lecture'); speed.className = 'gpxtm-rspeed';
		bar.appendChild(play); bar.appendChild(range); bar.appendChild(speed); bar.appendChild(out);
		inst.el.parentNode.insertBefore(bar, inst.el.nextSibling);
		if (o.replayFrame) { frameBox(inst, bar, o.replayFrameColor, o.replayFrameW, o.replayFrameR); }
		var marker = null, trail = null, trailAt = 0, f = 0, running = false, last = 0;
		function show(fr, force) {
			f = Math.max(0, Math.min(1, fr));
			var q = at(f);
			if (!marker) { marker = L.circleMarker([q.lat, q.lon], { radius: 8, color: '#fff', weight: 3, fillColor: '#e8710a', fillOpacity: 1, interactive: false }).addTo(map); }
			marker.setLatLng([q.lat, q.lon]);
			if (!map.getBounds().contains([q.lat, q.lon])) { map.panTo([q.lat, q.lon], { animate: false }); }
			var now = Date.now();
			if (force || now - trailAt > 120) {
				trailAt = now;
				var part = ll.slice(0, q.idx + 1); part.push([q.lat, q.lon]);
				if (!trail) { trail = L.polyline(part, { color: '#ffd400', weight: 5, opacity: 0.95, interactive: false }).addTo(map); } else { trail.setLatLngs(part); }
			}
			range.value = String(Math.round(f * 1000));
			var bits = [fmtNum(q.x, 2) + ' km'];
			if (q.h !== undefined) { bits.push(tr('alt', 'Altitude') + ' ' + Math.round(q.h) + ' m'); }
			if (q.v !== undefined) { bits.push(tr('speed', 'Vitesse') + ' ' + (useEst ? '\u2248 ' : '') + fmtNum(q.v, 1) + ' km/h'); }
			if (q.sec !== undefined) { bits.push(useEst ? tr('estTime', 'Temps estimé') + ' \u2248 ' + fmtMin(q.sec) : tr('elapsed', 'Temps écoulé') + ' ' + fmtDur(q.sec)); }
			out.textContent = bits.join(' \u00b7 ');
			if (global.GPXTMCharts) { global.GPXTMCharts.cursorAt(inst, q.x); }
		}
		function frame(ts) {
			if (!running) { return; }
			var dt = Math.min(0.25, (ts - last) / 1000); last = ts;
			show(f + dt * parseFloat(speed.value) / o.replayduration, false);
			if (f >= 1) { stop(); } else { global.requestAnimationFrame(frame); }
		}
		function start() {
			if (f >= 1) { f = 0; }
			running = true; play.textContent = '\u23f8'; play.title = tr('replayPause', 'Pause');
			last = global.performance.now(); global.requestAnimationFrame(frame);
		}
		function stop() { running = false; play.textContent = '\u25b6'; play.title = tr('replayPlay', 'Lecture'); show(f, true); }
		play.addEventListener('click', function () { if (running) { stop(); } else { start(); } });
		range.addEventListener('input', function () { show(parseInt(range.value, 10) / 1000, true); });
		show(0, true);
		// Départ automatique : dès que la moitié de la carte est visible à l'écran (tout de suite si le navigateur ne sait pas le mesurer)
		if (o.replayauto) {
			var autoStart = function () { if (!running && f === 0) { start(); } };
			if (global.IntersectionObserver) {
				var io = new global.IntersectionObserver(function (entries) {
					if (entries.some(function (e) { return e.isIntersecting; })) { io.disconnect(); autoStart(); }
				}, { threshold: 0.5 });
				io.observe(inst.el);
			} else { autoStart(); }
		}
		inst.replay = { play: start, pause: stop, seek: function (fr) { show(fr, true); } };
	}

	// Repli (fenêtre bloquée ou scripts introuvables) : feuille A4 « Imprimer / PDF » dans une couche par-dessus la page.
	// La carte et les graphiques de la page y sont déplacés le temps de l'impression, puis remis à leur place.
	function printOverlay(inst) {
		if (document.querySelector('.gpxtm-printsheet')) { return; }
		var o = inst.options || {}, map = inst.map, mapEl = inst.el, moved = [];
		var url = o.printurl || String(location.href).split('#')[0];
		var title = o.printtitle || (inst.tracks[0] && inst.tracks[0].name) || document.title || '';
		var sheet = el('div', 'gpxtm-printsheet'), bar = el('div', 'gpxtm-pbar'), page = el('div', 'gpxtm-ppage');
		var goBtn = el('button', '', tr('printGo', 'Imprimer'));
		var closeBtn = el('button', 'gpxtm-pclose', tr('printClose', 'Fermer'));
		goBtn.type = 'button'; closeBtn.type = 'button';
		bar.appendChild(goBtn); bar.appendChild(closeBtn);
		var head = el('div', 'gpxtm-phead'), ht = el('div', 'gpxtm-phtxt');
		ht.appendChild(el('h1', 'gpxtm-ptitle', title));
		var when = new Date(), lang = document.documentElement.lang || undefined, dstr;
		try { dstr = when.toLocaleDateString(lang); } catch (e) { dstr = when.toLocaleDateString(); }
		ht.appendChild(el('div', 'gpxtm-pdate', tr('printed', 'Imprimé le') + ' ' + dstr));
		head.appendChild(ht);
		var svg = (o.printqr && global.GPXTMQr) ? global.GPXTMQr.svg(url, { size: 130, margin: 2 }) : null;
		if (svg) {
			var qi = el('div', 'gpxtm-pqrimg');
			qi.innerHTML = svg;
			ht.appendChild(el('div', 'gpxtm-pscan', tr('printScan', 'Scannez ce code pour ouvrir la sortie sur votre téléphone')));
			ht.appendChild(el('div', 'gpxtm-purl', url));
			head.appendChild(qi);
		}
		page.appendChild(head);
		var pm = el('div', 'gpxtm-pmap');
		page.appendChild(pm);
		function take(node, holder) {
			var ph = document.createComment('gpxtm-print');
			node.parentNode.insertBefore(ph, node);
			holder.appendChild(node);
			moved.push({ node: node, ph: ph });
		}
		take(mapEl, pm);
		var stub = { getAttribute: function () { return 'name,dist,gain,alt,slope,slopeavg,date,time,moving,speed,speedmov,hr,cad,temp'; } };
		var data = null;
		try { data = dataFrame(inst, stub); } catch (e) { data = null; }
		if (data) { var dw = el('div', 'gpxtm-pblock gpxtm-pdata'); dw.appendChild(data); page.appendChild(dw); }
		var pc = el('div', 'gpxtm-pcharts');
		['hp', 'sp', 'vp', 'cp'].forEach(function (k) {
			var box = document.getElementById(mapEl.id + '_' + k);
			if (box && box.getAttribute('data-gpxtm-chart')) { var w = el('div', 'gpxtm-pblock'); pc.appendChild(w); take(box, w); }
		});
		if (pc.childNodes.length) { page.appendChild(pc); }
		sheet.appendChild(bar); sheet.appendChild(page);
		var view = { c: map.getCenter(), z: map.getZoom() };
		document.body.appendChild(sheet);
		document.body.classList.add('gpxtm-printing');
		function refit() {
			map.invalidateSize();
			inst.fit();
			if (global.GPXTMCharts) { global.GPXTMCharts.refresh(inst); }
		}
		function close() {
			document.removeEventListener('keydown', onKey);
			global.removeEventListener('beforeprint', refit);
			moved.slice().reverse().forEach(function (m) { m.ph.parentNode.insertBefore(m.node, m.ph); m.ph.parentNode.removeChild(m.ph); });
			if (sheet.parentNode) { sheet.parentNode.removeChild(sheet); }
			document.body.classList.remove('gpxtm-printing');
			map.invalidateSize();
			map.setView(view.c, view.z, { animate: false });
			if (global.GPXTMCharts) { global.GPXTMCharts.refresh(inst); }
		}
		function onKey(e) { if (e.key === 'Escape') { close(); } }
		function waitTiles(cb) {
			var n = 0;
			(function poll() {
				n++;
				if ((sheet.querySelectorAll('.leaflet-tile-loading').length === 0 && n > 3) || n > 25) { cb(); } else { setTimeout(poll, 150); }
			})();
		}
		closeBtn.addEventListener('click', close);
		goBtn.addEventListener('click', function () { refit(); waitTiles(function () { global.print(); }); });
		document.addEventListener('keydown', onKey);
		global.addEventListener('beforeprint', refit);
		refit();
		inst.printClose = close;
	}

	// Feuille A4 « Imprimer / PDF » dans une nouvelle fenêtre (ou un nouvel onglet) : la page d'origine n'est pas touchée.
	// La nouvelle fenêtre recharge les mêmes scripts et recrée la carte et les graphiques à partir des mêmes attributs data-*.
	function printSheet(inst) {
		var o = inst.options || {}, mapEl = inst.el, url = o.printurl || String(location.href).split('#')[0];
		var scripts = [], i;
		for (i = 0; i < document.scripts.length; i++) {
			var src = document.scripts[i].src;
			if (src && /leaflet|gpxtm/i.test(src)) { scripts.push(src); }
		}
		var w = null;
		if (scripts.length) { try { w = global.open('', '_blank'); } catch (e) { w = null; } }
		if (!w) { printOverlay(inst); return; }
		var title = o.printtitle || (inst.tracks[0] && inst.tracks[0].name) || document.title || '';
		var when = new Date(), lang = document.documentElement.lang || '', dstr;
		try { dstr = when.toLocaleDateString(lang || undefined); } catch (e) { dstr = when.toLocaleDateString(); }
		var svg = (o.printqr && global.GPXTMQr) ? global.GPXTMQr.svg(url, { size: 130, margin: 2 }) : '';
		var links = '';
		var ls = document.querySelectorAll('link[rel~="stylesheet"]');
		for (i = 0; i < ls.length; i++) { if (/leaflet|gpxtm/i.test(ls[i].href)) { links += '<link rel="stylesheet" href="' + esc(ls[i].href) + '">'; } }
		// Même carte : mêmes attributs data-*, sans les boutons d'impression, de plein écran, de recentrage et de localisation
		var attrs = '';
		for (i = 0; i < mapEl.attributes.length; i++) {
			var a = mapEl.attributes[i], n = a.name.toLowerCase();
			if (n === 'style' || n === 'class' || n === 'id' || n === 'tabindex' || n === 'data-printbutton' || n === 'data-fullscreenbutton' || n === 'data-recenter' || n === 'data-locatebutton' || n === 'data-popupsheet' || n === 'data-replay') { continue; }
			attrs += ' ' + esc(a.name) + '="' + esc(a.value) + '"';
		}
		var cls = String(mapEl.className).split(/\s+/).filter(function (c) { return c && c.indexOf('leaflet-') !== 0 && c !== 'gpxtm-full'; }).join(' ');
		var mapHtml = '<div id="' + esc(mapEl.id) + '" class="' + esc(cls) + '"' + attrs + ' data-printbutton="0" data-fullscreenbutton="0" data-recenter="0" data-locatebutton="0" data-popupsheet="1" data-replay="0"></div>';
		var chartsHtml = '';
		['hp', 'sp', 'vp', 'cp'].forEach(function (k) {
			var box = document.getElementById(mapEl.id + '_' + k);
			if (box && box.getAttribute('data-gpxtm-chart')) {
				var h = box.offsetHeight || 200;
				chartsHtml += '<div class="gpxtm-pblock"><div id="' + esc(mapEl.id + '_' + k) + '" data-gpxtm-chart="' + esc(box.getAttribute('data-gpxtm-chart')) + '" style="width:100%;height:' + h + 'px"></div></div>';
			}
		});
		var cfg = JSON.stringify(global.GPXTM_CONFIG || {}).replace(/</g, '\\u003c');
		var html = '<!doctype html><html lang="' + esc(lang) + '"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>' + esc(title) + '</title>' + links + '</head>'
			+ '<body class="gpxtm-printing gpxtm-popup"><div class="gpxtm-printsheet"><div class="gpxtm-pbar"><button type="button" id="gpxtm-pgo">' + esc(tr('printGo', 'Imprimer')) + '</button><button type="button" class="gpxtm-pclose" id="gpxtm-pend">' + esc(tr('printClose', 'Fermer')) + '</button></div>'
			+ '<div class="gpxtm-ppage"><div class="gpxtm-phead"><div class="gpxtm-phtxt"><h1 class="gpxtm-ptitle">' + esc(title) + '</h1><div class="gpxtm-pdate">' + esc(tr('printed', 'Imprimé le') + ' ' + dstr) + '</div>'
			+ (svg ? '<div class="gpxtm-pscan">' + esc(tr('printScan', 'Scannez ce code pour ouvrir la sortie sur votre téléphone')) + '</div><div class="gpxtm-purl">' + esc(url) + '</div></div><div class="gpxtm-pqrimg">' + svg + '</div>' : '</div>') + '</div>'
			+ '<div class="gpxtm-pmap">' + mapHtml + '</div><div class="gpxtm-pblock gpxtm-pdata" id="' + esc(mapEl.id) + 'pdata"></div><div class="gpxtm-pcharts">' + chartsHtml + '</div></div></div>'
			+ '<script>window.GPXTM_CONFIG=' + cfg + ';'
			+ '(function(){function wait(cb){var n=0;(function p(){n++;if((document.querySelectorAll(".leaflet-tile-loading").length===0&&n>5)||n>30){cb();}else{setTimeout(p,150);}})();}'
			+ 'document.getElementById("gpxtm-pgo").onclick=function(){window.dispatchEvent(new Event("beforeprint"));wait(function(){window.print();});};'
			+ 'document.getElementById("gpxtm-pend").onclick=function(){window.close();};})();<\/script>'
			+ scripts.map(function (u) { return '<script src="' + esc(u) + '"><\/script>'; }).join('') + '</body></html>';
		try {
			w.document.open(); w.document.write(html); w.document.close();
		} catch (e) { try { w.close(); } catch (e2) { /* rien */ } printOverlay(inst); }
	}

	// Dans la nouvelle fenêtre : complète la feuille (données du parcours) et redessine avant l'impression
	function popupSheet(inst) {
		var host = document.getElementById(inst.el.id + 'pdata');
		if (host && !host.firstChild) {
			var stub = { getAttribute: function () { return 'name,dist,gain,alt,slope,slopeavg,date,time,moving,speed,speedmov,hr,cad,temp'; } }, data = null;
			try { data = dataFrame(inst, stub); } catch (e) { data = null; }
			if (data) { host.appendChild(data); }
		}
		if (!inst.popupBound) {
			inst.popupBound = true;
			global.addEventListener('beforeprint', function () {
				inst.map.invalidateSize();
				inst.fit();
				if (global.GPXTMCharts) { global.GPXTMCharts.refresh(inst); }
			});
		}
		inst.map.invalidateSize();
		inst.fit();
		if (global.GPXTMCharts) { global.GPXTMCharts.refresh(inst); }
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
			warn.textContent = 'Perlimpinpin TrackMap : le script chargé par cette page est en version ' + JS_VERSION + ', le plugin installé est en version ' + el.dataset.gpxtmver + '. Videz le cache du navigateur (Ctrl+F5) et celui du site ou de l\u2019hébergeur.';
			el.parentNode.insertBefore(warn, el);
		}
		if (!o.files.length && !o.photomap) { return; }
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
				if (o.tracks) { g.tracks.forEach(function (t) { t.color = o.tcols[ci % o.tcols.length].trim(); ci++; computeTrack(t, o.minspeed);
					if (o.esttime && !t.has.v) {
						var ea = activityOf(t, el.dataset.activity || 'auto'), adef = el.dataset.activitydefault;
						if (!ea && String(el.dataset.activity || 'auto').toLowerCase() === 'auto' && adef && adef !== 'none') { ea = adef; }
						estimateTrack(t, ea, o);
					}
					inst.tracks.push(t); }); }
				if (o.routes) { g.routes.forEach(function (r, i) { r.color = o.rcols[i % o.rcols.length].trim(); inst.routes.push(r); }); }
				if (o.wpts) { g.waypoints.forEach(function (w) { w.file = o.files[gi]; inst.waypoints.push(w); }); }
			});
			var photoBox = o.photomap ? document.getElementById(el.id + '_img') : null;
			if (!inst.tracks.length && !inst.routes.length && !inst.waypoints.length && !(photoBox && photoBox.querySelector('a[data-geo]'))) { el.innerHTML = '<p class="gpxtm-refused">' + esc(tr(o.photomap ? 'nophoto' : 'nodata')) + '</p>'; return; }
			draw(inst);
		});
	}

	function draw(inst) {
		var el = inst.el, o = inst.options;
		el.innerHTML = '';
		var mapOpts = { scrollWheelZoom: o.scrollzoom, zoomSnap: 0.25, zoomControl: false };
		if (o.maxzoom > 0) { mapOpts.maxZoom = o.maxzoom; }
		if (o.minzoom > 0) { mapOpts.minZoom = o.minzoom; }
		var map = L.map(el, mapOpts);
		L.control.zoom({ zoomInTitle: tr('zoomIn', 'Zoom in'), zoomOutTitle: tr('zoomOut', 'Zoom out') }).addTo(map);
		inst.map = map;
		L.control.scale({ imperial: false }).addTo(map);

		// Fonds de carte et calques
		var styleName = o.style, base = PROVIDERS[styleName] ? styleName : 'osm', baseLayers = {}, overlays = {}, firstOverlay = OVERLAYS[o.overlay] ? o.overlay : (OVERLAYS[styleName] ? styleName : null);
		var allowed = function (k) { return !o.maplist || o.maplist.indexOf(k) !== -1 || k === base || k === firstOverlay; };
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
				// Trace colorée : un segment par paire de points, aux extrémités arrondies pour que les virages restent lisses.
				// L'opacité s'applique à l'ensemble des segments (volet dédié) pour que les recouvrements ne fassent pas de points plus foncés.
				var colPane = map.getPane('gpxtmcol') || map.createPane('gpxtmcol'), colRend = map._gpxtmColRend || (map._gpxtmColRend = L.svg({ pane: 'gpxtmcol' }));
				colPane.style.zIndex = 405; colPane.style.opacity = o.topac;
				if (o.tcasing) {
					// Contour sous la trace : un seul trait un peu plus large, pour qu'elle ressorte sur tous les fonds de carte
					var cPane = map.getPane('gpxtmcase') || map.createPane('gpxtmcase'), cRend = map._gpxtmCaseRend || (map._gpxtmCaseRend = L.svg({ pane: 'gpxtmcase' }));
					cPane.style.zIndex = 402; cPane.style.opacity = 0.9;
					L.polyline(latlngs, { color: o.tcasing, weight: o.twidth + 3, opacity: 1, lineCap: 'round', lineJoin: 'round', interactive: false, renderer: cRend }).addTo(layer);
				}
				for (var i = 1; i < t.pts.length; i++) {
					var v = t.pts[i][scale.key], c = v === undefined ? t.color : scaleColor((v - scale.min) / (scale.max - scale.min));
					lines.push(L.polyline([latlngs[i - 1], latlngs[i]], { color: c, weight: o.twidth, opacity: 1, lineCap: 'round', lineJoin: 'round', renderer: colRend }));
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
		// Regroupement (Wpcluster=1) : les waypoints trop proches pour être distingués à l'échelle actuelle sont remplacés par une icône
		// portant leur nombre ; un clic zoome sur eux, et à l'échelle maximale ouvre la liste. Le regroupement se refait à chaque zoom.
		var wcl = (o.wpcluster && !pickMode) ? { layer: L.layerGroup().addTo(groups.wpts), items: [] } : null;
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
			if (wcl) {
				var rec = { w: w, m: m, lab: lab, label: label, hid: false };
				wcl.items.push(rec);
				if (lab) { m.on('click', function () { rec.hid = !rec.hid; if (rec.hid) { wcl.layer.removeLayer(lab); } else { wcl.layer.addLayer(lab); } diag.show(); }); }
				return;
			}
			var wgrp = pickMode ? (wptByFile[w.file] = wptByFile[w.file] || L.layerGroup()) : groups.wpts;
			wgrp.addLayer(m);
			if (lab) {
				wgrp.addLayer(lab);
				m.on('click', function () { if (wgrp.hasLayer(lab)) { wgrp.removeLayer(lab); } else { wgrp.addLayer(lab); } diag.show(); });
			}
		});
		if (wcl && wcl.items.length) {
			var drawWpts = function () {
				if (!map._loaded) { return; }  // le tracé se fait à l'affichage de la carte (événement « load »)
				wcl.layer.clearLayers();
				var groupsPx = [];
				wcl.items.forEach(function (it) {
					var pt = map.latLngToLayerPoint([it.w.lat, it.w.lon]);
					for (var k = 0; k < groupsPx.length; k++) {
						var c = groupsPx[k];
						if (Math.abs(c.pt.x - pt.x) < 26 && Math.abs(c.pt.y - pt.y) < 26) { c.items.push(it); return; }
					}
					groupsPx.push({ pt: pt, items: [it] });
				});
				groupsPx.forEach(function (c) {
					var n = c.items.length;
					if (n === 1) {
						wcl.layer.addLayer(c.items[0].m);
						if (c.items[0].lab && !c.items[0].hid) { wcl.layer.addLayer(c.items[0].lab); }
						return;
					}
					var lat = 0, lon = 0, lls = [];
					c.items.forEach(function (it) { lat += it.w.lat; lon += it.w.lon; lls.push([it.w.lat, it.w.lon]); });
					var cm = L.marker([lat / n, lon / n], { icon: icon('gpxtm-wcl', '<b style="color:#fff;font:bold 12px/1 Arial,sans-serif">' + n + '</b>'), keyboard: false });
					var lis = '', shown = 0;
					c.items.forEach(function (it) {
						if (shown++ < 15) { lis += '<li>' + (it.label ? esc(it.label) : '<em>' + it.w.lat.toFixed(5) + ', ' + it.w.lon.toFixed(5) + '</em>') + '</li>'; }
					});
					var list = '<strong>' + n + ' ' + esc(tr('waypoints')) + '</strong><ul style="margin:.3em 0 0 1.1em;padding:0">' + lis + (n > 15 ? '<li>…</li>' : '') + '</ul>';
					cm.on('click', function () {
						var bnd = L.latLngBounds(lls).pad(0.2), cur = map.getZoom(), top = map.getMaxZoom();
						if (!isFinite(top)) { top = 19; }
						if (cur < top && map.getBoundsZoom(bnd) > cur) { map.fitBounds(bnd, { maxZoom: top }); }
						else { L.popup({ offset: [0, -8] }).setLatLng(cm.getLatLng()).setContent(list).openOn(map); }
					});
					wcl.layer.addLayer(cm);
				});
			};
			map.whenReady(drawWpts);
			map.on('zoomend', drawWpts);
		}

		// Administrateurs : résumé des waypoints lus (aide au diagnostic quand rien ne s'affiche)
		if (el.dataset.gpxtmver && inst.waypoints.length) {
			var withText = inst.waypoints.filter(function (w) { return w.name || w.cmt || w.desc; }).length;
			var first = inst.waypoints[0];
			var info = document.createElement('div');
			info.className = 'alert alert-info';
			info.textContent = 'Perlimpinpin TrackMap (visible des administrateurs) : ' + inst.waypoints.length + ' waypoint(s) lus, ' + withText + ' avec un texte ; Shwplabel=' + (o.sw.shwplabel ? 'oui' : 'non') +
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
				inst.photoBounds = L.latLngBounds(photos.map(function (ph) { return [ph.lat, ph.lon]; }));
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
							html = '<a href="' + esc(ph.src) + '" class="gpxtm-zoom"><img src="' + esc(ph.src) + '" alt="' + esc(ph.cap) + '" style="width:' + o.thumb + 'px!important;max-width:none!important;height:auto!important;display:block;margin:0!important"></a>' + (ph.cap ? '<div>' + esc(ph.cap) + '</div>' : '');
						} else {
							var cols = Math.min(4, n);
							html = '<div style="display:grid;grid-template-columns:repeat(' + cols + ',80px);gap:4px;width:' + (cols * 80 + (cols - 1) * 4) + 'px">';
							c.items.forEach(function (ph) {
								html += '<a href="' + esc(ph.src) + '" class="gpxtm-zoom" title="' + esc(ph.cap) + '"><img src="' + esc(ph.src) + '" alt="' + esc(ph.cap) + '" style="width:80px!important;height:60px!important;max-width:none!important;object-fit:cover;display:block;margin:0!important;padding:0!important;border:0!important"></a>';
							});
							html += '</div>';
						}
						var inner = n === 1 ? camera : '<b style="color:#fff;font:bold 12px/1 Arial,sans-serif">' + n + '</b>';
						L.marker([lat, lon], { icon: icon('gpxtm-photo', inner) }).bindPopup(html, { minWidth: n === 1 ? o.thumb : Math.min(4, n) * 84 - 4, maxWidth: 400, maxHeight: 320, className: 'gpxtm-photopop' }).addTo(photoLayer);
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
		// initial = true au premier affichage : le niveau de zoom demandé (Zoom) s'applique alors, centré sur le point donné ou sur la trace ;
		// le bouton « Recentrer » ramène toujours à l'ensemble du GPX
		function fit(initial) {
			var startZoom = (initial && o.zoom > 0) ? Math.min(Math.max(o.zoom, o.minzoom > 0 ? o.minzoom : 0), o.maxzoom > 0 ? o.maxzoom : 99) : 0;
			if (inst.selected >= 0) {
				var sb = inst.tracks[inst.selected].layer.getBounds();
				if (sb.isValid()) { map.fitBounds(sb, { padding: [20, 20], animate: false }); return; }
			}
			if (o.center && isFinite(o.center[0]) && isFinite(o.center[1])) {
				if (startZoom) { map.setView([o.center[0], o.center[1]], startZoom, { animate: false }); return; }
				var r = (o.center[2] || 1) * 1000;
				map.fitBounds(L.latLng(o.center[0], o.center[1]).toBounds(r * 2), { animate: false });
				return;
			}
			var b = all.getBounds();
			// Carte de photos sans trace : la carte se cadre sur les photos
			if (!b.isValid() && inst.photoBounds) { map.fitBounds(inst.photoBounds, { padding: [30, 30], maxZoom: 15, animate: false }); return; }
			if (!b.isValid() && wcl && wcl.items.length) { b = L.latLngBounds(wcl.items.map(function (it) { return [it.w.lat, it.w.lon]; })); }
			else if (!b.isValid() && groups.wpts.getLayers().length) { b = L.featureGroup(groups.wpts.getLayers()).getBounds(); }
			if (startZoom) { map.setView(b.isValid() ? b.getCenter() : [46.6, 2.4], startZoom, { animate: false }); return; }
			if (b.isValid()) { map.fitBounds(b, pickMode ? { paddingTopLeft: [30, 50], paddingBottomRight: [30, 30], animate: false } : { padding: [20, 20], animate: false }); } else { map.setView([46.6, 2.4], 5); }
		}
		fit(true);
		inst.fit = function () { fit(false); };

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
		if (o.printbtn) {
			buttonControl(map, 'topleft', tr('print', 'Imprimer / PDF'), '<svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true"><path d="M6 9V3h12v6M6 18H3v-8h18v8h-3M6 14h12v7H6z" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/></svg>', function () { printSheet(inst); });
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

		// Tronçon sélectionné sur un graphique : surligné sur la carte, avec ses chiffres
		var hlLayer = null;
		inst.clearHighlight = function () { if (hlLayer) { hlLayer.remove(); hlLayer = null; } };
		inst.highlight = function (pts, html) {
			inst.clearHighlight();
			if (!pts || pts.length < 2) { return; }
			var ll = pts.map(function (p) { return [p.lat, p.lon]; });
			var top = L.polyline(ll, { color: '#ffd400', weight: 5, opacity: 0.95, interactive: false });
			hlLayer = L.layerGroup([L.polyline(ll, { color: '#000', weight: 9, opacity: 0.45, interactive: false }), top]).addTo(map);
			if (html) { top.bindTooltip(html, { permanent: true, direction: 'top', className: 'gpxtm-follow' }).openTooltip(); }
		};

		// Graphiques
		if (global.GPXTMCharts) { global.GPXTMCharts.initAll(inst); }

		applyFrames(inst, o);
		trackInfoBar(inst);
		if (o.replay && !pickMode && !inst.replay) { replayBar(inst); }
		if (el.dataset.popupsheet === '1') { popupSheet(inst); }
		el.dispatchEvent(new CustomEvent('gpxtm:tracks', { bubbles: true, detail: { tracks: inst.tracks, routes: inst.routes, waypoints: inst.waypoints, map: map, instance: inst, options: o } }));
		if (el.dataset.tracktable === '1' && !inst.tableDone && inst.tracks.length) {
			// Une copie personnalisée (ancienne) du modèle « dossier » a pu dessiner la liste simple : le nouveau tableau la remplace
			var tblHost = el.id ? document.getElementById(el.id + 'list') : null;
			if (!tblHost) { tblHost = document.createElement('div'); tblHost.className = 'gpxtm-ttablehost'; el.parentNode.insertBefore(tblHost, el.nextSibling); }
			trackTable(inst, tblHost);
		}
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
			if (o.legendBelowFrame) { frameBox(inst, host, o.legendBelowFrameColor, o.legendBelowFrameW, o.legendBelowFrameR); }
			return;
		}
		var Ctl = L.Control.extend({
			options: { position: 'bottomleft' },
			onAdd: function () {
				var box = L.DomUtil.create('div', 'gpxtm-legend');
				build(box);
				if (o.legendFrame) { frameBox(inst, box, o.legendFrameColor, o.legendFrameW, o.legendFrameR); }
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
	// Indice de difficulté : effort brut (distance et dénivelé positif, selon l'activité) converti en indice, puis en six niveaux
	// ---------------------------------------------------------------------------------------------
	var DIFF_COLORS = ['#f5c400', '#2e9e4f', '#1f6fd1', '#d62828', '#7b2fbe', '#111111'];
	var DIFF_TYPES = {
		road_biking: 'road', road_cycling: 'road', cycling_road: 'road', road: 'road', biking_road: 'road',
		gravel_cycling: 'gravel', gravel_biking: 'gravel', gravel: 'gravel',
		mountain_biking: 'mtb', e_mountain_biking: 'mtb', mtb: 'mtb', mountain_bike: 'mtb', mountain_cycling: 'mtb',
		hiking: 'hike', walking: 'hike', nordic_walking: 'hike', trekking: 'hike', hike: 'hike', walk: 'hike', casual_walking: 'hike', speed_walking: 'hike',
		running: 'run', trail_running: 'run', run: 'run', treadmill_running: 'run', track_running: 'run'
	};

	// Liste de nombres « a,b » ; valeurs par défaut si le texte est absent ou incomplet
	function numList(str, def) {
		var out = String(str || '').split(',').map(function (v) { return parseFloat(v); });
		if (out.length < def.length || out.some(function (v) { return !isFinite(v); })) { return def.slice(); }
		return out.slice(0, def.length);
	}

	function diffConfig(d) {
		var lv = numList(d.difflevels, [35, 80, 180, 250, 600]);
		for (var k = 1; k < lv.length; k++) { if (lv[k] <= lv[k - 1]) { lv = [35, 80, 180, 250, 600]; break; } }
		return {
			road: numList(d.diffroad, [0.425, 0.034]),
			hike: numList(d.diffhike, [1.794, 0.073]),
			curve: numList(d.diffcurve, [0.0519, 1.858]),
			gravel: num(d.diffgravel, 1.15),
			mtb: num(d.diffmtb, 1.25),
			run: num(d.diffrun, 1),
			levels: lv
		};
	}

	// Activité d'une trace : celle de la balise, sinon le type écrit dans le fichier GPX ('' si elle est inconnue)
	function activityOf(t, wanted) {
		wanted = String(wanted || 'auto').toLowerCase();
		if (wanted !== 'auto') { return wanted; }
		return DIFF_TYPES[String(t.type || '').toLowerCase().replace(/[^a-z]+/g, '_')] || '';
	}

	// Effort brut, indice et niveau (0 à 5) pour une distance en km et un dénivelé positif en m
	function difficultyOf(km, gain, act, cfg) {
		var base = (act === 'hike' || act === 'run') ? cfg.hike : cfg.road;
		var effort = base[0] * km + base[1] * gain;
		if (act === 'gravel') { effort *= cfg.gravel; } else if (act === 'mtb') { effort *= cfg.mtb; } else if (act === 'run') { effort *= cfg.run; }
		var index = Math.round(cfg.curve[0] * Math.pow(Math.max(effort, 0), cfg.curve[1])), level = 0;
		while (level < cfg.levels.length && index >= cfg.levels[level]) { level++; }
		return { effort: effort, index: index, level: level };
	}

	// Position du repère sur l'échelle de six segments égaux (0 à 100 %)
	function diffMarker(index, level, cfg) {
		var lo = level === 0 ? 0 : cfg.levels[level - 1], hi = level < cfg.levels.length ? cfg.levels[level] : lo * 2;
		var f = hi > lo ? Math.max(0, Math.min(1, (index - lo) / (hi - lo))) : 0.5;
		return Math.min(99, Math.max(1, (level + f) / 6 * 100));
	}

	// Étiquettes des seuils sous l'échelle : « < 35 », « 35–79 », …, « 600 + »
	function diffThresholds(cfg) {
		var lv = cfg.levels, out = ['< ' + lv[0]], k;
		for (k = 1; k < lv.length; k++) { out.push(lv[k - 1] + '–' + (lv[k] - 1)); }
		out.push(lv[lv.length - 1] + ' +');
		return out;
	}

	// ---------------------------------------------------------------------------------------------
	// Cadres au-dessus de la carte : « Parcours » (données, à gauche) et « Difficulté » (à droite) ; un seul cadre occupe toute la largeur
	// ---------------------------------------------------------------------------------------------
	function el(tag, cls, text) {
		var e = document.createElement(tag);
		if (cls) { e.className = cls; }
		if (text !== undefined) { e.textContent = text; }
		return e;
	}

	function dataFrame(inst, box) {
		var items = String(box.getAttribute('data-items') || 'dist,gain,alt,slope,date,hr,cad,temp').split(',');
		function on(key) { return items.indexOf(key) !== -1; }
		var frame = el('div', 'gpxtm-box gpxtm-data'), many = inst.tracks.length > 1, shown = 0;
		frame.appendChild(el('div', 'gpxtm-bt', tr('dataTitle', 'Parcours')));
		inst.tracks.forEach(function (t) {
			var s = t.stats || {}, blk = el('div', 'gpxtm-dtrk'), tiles = el('div', 'gpxtm-tiles');
			blk.style.setProperty('--tc', t.color || '#3e90c7');
			function tile(label, value) {
				var d = el('div', 'gpxtm-tile');
				d.appendChild(el('small', '', label));
				d.appendChild(el('b', '', value));
				tiles.appendChild(d);
				return d;
			}
			if (on('name') && t.name) { blk.appendChild(el('div', 'gpxtm-dname', t.name)); }
			if (on('cmt') && t.cmt) { blk.appendChild(el('div', 'gpxtm-dtext', t.cmt)); }
			if (on('desc') && t.desc) { blk.appendChild(el('div', 'gpxtm-dtext', t.desc)); }
			if (on('dist') && s.dist !== undefined) { tile(tr('dist'), fmtNum(s.dist, 2) + ' km'); }
			if (on('gain') && s.gain !== undefined) { tile(tr('gain'), '+' + Math.round(s.gain) + ' m / -' + Math.round(s.loss) + ' m'); }
			if (on('alt') && s.hmin !== undefined) { tile(tr('alt'), Math.round(s.hmin) + ' / ' + Math.round(s.hmax) + ' m'); }
			if (on('slope') && s.smin !== undefined) { tile(tr('slope'), fmtNum(s.smin, 1) + ' % / ' + fmtNum(s.smax, 1) + ' %'); }
			if (on('slopeavg') && (s.savgUp !== undefined || s.savgDown !== undefined)) {
				var sa = [];
				if (s.savgUp !== undefined) { sa.push('+' + fmtNum(s.savgUp, 1) + ' %'); }
				if (s.savgDown !== undefined) { sa.push(fmtNum(s.savgDown, 1) + ' %'); }
				tile(tr('slopeavg'), sa.join(' / '));
			}
			if (on('date') && s.t0 !== undefined) { tile(tr('start'), fmtDate(s.t0)); }
			if (on('time') && s.dur !== undefined) { tile(tr('dur'), fmtDur(s.dur)); }
			if (s.dur === undefined && s.est) {
				var te = tile(tr('estdur', 'Durée estimée'), '\u2248 ' + fmtEst(s.est.dur));
				te.title = String(tr('estTip', 'Estimation d’après la distance, le dénivelé et l’activité (%s), sans les arrêts.')).replace('%s', tr('act' + s.est.act, s.est.act)) + (s.est.flat ? ' ' + tr('estFlat', 'Altitudes absentes : estimée à plat.') : '');
			}
			if (on('moving') && s.durMoving !== undefined) { tile(tr('moving'), fmtDur(s.durMoving)); }
			if (on('speed') && s.vavg !== undefined) { tile(tr('avgspeed'), fmtNum(s.vavg, 1) + ' km/h'); }
			if (on('speedmov') && s.vavgMoving !== undefined) { tile(tr('avgspeedmov'), fmtNum(s.vavgMoving, 1) + ' km/h'); }
			if (on('pace') && s.vavg > 0) { tile(tr('avgpace'), fmtPace(s.vavg)); }
			if (on('pacemov') && s.vavgMoving > 0) { tile(tr('avgpacemov'), fmtPace(s.vavgMoving)); }
			if (on('hr') && s.hrAvg !== undefined) { tile('Ø ' + tr('hr'), String(Math.round(s.hrAvg))); }
			if (on('cad') && s.cadAvg !== undefined) { tile('Ø ' + tr('cad'), String(Math.round(s.cadAvg))); }
			if (on('temp') && s.atempAvg !== undefined) { tile('Ø ' + tr('temp'), Math.round(s.atempAvg) + ' °C'); }
			if (blk.childNodes.length || tiles.childNodes.length) {
				if (tiles.childNodes.length) { blk.appendChild(tiles); }
				if (many) { blk.className += ' gpxtm-dmany'; }
				frame.appendChild(blk);
				if (!shown) { frame.style.setProperty('--tc', t.color || '#3e90c7'); }
				shown++;
			}
		});
		return shown ? frame : null;
	}

	function diffFrame(inst, box) {
		var d = inst.el.dataset, cfg = diffConfig(d), wanted = d.activity || 'auto', admin = box.getAttribute('data-diffdiag') === '1' || d.diffdiag === '1';
		var frame = el('div', 'gpxtm-box gpxtm-diff'), many = inst.tracks.length > 1, shown = 0, notes = [], first = -1;
		inst.tracks.forEach(function (t) {
			var s = t.stats || {}, act = activityOf(t, wanted);
			if (!act && wanted.toLowerCase() === 'auto' && d.activitydefault && d.activitydefault !== 'none') { act = d.activitydefault; }
			if (s.dist === undefined || s.gain === undefined) { notes.push((t.name || t.file || '') + ' : ' + tr('diffNoData', 'distance ou d\u00e9nivel\u00e9 introuvable dans le fichier')); return; }
			if (!act || ['road', 'gravel', 'mtb', 'hike', 'run'].indexOf(act) === -1) {
				notes.push((t.name || t.file || '') + ' : ' + String(tr('diffNoAct', 'type d’activité inconnu (%s) : ajoutez activity=road, gravel, mtb, hike ou run dans la balise')).replace('%s', t.type || '—'));
				return;
			}
			var r = difficultyOf(s.dist, s.gain, act, cfg), blk = el('div', 'gpxtm-dtrk gpxtm-dlevel');
			blk.setAttribute('data-l', String(r.level + 1));
			blk.style.setProperty('--lc', DIFF_COLORS[r.level]);
			if (many) { blk.appendChild(el('div', 'gpxtm-dname', t.name || t.file || '')); blk.className += ' gpxtm-dmany'; blk.style.setProperty('--tc', t.color || '#888'); }
			var top = el('div', 'gpxtm-dtop'), who = el('div', 'gpxtm-dwho'), lvName = tr('lvl' + (r.level + 1), ['Très facile', 'Facile', 'Moyen', 'Difficile', 'Très difficile', 'Extrême'][r.level]);
			// « Difficulté » suivi de six étoiles : autant d'étoiles de la couleur du niveau que le niveau (1 = très facile … 6 = extrême), les autres en gris clair
			var full = tr('pill' + (r.level + 1), tr('diffTitle', 'Difficulté') + ' ' + lvName.toLowerCase()), stars = el('span', 'gpxtm-stars'), q;
			who.appendChild(el('span', 'gpxtm-pill', tr('diffTitle', 'Difficulté')));
			stars.setAttribute('role', 'img'); stars.setAttribute('aria-label', full + ' (' + (r.level + 1) + '/6)'); stars.title = full;
			for (q = 0; q < 6; q++) { stars.appendChild(el('span', q <= r.level ? 'gpxtm-star on' : 'gpxtm-star', '\u2605')); }
			who.appendChild(stars);
			top.appendChild(el('div', 'gpxtm-dact', tr('act' + act, act)));
			top.appendChild(who);
			top.appendChild(el('div', 'gpxtm-dnum', String(r.index)));
			blk.appendChild(top);
			var sw = el('div', 'gpxtm-dscale'), scale = el('div', 'gpxtm-scale'), mk = el('span', 'gpxtm-mark'), k;
			mk.style.left = diffMarker(r.index, r.level, cfg).toFixed(2) + '%';
			scale.appendChild(mk);
			for (k = 0; k < 6; k++) { var seg = el('i'); seg.style.background = DIFF_COLORS[k]; scale.appendChild(seg); }
			sw.appendChild(scale);
			var ticks = el('div', 'gpxtm-ticks');
			diffThresholds(cfg).forEach(function (txt) { ticks.appendChild(el('span', '', txt)); });
			sw.appendChild(ticks);
			blk.appendChild(sw);
			frame.appendChild(blk);
			if (first < 0) { first = r.level; frame.style.setProperty('--lc', DIFF_COLORS[r.level]); }
			shown++;
		});
		if (!shown) {
			// Pas de niveau : rien n'est affiché, sauf pour un administrateur (diagnostic) qui voit la cause
			if (admin && notes.length) {
				var warn = el('div', 'gpxtm-box gpxtm-diffwarn');
				warn.appendChild(el('div', 'gpxtm-bt', tr('diffTitle', 'Difficulté')));
				notes.forEach(function (n) { warn.appendChild(el('div', 'gpxtm-dtext', n)); });
				return warn;
			}
			return null;
		}
		return frame;
	}

	// ---- Tableau des traces d'un dossier : triable, filtrable (activité, niveau de difficulté, nom) ----
	function ttDate(ms) {
		if (!ms) { return ''; }
		try { return new Date(ms).toLocaleDateString(CFG.lang || undefined, { year: 'numeric', month: '2-digit', day: '2-digit' }); } catch (e) { return new Date(ms).toISOString().slice(0, 10); }
	}
	function ttDur(sec) {
		if (!(sec > 0)) { return ''; }
		sec = Math.round(sec);
		var h = Math.floor(sec / 3600), m = Math.round((sec % 3600) / 60);
		if (m === 60) { h++; m = 0; }
		return h > 0 ? h + ' h ' + (m < 10 ? '0' : '') + m : m + ' min';
	}
	function trackTable(inst, host) {
		var d = inst.el.dataset, cfg = diffConfig(d), wanted = d.activity || 'auto', all = ['name', 'date', 'act', 'dist', 'gain', 'dur', 'diff', 'gpx'];
		var cols = (d.tablecols || all.join(',')).toLowerCase().split(',').map(function (c) { return c.trim(); }).filter(function (c, i, a) { return all.indexOf(c) !== -1 && a.indexOf(c) === i; });
		if (!cols.length) { cols = all.slice(); }
		var sortKey = all.indexOf(d.tablesort) !== -1 && d.tablesort !== 'act' && d.tablesort !== 'gpx' ? d.tablesort : '', sortDir = d.tabledesc === '1' ? -1 : 1;
		var base = (inst.el.parentNode && inst.el.parentNode.getAttribute('data-base')) || d.base || '';
		var ACTS = ['road', 'gravel', 'mtb', 'hike', 'run'];
		var rows = inst.tracks.map(function (t, i) {
			var s = t.stats || {}, act = activityOf(t, wanted), r = null;
			if (!act && String(wanted).toLowerCase() === 'auto' && d.activitydefault && d.activitydefault !== 'none') { act = d.activitydefault; }
			if (ACTS.indexOf(act) === -1) { act = ''; }
			if (act && s.dist !== undefined && s.gain !== undefined) { r = difficultyOf(s.dist, s.gain, act, cfg); }
			return { t: t, i: i, name: t.name || t.file || ('#' + (i + 1)), date: s.t0 || 0, act: act, dist: s.dist, gain: s.gain, dur: s.dur !== undefined ? s.dur : (s.est ? s.est.dur : undefined), estimated: s.dur === undefined && !!s.est, dif: r, tr: null };
		});
		var LV = [1, 2, 3, 4, 5, 6].map(function (n) { return tr('lvl' + n, ['Très facile', 'Facile', 'Moyen', 'Difficile', 'Très difficile', 'Extrême'][n - 1]); });
		var wrap = el('div', 'gpxtm-ttable'), state = { q: '', act: '', lvl: '' };
		wrap.style.setProperty('--tc', (inst.tracks[0] && inst.tracks[0].color) || '#3e90c7');
		var count = el('div', 'gpxtm-tcount');

		// Barre de filtres
		if (d.tablefilter !== '0') {
			var bar = el('div', 'gpxtm-tbar'), q = document.createElement('input'), sa = document.createElement('select'), sl = document.createElement('select');
			q.type = 'search'; q.placeholder = tr('tblSearch', 'Rechercher une trace'); q.setAttribute('aria-label', q.placeholder);
			function opt(sel, v, txt) { var o = document.createElement('option'); o.value = v; o.textContent = txt; sel.appendChild(o); }
			if (cols.indexOf('act') !== -1) {
				opt(sa, '', tr('tblAllAct', 'Toutes les activités'));
				ACTS.forEach(function (a) { if (rows.some(function (r) { return r.act === a; })) { opt(sa, a, tr('act' + a, a)); } });
				if (rows.some(function (r) { return !r.act; })) { opt(sa, '-', tr('tblUnknown', 'Activité inconnue')); }
				sa.setAttribute('aria-label', tr('tblAct', 'Activité'));
				if (sa.options.length > 2) { bar.appendChild(sa); }
			}
			if (cols.indexOf('diff') !== -1) {
				opt(sl, '', tr('tblAllLvl', 'Toutes les difficultés'));
				LV.forEach(function (n, k) { if (rows.some(function (r) { return r.dif && r.dif.level === k; })) { opt(sl, String(k), n); } });
				sl.setAttribute('aria-label', tr('diffTitle', 'Difficulté'));
				if (sl.options.length > 2) { bar.appendChild(sl); }
			}
			bar.insertBefore(q, bar.firstChild);
			bar.appendChild(count);
			wrap.appendChild(bar);
			q.addEventListener('input', function () { state.q = q.value.trim().toLowerCase(); render(); });
			sa.addEventListener('change', function () { state.act = sa.value; render(); });
			sl.addEventListener('change', function () { state.lvl = sl.value; render(); });
		}

		// Tableau
		var scroll = el('div', 'gpxtm-tscroll'), table = document.createElement('table'), thead = document.createElement('thead'), hr = document.createElement('tr'), body = document.createElement('tbody'), foot = document.createElement('tfoot');
		var HEAD = { name: tr('tblName', 'Parcours'), date: tr('tblDate', 'Date'), act: tr('tblAct', 'Activité'), dist: tr('dist', 'Distance') + ' (km)', gain: tr('gain', 'Dénivelé') + ' (m)', dur: tr('dur', 'Durée'), diff: tr('diffTitle', 'Difficulté'), gpx: 'GPX' };
		var NUM = { dist: 1, gain: 1, dur: 1 }, ths = {};
		hr.appendChild(el('th', 'gpxtm-tsw'));
		cols.forEach(function (c) {
			var th = el('th', NUM[c] ? 'num' : '');
			if (c === 'gpx' || c === 'act') { th.textContent = HEAD[c]; } else {
				var b = el('button', '', HEAD[c]); b.type = 'button'; th.appendChild(b); th.setAttribute('aria-sort', 'none');
				b.addEventListener('click', function () { if (sortKey === c) { sortDir = -sortDir; } else { sortKey = c; sortDir = (c === 'name') ? 1 : -1; } render(); });
			}
			ths[c] = th; hr.appendChild(th);
		});
		thead.appendChild(hr); table.appendChild(thead);
		rows.forEach(function (r) {
			var tr_ = document.createElement('tr'), sw = el('td', 'gpxtm-tsw'), dot = el('span', 'sw');
			dot.style.background = r.t.color || '#888'; sw.appendChild(dot); tr_.appendChild(sw);
			cols.forEach(function (c) {
				var td = el('td', NUM[c] ? 'num' : '');
				if (c === 'name') {
					td.className = 'gpxtm-tname';
					var nb = document.createElement('button'); nb.type = 'button'; nb.className = 'gpxtm-tlink'; nb.textContent = r.name; nb.title = tr('tblZoom', 'Centrer la carte sur la trace complète');
					nb.addEventListener('click', function (e) { e.stopPropagation(); go(); }); td.appendChild(nb);
				}
				else if (c === 'date') { td.textContent = ttDate(r.date); }
				else if (c === 'act') { td.textContent = r.act ? tr('act' + r.act, r.act) : '\u2014'; }
				else if (c === 'dist') { td.textContent = r.dist !== undefined ? fmtNum(r.dist, 2) : ''; }
				else if (c === 'gain') { td.textContent = r.gain !== undefined ? '+' + Math.round(r.gain) + ' / -' + Math.round(r.t.stats.loss || 0) : ''; }
				else if (c === 'dur') { td.textContent = r.dur > 0 ? (r.estimated ? '\u2248 ' + fmtEst(r.dur) : ttDur(r.dur)) : ''; if (r.estimated) { td.title = tr('estdur', 'Durée estimée'); td.className += ' gpxtm-test'; } }
				else if (c === 'diff') {
					td.className = 'gpxtm-tdiff';
					if (r.dif) {
						var full = tr('pill' + (r.dif.level + 1), tr('diffTitle', 'Difficulté') + ' ' + LV[r.dif.level].toLowerCase()), stars = el('span', 'gpxtm-stars'), k;
						stars.style.setProperty('--lc', DIFF_COLORS[r.dif.level]); stars.setAttribute('role', 'img'); stars.setAttribute('aria-label', full + ' (' + (r.dif.level + 1) + '/6)'); stars.title = full + ' \u2014 ' + r.dif.index;
						for (k = 0; k < 6; k++) { stars.appendChild(el('span', k <= r.dif.level ? 'gpxtm-star on' : 'gpxtm-star', '\u2605')); }
						td.appendChild(stars); td.appendChild(el('span', 'gpxtm-tidx', String(r.dif.index)));
					} else { td.textContent = '\u2014'; }
				}
				else if (c === 'gpx' && r.t.file) {
					var a = document.createElement('a'); a.href = base + r.t.file.split('/').map(encodeURIComponent).join('/'); a.setAttribute('download', ''); a.textContent = r.t.file.split('/').pop();
					a.addEventListener('click', function (e) { e.stopPropagation(); }); td.appendChild(a);
				}
				tr_.appendChild(td);
			});
			tr_.className = 'pick'; tr_.tabIndex = 0;
			function go() {
				if (inst.pickMode && inst.select) { inst.select(r.i); return; }
				if (!inst.map || !r.t.pts || !r.t.pts.length) { return; }
				var ll = r.t.pts.map(function (p) { return [p.lat, p.lon]; }), bb = L.latLngBounds(ll);
				if (bb.isValid()) { inst.map.fitBounds(bb, { padding: [20, 20] }); inst.el.scrollIntoView && inst.el.scrollIntoView({ block: 'nearest', behavior: 'smooth' }); }
			}
			tr_.addEventListener('click', go);
			tr_.addEventListener('keydown', function (e) { if (e.key === 'Enter') { go(); } });
			r.tr = tr_; body.appendChild(tr_);
		});
		table.appendChild(body);
		var fr = document.createElement('tr'); fr.appendChild(el('td', 'gpxtm-tsw'));
		var fcell = {}; cols.forEach(function (c) { var td = el('td', NUM[c] ? 'num' : ''); fcell[c] = td; fr.appendChild(td); });
		foot.appendChild(fr); table.appendChild(foot);
		var none = el('p', 'gpxtm-tnone', tr('tblNone', 'Aucune trace ne correspond aux filtres.')); none.hidden = true;
		scroll.appendChild(table); wrap.appendChild(scroll); wrap.appendChild(none);

		function value(r, c) {
			if (c === 'name') { return r.name.toLowerCase(); }
			if (c === 'diff') { return r.dif ? r.dif.index : undefined; }
			return r[c] || (r[c] === 0 ? 0 : undefined);
		}
		function render() {
			var shown = rows.filter(function (r) {
				if (state.q && r.name.toLowerCase().indexOf(state.q) === -1) { return false; }
				if (state.act === '-' ? r.act !== '' : (state.act && r.act !== state.act)) { return false; }
				if (state.lvl !== '' && !(r.dif && String(r.dif.level) === state.lvl)) { return false; }
				return true;
			});
			if (sortKey) {
				shown.sort(function (a, b) {
					var x = value(a, sortKey), y = value(b, sortKey);
					if (x === undefined && y === undefined) { return a.i - b.i; }
					if (x === undefined) { return 1; }
					if (y === undefined) { return -1; }
					return (x < y ? -1 : x > y ? 1 : a.i - b.i) * sortDir;
				});
			} else { shown.sort(function (a, b) { return a.i - b.i; }); }
			rows.forEach(function (r) { r.tr.hidden = true; });
			shown.forEach(function (r) { r.tr.hidden = false; body.appendChild(r.tr); });
			cols.forEach(function (c) { if (ths[c]) { ths[c].setAttribute('aria-sort', c === sortKey ? (sortDir > 0 ? 'ascending' : 'descending') : 'none'); } });
			var km = 0, up = 0, dn = 0, secs = 0, anyEst = false;
			shown.forEach(function (r) { if (r.estimated) { anyEst = true; } km += r.dist || 0; up += r.gain || 0; dn += (r.t.stats && r.t.stats.loss) || 0; secs += r.dur || 0; });
			count.textContent = String(tr('tblCount', '%1 sur %2')).replace('%1', shown.length).replace('%2', rows.length);
			cols.forEach(function (c) { fcell[c].textContent = ''; });
			var first = cols[0];
			fcell[first].textContent = shown.length + ' GPX';
			if (fcell.dist) { fcell.dist.textContent = fmtNum(km, 2); }
			if (fcell.gain) { fcell.gain.textContent = '+' + Math.round(up) + ' / -' + Math.round(dn); }
			if (fcell.dur) { fcell.dur.textContent = anyEst ? (secs > 0 ? '\u2248 ' + fmtEst(secs) : '') : ttDur(secs); }
			none.hidden = shown.length > 0;
			table.hidden = shown.length === 0;
		}
		render();
		inst.el.addEventListener('gpxtm:select', function (e) { rows.forEach(function (r) { r.tr.classList.toggle('sel', r.i === e.detail.index); }); });
		host.innerHTML = ''; host.appendChild(wrap);
		inst.tableDone = true;
		return wrap;
	}


	// Liserés de la carte, des graphiques et des légendes : couleur choisie, sinon couleur de la première trace
	function frameBox(inst, box, color, w, r) {
		if (!box) { return; }
		var first = inst.tracks[0] || inst.routes[0];
		box.style.boxSizing = 'border-box'; box.style.border = w + 'px solid ' + (color || (first && first.color) || '#3e90c7');
		box.style.borderRadius = r + 'px'; box.style.overflow = 'hidden';
	}

	function applyFrames(inst, o) {
		if (o.mapFrame) { frameBox(inst, inst.el, o.mapFrameColor, o.mapFrameW, o.mapFrameR); }
		if (o.chartFrame) {
			['hp', 'sp', 'vp', 'cp'].forEach(function (k) {
				var box = document.getElementById(inst.el.id + '_' + k);
				if (box && box.getAttribute('data-gpxtm-chart')) { frameBox(inst, box, o.chartFrameColor, o.chartFrameW, o.chartFrameR); }
			});
		}
	}

	function trackInfoBar(inst) {
		var box = document.getElementById(inst.el.id + 'trackinfo');
		if (!box) { return; }
		var showInfo = box.getAttribute('data-info') !== '0', showDiff = box.getAttribute('data-diff') === '1';
		box.innerHTML = '';
		var wrap = el('div', 'gpxtm-top'), data = showInfo ? dataFrame(inst, box) : null, diff = showDiff ? diffFrame(inst, box) : null;
		var fo = inst.options || {};
		// Liseré des données du parcours et du cadre Difficulté (couleur vide : trace pour les données, niveau pour la difficulté)
		[data, diff].forEach(function (f, i) {
			if (!f) { return; }
			var on = i === 0 ? fo.infoFrame : fo.diffFrame;
			if (on === false) { f.className += ' gpxtm-plain'; return; }
			var w = i === 0 ? fo.infoFrameW : fo.diffFrameW, r = i === 0 ? fo.infoFrameR : fo.diffFrameR, c = i === 0 ? fo.infoFrameColor : fo.diffFrameColor;
			f.style.borderWidth = w + 'px'; f.style.borderRadius = r + 'px';
			if (c) { f.style.borderColor = c; }
		});
		if (data) { wrap.appendChild(data); }
		if (diff) { wrap.appendChild(diff); }
		if (wrap.childNodes.length) { box.appendChild(wrap); }
	}

	// ---------------------------------------------------------------------------------------------
	// Démarrage
	// ---------------------------------------------------------------------------------------------

	function start() {
		loadCfg();
		Array.prototype.forEach.call(document.querySelectorAll('.gpxtm-map'), build);
	}
	// Agrandissement des photos dans la page (fenêtre superposée) : photos de la carte et photos sous la carte.
	// Les photos d'un même groupe (sous la carte, ou dans une même fenêtre de la carte) forment une galerie :
	// flèches à l'écran, touches gauche et droite, glissement du doigt. Clic sur le fond, sur la croix ou touche Échap pour fermer.
	// Écouteur en phase de capture : les fenêtres de Leaflet bloquent la propagation des clics.
	function gpxtmLightbox(items, start) {
		var cur = start, box = document.createElement('div');
		box.setAttribute('role', 'dialog');
		box.style.cssText = 'position:fixed;inset:0;z-index:100000;background:rgba(0,0,0,.88);display:flex;flex-direction:column;align-items:center;justify-content:center;padding:2vh 2vw;cursor:zoom-out';
		var img = document.createElement('img');
		img.style.cssText = 'max-width:90vw;max-height:84vh;width:auto;height:auto;object-fit:contain;box-shadow:0 0 20px #000;cursor:default';
		box.appendChild(img);
		var cap = document.createElement('div');
		cap.style.cssText = 'color:#fff;margin-top:.6em;font:16px Arial,sans-serif;text-align:center';
		box.appendChild(cap);
		var cnt = document.createElement('div');
		cnt.style.cssText = 'color:#ccc;margin-top:.3em;font:13px Arial,sans-serif;text-align:center';
		box.appendChild(cnt);
		function btn(txt, css, label) {
			var e = document.createElement('div');
			e.textContent = txt;
			e.setAttribute('role', 'button');
			e.setAttribute('aria-label', label);
			e.title = label;
			e.style.cssText = 'position:absolute;color:#fff;font:Arial,sans-serif;user-select:none;cursor:pointer;' + css;
			box.appendChild(e);
			return e;
		}
		var x = btn('\u00d7', 'top:8px;right:18px;font-size:36px;line-height:1', tr('lbClose', 'Close'));
		var prev = btn('\u2039', 'left:10px;top:50%;margin-top:-30px;font-size:64px;line-height:60px;padding:0 10px;background:rgba(0,0,0,.35);border-radius:8px', tr('lbPrev', 'Previous photo'));
		var next = btn('\u203a', 'right:10px;top:50%;margin-top:-30px;font-size:64px;line-height:60px;padding:0 10px;background:rgba(0,0,0,.35);border-radius:8px', tr('lbNext', 'Next photo'));
		function show(i) {
			cur = (i + items.length) % items.length;
			img.src = items[cur].src;
			img.alt = items[cur].cap || '';
			cap.textContent = items[cur].cap || '';
			cnt.textContent = items.length > 1 ? (cur + 1) + ' / ' + items.length : '';
		}
		function go(d) { if (items.length > 1) { show(cur + d); } }
		function close() { document.removeEventListener('keydown', onKey, true); if (box.parentNode) { box.parentNode.removeChild(box); } }
		function onKey(ev) {
			if (ev.key === 'Escape') { close(); }
			else if (ev.key === 'ArrowLeft') { ev.preventDefault(); go(-1); }
			else if (ev.key === 'ArrowRight') { ev.preventDefault(); go(1); }
		}
		if (items.length < 2) { prev.style.display = next.style.display = 'none'; }
		prev.addEventListener('click', function (ev) { ev.stopPropagation(); go(-1); });
		next.addEventListener('click', function (ev) { ev.stopPropagation(); go(1); });
		x.addEventListener('click', close);
		img.addEventListener('click', function (ev) { ev.stopPropagation(); go(1); });
		box.addEventListener('click', close);
		var tx = null;
		box.addEventListener('touchstart', function (ev) { tx = ev.touches.length === 1 ? ev.touches[0].clientX : null; }, { passive: true });
		box.addEventListener('touchend', function (ev) {
			if (tx === null || !ev.changedTouches.length) { return; }
			var dx = ev.changedTouches[0].clientX - tx; tx = null;
			if (Math.abs(dx) > 50) { go(dx < 0 ? 1 : -1); }
		}, { passive: true });
		document.addEventListener('keydown', onKey, true);
		show(start);
		document.body.appendChild(box);
	}
	// Légende d'une photo : texte sous la photo, sinon texte alternatif (sauf le message d'erreur)
	function gpxtmPhotoItem(img) {
		var holder = img.parentNode, cap = '';
		if (holder) { var d = holder.querySelector('.gpxtmbot, div'); cap = d ? d.textContent : ''; }
		return { src: img.currentSrc || img.src, cap: cap || (img.alt && img.alt.indexOf('Image introuvable') !== 0 ? img.alt : '') };
	}
	document.addEventListener('click', function (ev) {
		var t = ev.target && ev.target.closest ? ev.target.closest('a.gpxtm-zoom, .gpxtmcol img') : null;
		if (!t) { return; }
		var img = t.tagName === 'IMG' ? t : t.querySelector('img');
		if (!img) { return; }
		ev.preventDefault();
		ev.stopPropagation();
		// Galerie : photos du même groupe que la photo cliquée
		var group = t.tagName === 'IMG' ? (t.closest('.gpxtm-photos') || t.closest('.gpxtmrow') || document) : (t.closest('.leaflet-popup-content') || t.parentNode || document);
		var nodes = Array.prototype.slice.call(group.querySelectorAll(t.tagName === 'IMG' ? '.gpxtmcol img' : 'a.gpxtm-zoom'));
		var items = [], at = 0;
		nodes.forEach(function (n) {
			var im = n.tagName === 'IMG' ? n : n.querySelector('img');
			if (!im) { return; }
			if (n === t) { at = items.length; }
			items.push(gpxtmPhotoItem(im));
		});
		if (!items.length) { items.push(gpxtmPhotoItem(img)); at = 0; }
		gpxtmLightbox(items, at);
	}, true);

	if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', start); } else { start(); }

	global.GPXTM_JS_VERSION = JS_VERSION;
	global.GPXTM = { loopCorrection: loopCorrection, terrainCorrection: terrainCorrection, build: build, start: start, parseGpx: parseGpx, computeTrack: computeTrack, scaleColor: scaleColor, trackTable: trackTable, fmtDur: fmtDur, fmtDate: fmtDate, fmtPace: fmtPace, fmtNum: fmtNum, tr: tr, esc: esc };
})(window);
