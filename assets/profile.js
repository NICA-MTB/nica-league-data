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
		var link = roleColor('link', c),
			head = roleColor('heading', c),
			cbg = roleColor('callout_bg', c),
			cbtn = roleColor('callout_button', c),
			shover = roleColor('social_hover', c);

		var $pv = $(pv);
		$pv.find('.nld-pv__h').css('color', head || '#1d2327');
		$pv.find('.nld-pv__a').css('color', link || '#2271b1');

<<<<<<< HEAD
		// Regular button: like .leaguePrimaryBtn (primary color, readable text). No primary yet: outlined.
		var reg = $pv.find('.nld-pv__reg');
		if (c.primary) { reg.css({ background: c.primary, color: on(c.primary), borderColor: 'transparent' }); }
		else { reg.css({ background: 'transparent', color: '#1d2327', borderColor: '#1d2327' }); }
=======
		// Regular button: uses "Buttons (regular)" role if set, otherwise primary color, or outlined fallback.
		var reg = $pv.find('.nld-pv__reg');
		var regColor = roleColor('button', c) || c.primary || '';
		if (regColor) {
			reg.css({ background: regColor, color: on(regColor), borderColor: 'transparent' });
		} else {
			reg.css({ background: 'transparent', color: '#1d2327', borderColor: '#1d2327' });
		}
>>>>>>> 48e9f57 (Update plugin to v0.6.3)

		// Callout: its own colors, or a neutral dark panel with an outlined white (or black, on a light panel) button.
		var bg = cbg || '#2b2f36', fg = on(bg);
		var $callout = $pv.find('.nld-pv__callout').css({ background: bg, color: fg });
		if ($callout.length) {
			$callout[0].style.setProperty('--pv-social-hover', shover || c.primary || '#ed9b33');
		}

		var btn = $pv.find('.nld-pv__btn');
		if (cbtn) { btn.css({ background: cbtn, color: on(cbtn), borderColor: 'transparent' }); }
		else { btn.css({ background: 'transparent', color: fg, borderColor: fg }); }

		if (link && contrast(link, '#ffffff') < 4.5) { warn.push('Links in this color are hard to read on a white page (contrast ' + contrast(link, '#ffffff').toFixed(1) + ':1; 4.5:1 is the target). Pick a darker color for links.'); }
		if (head && contrast(head, '#ffffff') < 3) { warn.push('Headings in this color are hard to read on white (contrast ' + contrast(head, '#ffffff').toFixed(1) + ':1).'); }
		if (cbtn && contrast(bg, cbtn) < 3) { warn.push('The callout button blends into the callout background (contrast ' + contrast(bg, cbtn).toFixed(1) + ':1). Use a different color for one of them.'); }
		if (shover && contrast(bg, shover) < 3) { warn.push('The social icon hover color blends into the callout background (contrast ' + contrast(bg, shover).toFixed(1) + ':1).'); }

		var w = document.getElementById('nld-pv-warn');
		if (w) {
			w.innerHTML = '';
			warn.forEach(function (t) { var p = document.createElement('div'); p.textContent = '⚠ ' + t; w.appendChild(p); });
		}
	}

	$(function () {
		$('.nld-color').wpColorPicker({
			palettes: ['#ca3604', '#426da9', '#395382', '#ed9b33', '#efb661', '#da8879', '#8abadd', '#d9d9d9', '#575757'],
			change: function () { window.setTimeout(update, 0); },
			clear: function () { window.setTimeout(update, 0); }
		});
		$('.nld-role').on('change', update);
		update();

		$('#nld-hubdb-fill').on('click', function () {
			var $btn = $(this), $status = $('#nld-hubdb-status');
			var state = $.trim($('#nld-p-state').val());
			if (!state) {
				$status.text('Type a state or region first.');
				return;
			}
			$btn.prop('disabled', true);
			$status.text('Looking up ' + state + '…');

			$.post(NLD_PROFILE.ajaxUrl, {
				action: 'nld_profile_hubdb_lookup',
				nonce: NLD_PROFILE.nonce,
				state: state
			}).done(function (res) {
				if (!res || !res.success) {
					$status.text((res && res.data) ? res.data : 'Lookup failed.');
					return;
				}
				var fields = res.data.fields || {};
				Object.keys(fields).forEach(function (k) {
					var val = fields[k] || '';
					var $el = $('#nld-p-' + k);
					if (!$el.length) { return; }
					if ($el.hasClass('nld-color')) {
						if (val) { $el.wpColorPicker('color', val); }
						else { $el.val('').trigger('change'); }
					} else {
						$el.val(val).trigger('change');
						if ($el.hasClass('nld-logo-in')) {
							var $pv = $el.siblings('.nld-logo-pv');
							$pv.html(val ? '<img src="' + val + '" alt="" />' : '');
						}
					}
				});

				// Merge donate_url / site_url / events_url into custom_tokens without duplicating existing lines
				var extras = res.data.extras || [];
				if (extras.length) {
					var $ta = $('textarea[name="nld_profile[custom_tokens]"]');
					var lines = $ta.val().split(/\r?\n/).filter(Boolean);
					extras.forEach(function (line) {
						var key = line.split('|')[0].trim();
						lines = lines.filter(function (existing) { return existing.split('|')[0].trim() !== key; });
						lines.push(line);
					});
					$ta.val(lines.join('\n'));
				}

				update();
				$status.text('Loaded ' + (fields.state || state) + '. Review and click Save profile.');
			}).fail(function () {
				$status.text('Network error contacting WordPress.');
			}).always(function () {
				$btn.prop('disabled', false);
			});
		});
	});
})(window.jQuery);