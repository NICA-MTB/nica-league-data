(function ($) {
	'use strict';

	/* Same color maths as the PHP side (WCAG luminance and contrast), so the preview matches what the site prints. */
	function hex(v) {
		v = String(v || '').trim().toLowerCase();
		var m = v.match(/^#?([0-9a-f]{3})$/);
		if (m) { v = m[1][0] + m[1][0] + m[1][1] + m[1][1] + m[1][2] + m[1][2]; }
		else if ((m = v.match(/^#?([0-9a-f]{6})$/))) { v = m[1]; }
		else { return ''; }
		return '#' + v;
	}
	function lum(h) {
		h = hex(h); if (!h) { return 0; }
		var c = [1, 3, 5].map(function (i) { var x = parseInt(h.substr(i, 2), 16) / 255; return x <= 0.03928 ? x / 12.92 : Math.pow((x + 0.055) / 1.055, 2.4); });
		return 0.2126 * c[0] + 0.7152 * c[1] + 0.0722 * c[2];
	}
	function contrast(a, b) { var x = lum(a), y = lum(b); return (Math.max(x, y) + 0.05) / (Math.min(x, y) + 0.05); }
	function on(bg) { return contrast(bg, '#ffffff') >= contrast(bg, '#111111') ? '#ffffff' : '#111111'; }
	function hover(h) {
		h = hex(h); if (!h) { return ''; }
		var to = lum(h) < 0.03 ? 255 : 0, out = '#';
		[1, 3, 5].forEach(function (i) { var v = parseInt(h.substr(i, 2), 16); out += ('0' + Math.round(v + (to - v) * 0.2).toString(16)).slice(-2); });
		return out;
	}

	function colors() {
		var c = {};
		$('.nld-color').each(function () { var h = hex(this.value); if (h) { c[this.getAttribute('data-key')] = h; } });
		return c;
	}
	function roleColor(role, c) {
		var choice = $('#nld-role-' + role).val();
		if (!choice) { return ''; }
		var pal = (window.NLD_PROFILE && NLD_PROFILE.palette) || {};
		if (pal[choice]) { return pal[choice]; }
		if (c[choice]) { return c[choice]; }
		if (c.primary) { return c.primary; }
		var k = Object.keys(c); return k.length ? c[k[0]] : '';
	}

	function update() {
		var c = colors(), pv = document.getElementById('nld-pv'), warn = [];
		if (!pv) { return; }
		var link = roleColor('link', c), head = roleColor('heading', c), cbg = roleColor('callout_bg', c), cbtn = roleColor('callout_button', c);
		var $pv = $(pv);
		$pv.find('.nld-pv__h').css('color', head || '#1d2327');
		$pv.find('.nld-pv__a').css('color', link || '#2271b1');
		// Regular button: like .leaguePrimaryBtn (primary color, readable text). No primary yet: outlined.
		var reg = $pv.find('.nld-pv__reg');
		if (c.primary) { reg.css({ background: c.primary, color: on(c.primary), borderColor: 'transparent' }); }
		else { reg.css({ background: 'transparent', color: '#1d2327', borderColor: '#1d2327' }); }
		// Callout: its own colors, or a neutral dark panel with an outlined white (or black, on a light panel) button.
		var bg = cbg || '#2b2f36', fg = on(bg);
		$pv.find('.nld-pv__callout').css({ background: bg, color: fg });
		var btn = $pv.find('.nld-pv__btn');
		if (cbtn) { btn.css({ background: cbtn, color: on(cbtn), borderColor: 'transparent' }); }
		else { btn.css({ background: 'transparent', color: fg, borderColor: fg }); }
		if (link && contrast(link, '#ffffff') < 4.5) { warn.push('Links in this color are hard to read on a white page (contrast ' + contrast(link, '#ffffff').toFixed(1) + ':1; 4.5:1 is the target). Pick a darker color for links.'); }
		if (head && contrast(head, '#ffffff') < 3) { warn.push('Headings in this color are hard to read on white (contrast ' + contrast(head, '#ffffff').toFixed(1) + ':1).'); }
		if (cbtn && contrast(cbg || '#2b2f36', cbtn) < 3) { warn.push('The callout button blends into the callout background (contrast ' + contrast(cbg || '#2b2f36', cbtn).toFixed(1) + ':1). Use a different color for one of them.'); }
		var w = document.getElementById('nld-pv-warn');
		w.innerHTML = '';
		warn.forEach(function (t) { var p = document.createElement('div'); p.textContent = '⚠ ' + t; w.appendChild(p); });
	}

	$(function () {
		$('.nld-color').wpColorPicker({
			palettes: ['#ca3604', '#426da9', '#395382', '#ed9b33', '#efb661', '#da8879', '#8abadd', '#d9d9d9', '#575757'],
			change: function () { window.setTimeout(update, 0); },
			clear: function () { window.setTimeout(update, 0); }
		});
		$('.nld-role').on('change', update);
		update();
	});
})(window.jQuery);
