/*
 * Perlimpinpin TrackMap : générateur de QR code (mode octets, correction d'erreurs M, versions 1 à 15).
 * Sans dépendance : window.GPXTMQr.matrix(texte) renvoie le tableau de modules (true = noir) ou null si le texte est trop long ;
 * window.GPXTMQr.svg(texte, { size: 'px', margin: 4 }) renvoie un élément <svg> sous forme de texte.
 *
 * Mention de licence : la structure de ce générateur (calcul des modules, code de Reed-Solomon, masques et pénalités, dessin des
 * motifs de repérage et d'alignement) suit celle de la bibliothèque publique « QR Code generator » de Project Nayuki,
 * https://www.nayuki.io/page/qr-code-generator-library (licence MIT). Les tableaux de correction d'erreurs viennent de la norme
 * QR (ISO/IEC 18004). La mention est donnée par prudence : l'ouvrage reste distribué avec Perlimpinpin TrackMap (GPL v2 ou ultérieure).
 *
 * Copyright (c) Project Nayuki. (MIT License)
 * Permission is hereby granted, free of charge, to any person obtaining a copy of this software and associated documentation
 * files (the "Software"), to deal in the Software without restriction, including without limitation the rights to use, copy,
 * modify, merge, publish, distribute, sublicense, and/or sell copies of the Software, and to permit persons to whom the Software
 * is furnished to do so, subject to the following conditions:
 * - The above copyright notice and this permission notice shall be included in all copies or substantial portions of the Software.
 * - The Software is provided "as is", without warranty of any kind, express or implied, including but not limited to the
 *   warranties of merchantability, fitness for a particular purpose and noninfringement. In no event shall the authors or
 *   copyright holders be liable for any claim, damages or other liability, whether in an action of contract, tort or otherwise,
 *   arising from, out of or in connection with the Software or the use or other dealings in the Software.
 */
(function (global) {
	'use strict';

	var ECC_PER_BLOCK = [-1, 10, 16, 26, 18, 24, 16, 18, 22, 22, 26, 30, 22, 22, 24, 24];
	var NUM_BLOCKS = [-1, 1, 1, 1, 2, 2, 4, 4, 4, 5, 5, 5, 8, 9, 9, 10];
	var MAX_VERSION = 15;

	function rawModules(ver) {
		var r = (16 * ver + 128) * ver + 64;
		if (ver >= 2) {
			var na = Math.floor(ver / 7) + 2;
			r -= (25 * na - 10) * na - 55;
			if (ver >= 7) { r -= 36; }
		}
		return r;
	}

	function dataCodewords(ver) { return Math.floor(rawModules(ver) / 8) - ECC_PER_BLOCK[ver] * NUM_BLOCKS[ver]; }

	function utf8(str) {
		var out = [], i, c;
		var s = unescape(encodeURIComponent(str));
		for (i = 0; i < s.length; i++) { c = s.charCodeAt(i); out.push(c); }
		return out;
	}

	function gfMul(x, y) {
		var z = 0, i;
		for (i = 7; i >= 0; i--) { z = (z << 1) ^ ((z >>> 7) * 0x11D); z ^= ((y >>> i) & 1) * x; }
		return z;
	}

	function rsDivisor(degree) {
		var coef = [], i, j, root = 1;
		for (i = 0; i < degree - 1; i++) { coef.push(0); }
		coef.push(1);
		for (i = 0; i < degree; i++) {
			for (j = 0; j < degree; j++) {
				coef[j] = gfMul(coef[j], root);
				if (j + 1 < degree) { coef[j] ^= coef[j + 1]; }
			}
			root = gfMul(root, 0x02);
		}
		return coef;
	}

	function rsRemainder(data, divisor) {
		var result = divisor.map(function () { return 0; });
		data.forEach(function (b) {
			var factor = b ^ result.shift();
			result.push(0);
			divisor.forEach(function (c, i) { result[i] ^= gfMul(c, factor); });
		});
		return result;
	}

	function alignPositions(ver) {
		if (ver === 1) { return []; }
		var n = Math.floor(ver / 7) + 2, size = ver * 4 + 17;
		var step = (ver === 32) ? 26 : Math.ceil((ver * 4 + 4) / (n * 2 - 2)) * 2;
		var res = [6], pos;
		for (pos = size - 7; res.length < n; pos -= step) { res.splice(1, 0, pos); }
		return res;
	}

	function build(bytes, ver) {
		var size = ver * 4 + 17, i, j;
		var modules = [], isFn = [];
		for (i = 0; i < size; i++) { modules.push(new Array(size).fill(false)); isFn.push(new Array(size).fill(false)); }

		function setFn(x, y, dark) { modules[y][x] = dark; isFn[y][x] = true; }

		function drawFinder(x, y) {
			var dx, dy, d, xx, yy;
			for (dy = -4; dy <= 4; dy++) {
				for (dx = -4; dx <= 4; dx++) {
					d = Math.max(Math.abs(dx), Math.abs(dy)); xx = x + dx; yy = y + dy;
					if (xx >= 0 && xx < size && yy >= 0 && yy < size) { setFn(xx, yy, d !== 2 && d !== 4); }
				}
			}
		}

		function drawAlign(x, y) {
			var dx, dy;
			for (dy = -2; dy <= 2; dy++) { for (dx = -2; dx <= 2; dx++) { setFn(x + dx, y + dy, Math.max(Math.abs(dx), Math.abs(dy)) !== 1); } }
		}

		function drawFormat(mask) {
			var data = (0 << 3) | mask, rem = data, k, bits;  // niveau M = 0
			for (k = 0; k < 10; k++) { rem = (rem << 1) ^ ((rem >>> 9) * 0x537); }
			bits = ((data << 10) | rem) ^ 0x5412;
			function bit(n) { return ((bits >>> n) & 1) !== 0; }
			for (k = 0; k <= 5; k++) { setFn(8, k, bit(k)); }
			setFn(8, 7, bit(6)); setFn(8, 8, bit(7)); setFn(7, 8, bit(8));
			for (k = 9; k < 15; k++) { setFn(14 - k, 8, bit(k)); }
			for (k = 0; k < 8; k++) { setFn(size - 1 - k, 8, bit(k)); }
			for (k = 8; k < 15; k++) { setFn(8, size - 15 + k, bit(k)); }
			setFn(8, size - 8, true);
		}

		// motifs fixes
		for (i = 0; i < size; i++) { setFn(6, i, i % 2 === 0); setFn(i, 6, i % 2 === 0); }
		drawFinder(3, 3); drawFinder(size - 4, 3); drawFinder(3, size - 4);
		var ap = alignPositions(ver), na = ap.length;
		for (i = 0; i < na; i++) {
			for (j = 0; j < na; j++) {
				if (!((i === 0 && j === 0) || (i === 0 && j === na - 1) || (i === na - 1 && j === 0))) { drawAlign(ap[i], ap[j]); }
			}
		}
		drawFormat(0);
		if (ver >= 7) {
			var rem = ver, bits;
			for (i = 0; i < 12; i++) { rem = (rem << 1) ^ ((rem >>> 11) * 0x1F25); }
			bits = (ver << 12) | rem;
			for (i = 0; i < 18; i++) {
				var dark = ((bits >>> i) & 1) !== 0, a = size - 11 + i % 3, b = Math.floor(i / 3);
				setFn(a, b, dark); setFn(b, a, dark);
			}
		}

		// correction d'erreurs et entrelacement
		var nb = NUM_BLOCKS[ver], eccLen = ECC_PER_BLOCK[ver], raw = Math.floor(rawModules(ver) / 8);
		var nShort = nb - raw % nb, shortLen = Math.floor(raw / nb), blocks = [], div = rsDivisor(eccLen), k = 0, dat, ecc;
		for (i = 0; i < nb; i++) {
			dat = bytes.slice(k, k + shortLen - eccLen + (i < nShort ? 0 : 1));
			k += dat.length;
			ecc = rsRemainder(dat, div);
			if (i < nShort) { dat.push(0); }
			blocks.push(dat.concat(ecc));
		}
		var all = [];
		for (i = 0; i < blocks[0].length; i++) {
			for (j = 0; j < nb; j++) { if (i !== shortLen - eccLen || j >= nShort) { all.push(blocks[j][i]); } }
		}

		// placement des données en zigzag
		var n = 0, right, vert, x, y, up;
		for (right = size - 1; right >= 1; right -= 2) {
			if (right === 6) { right = 5; }
			for (vert = 0; vert < size; vert++) {
				for (j = 0; j < 2; j++) {
					x = right - j; up = ((right + 1) & 2) === 0; y = up ? size - 1 - vert : vert;
					if (!isFn[y][x] && n < all.length * 8) { modules[y][x] = ((all[n >>> 3] >>> (7 - (n & 7))) & 1) !== 0; n++; }
				}
			}
		}

		// choix du masque : le moins pénalisé
		function applyMask(mask) {
			var yy, xx, inv;
			for (yy = 0; yy < size; yy++) {
				for (xx = 0; xx < size; xx++) {
					switch (mask) {
						case 0: inv = (xx + yy) % 2 === 0; break;
						case 1: inv = yy % 2 === 0; break;
						case 2: inv = xx % 3 === 0; break;
						case 3: inv = (xx + yy) % 3 === 0; break;
						case 4: inv = (Math.floor(xx / 3) + Math.floor(yy / 2)) % 2 === 0; break;
						case 5: inv = xx * yy % 2 + xx * yy % 3 === 0; break;
						case 6: inv = (xx * yy % 2 + xx * yy % 3) % 2 === 0; break;
						default: inv = ((xx + yy) % 2 + xx * yy % 3) % 2 === 0;
					}
					if (!isFn[yy][xx] && inv) { modules[yy][xx] = !modules[yy][xx]; }
				}
			}
		}

		function penalty() {
			var p = 0, r, c, run, prev, dark = 0, line, s;
			for (r = 0; r < size; r++) {
				for (var dir = 0; dir < 2; dir++) {
					run = 0; prev = null; line = '';
					for (c = 0; c < size; c++) {
						var v = dir === 0 ? modules[r][c] : modules[c][r];
						line += v ? '1' : '0';
						if (v === prev) { run++; if (run === 5) { p += 3; } else if (run > 5) { p++; } } else { run = 1; prev = v; }
						if (dir === 0 && v) { dark++; }
					}
					s = line;
					var idx = -1;
					while ((idx = s.indexOf('10111010000', idx + 1)) !== -1) { p += 40; }
					idx = -1;
					while ((idx = s.indexOf('00001011101', idx + 1)) !== -1) { p += 40; }
				}
			}
			for (r = 0; r < size - 1; r++) {
				for (c = 0; c < size - 1; c++) {
					var q = modules[r][c];
					if (q === modules[r][c + 1] && q === modules[r + 1][c] && q === modules[r + 1][c + 1]) { p += 3; }
				}
			}
			var total = size * size;
			p += (Math.ceil(Math.abs(dark * 20 - total * 10) / total) - 1) * 10;
			return p;
		}

		var best = 0, bestPen = Infinity, m, pen;
		for (m = 0; m < 8; m++) {
			applyMask(m); drawFormat(m);
			pen = penalty();
			if (pen < bestPen) { best = m; bestPen = pen; }
			applyMask(m);  // annule
		}
		applyMask(best); drawFormat(best);
		return modules;
	}

	function matrix(text) {
		var data = utf8(String(text)), ver, cap, bits, i;
		for (ver = 1; ver <= MAX_VERSION; ver++) {
			cap = dataCodewords(ver) * 8;
			if (4 + (ver <= 9 ? 8 : 16) + data.length * 8 <= cap) { break; }
		}
		if (ver > MAX_VERSION) { return null; }
		cap = dataCodewords(ver) * 8;
		bits = [];
		function put(val, len) { for (var k = len - 1; k >= 0; k--) { bits.push((val >>> k) & 1); } }
		put(4, 4);
		put(data.length, ver <= 9 ? 8 : 16);
		data.forEach(function (b) { put(b, 8); });
		put(0, Math.min(4, cap - bits.length));
		while (bits.length % 8 !== 0) { bits.push(0); }
		var pad = 0xEC;
		while (bits.length < cap) { put(pad, 8); pad ^= 0xEC ^ 0x11; }
		var bytes = [];
		for (i = 0; i < bits.length; i += 8) { bytes.push(parseInt(bits.slice(i, i + 8).join(''), 2)); }
		return build(bytes, ver);
	}

	function svg(text, opts) {
		var m = matrix(text);
		if (!m) { return ''; }
		opts = opts || {};
		var margin = opts.margin === undefined ? 4 : opts.margin, n = m.length + margin * 2, d = '', y, x, start;
		for (y = 0; y < m.length; y++) {
			x = 0;
			while (x < m.length) {
				if (m[y][x]) {
					start = x;
					while (x < m.length && m[y][x]) { x++; }
					d += 'M' + (start + margin) + ',' + (y + margin) + 'h' + (x - start) + 'v1h-' + (x - start) + 'z';
				} else { x++; }
			}
		}
		var dim = opts.size ? ' width="' + opts.size + '" height="' + opts.size + '"' : '';
		return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' + n + ' ' + n + '"' + dim + ' shape-rendering="crispEdges" role="img" aria-label="QR code"><rect width="' + n + '" height="' + n + '" fill="#fff"/><path d="' + d + '" fill="#000"/></svg>';
	}

	global.GPXTMQr = { matrix: matrix, svg: svg, maxVersion: MAX_VERSION };
})(typeof window !== 'undefined' ? window : this);
