(function () {
	'use strict';
	function $all(root, sel) { return Array.prototype.slice.call(root.querySelectorAll(sel)); }

	/* Image fields: pick from the media library. */
	document.addEventListener('click', function (e) {
		var pick = e.target.closest && e.target.closest('[data-nld-pick]');
		var clear = e.target.closest && e.target.closest('[data-nld-clear]');
		if (pick || clear) {
			e.preventDefault();
			var box = (pick || clear).closest('[data-nld-image]');
			var input = box.querySelector('input[type=hidden]');
			var preview = box.querySelector('.nld-image__preview');
			var pickBtn = box.querySelector('[data-nld-pick]');
			var clearBtn = box.querySelector('[data-nld-clear]');
			if (clear) {
				input.value = ''; preview.innerHTML = ''; clearBtn.hidden = true; pickBtn.textContent = 'Choose image';
				return;
			}
			if (!window.wp || !wp.media) { return; }
			var frame = wp.media({ title: 'Choose image', library: { type: 'image' }, multiple: false, button: { text: 'Use this image' } });
			frame.on('select', function () {
				var a = frame.state().get('selection').first().toJSON();
				input.value = a.id;
				var url = (a.sizes && a.sizes.thumbnail) ? a.sizes.thumbnail.url : a.url;
				preview.innerHTML = '';
				var img = document.createElement('img'); img.src = url; img.alt = ''; preview.appendChild(img);
				clearBtn.hidden = false; pickBtn.textContent = 'Change image';
			});
			frame.open();
			return;
		}

		/* Link lists: add and remove rows. */
		var add = e.target.closest && e.target.closest('[data-nld-add-link]');
		if (add) {
			e.preventDefault();
			var field = add.closest('.nld-field');
			var list = field.querySelector('[data-nld-links]');
			var tpl = field.querySelector('template[data-nld-link-template]');
			var n = list.children.length ? Date.now() : 0;
			var html = tpl.innerHTML.replace(/__i__/g, 'n' + n + Math.floor(Math.random() * 1000));
			list.insertAdjacentHTML('beforeend', html);
			var inputs = list.querySelectorAll('.nld-link-row:last-child input');
			if (inputs[0]) { inputs[0].focus(); }
			return;
		}
		var rm = e.target.closest && e.target.closest('[data-nld-remove-link]');
		if (rm) { e.preventDefault(); rm.closest('.nld-link-row').remove(); return; }

		/* Map pin lookup from the address (OpenStreetMap search, from the editor's own browser). */
		var geo = e.target.closest && e.target.closest('[data-nld-geocode]');
		if (geo) {
			e.preventDefault();
			var status = geo.parentNode.querySelector('.nld-geocode-status');
			var q = (document.getElementById('nld-address') || {}).value || '';
			var city = (document.getElementById('nld-city') || {}).value || '';
			var query = (q || city).trim();
			if (!query) { status.textContent = 'Type an address or city first.'; return; }
			status.textContent = 'Looking…';
			fetch('https://nominatim.openstreetmap.org/search?format=json&limit=1&q=' + encodeURIComponent(query), { headers: { 'Accept': 'application/json' } })
				.then(function (r) { return r.json(); })
				.then(function (res) {
					if (!res || !res.length) { status.textContent = 'Nothing found. Enter the latitude and longitude by hand.'; return; }
					document.getElementById('nld-latitude').value = (+res[0].lat).toFixed(6);
					document.getElementById('nld-longitude').value = (+res[0].lon).toFixed(6);
					status.textContent = 'Found: ' + res[0].display_name;
				})
				.catch(function () { status.textContent = 'Lookup failed. Enter the latitude and longitude by hand.'; });
		}
	});
})();
