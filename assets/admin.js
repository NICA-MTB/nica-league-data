(function () {
	'use strict';
	function $all(root, sel) { return Array.prototype.slice.call(root.querySelectorAll(sel)); }

	function escapeHtml(str) {
		var div = document.createElement('div');
		div.textContent = str || '';
		return div.innerHTML;
	}

	function renderVenuePreview(picker) {
		if (!picker) { return; }
		var selectEl = picker.querySelector('[data-nld-venue-select]');
		var previewEl = picker.querySelector('[data-nld-venue-preview]');
		var selectWrap = picker.querySelector('.nld-venue-select-wrap');
		if (!selectEl || !previewEl) { return; }

		if (selectWrap && selectWrap.hidden) {
			previewEl.style.display = 'none';
			previewEl.innerHTML = '';
			return;
		}

		var opt = selectEl.options[selectEl.selectedIndex];
		if (!opt || !opt.value) {
			previewEl.style.display = 'none';
			previewEl.innerHTML = '';
			return;
		}

		var address = opt.getAttribute('data-address') || '';
		var coords = opt.getAttribute('data-coords') || '';
		var directions = opt.getAttribute('data-directions') || '';
		var details = opt.getAttribute('data-details') || '';
		var editUrl = opt.getAttribute('data-edit-url') || '';
		var lines = [];

		if (address) {
			lines.push('<div><strong>Address:</strong> ' + escapeHtml(address) + '</div>');
		}
		if (coords) {
			lines.push('<div><strong>Coordinates:</strong> ' + escapeHtml(coords) + '</div>');
		}
		if (directions) {
			lines.push('<div><strong>Custom directions:</strong> <a href="' + encodeURI(directions) + '" target="_blank" rel="noopener noreferrer">' + escapeHtml(directions) + '</a></div>');
		}
		if (details) {
			lines.push('<div style="margin-top:4px;font-style:italic;color:#50575e;">' + escapeHtml(details) + '</div>');
		}
		if (!address && !coords && !directions && !details) {
			lines.push('<div style="color:#646970;">No saved address, coordinates, or details yet for this location.</div>');
		}
		if (editUrl) {
			lines.push('<div style="margin-top:6px;"><a href="' + encodeURI(editUrl) + '" target="_blank" rel="noopener noreferrer">Edit location details &nearr;</a></div>');
		}

		previewEl.innerHTML = lines.join('');
		previewEl.style.display = 'block';
	}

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
			return;
		}

		/* Venue picker: switch between saved location dropdown and new venue input. */
		var addBtn = e.target.closest && e.target.closest('[data-nld-add-venue]');
		if (addBtn) {
			e.preventDefault();
			var picker = addBtn.closest('[data-nld-venue-picker]');
			var selectWrap = picker.querySelector('.nld-venue-select-wrap');
			var customWrap = picker.querySelector('.nld-venue-custom-wrap');
			var venueInput = picker.querySelector('input[name="nld[venue]"]');

			selectWrap.hidden = true;
			customWrap.hidden = false;
			if (venueInput) {
				venueInput.value = '';
				venueInput.focus();
			}
			renderVenuePreview(picker);
			return;
		}

		var backBtn = e.target.closest && e.target.closest('[data-nld-pick-existing]');
		if (backBtn) {
			e.preventDefault();
			var picker2 = backBtn.closest('[data-nld-venue-picker]');
			var selectWrap2 = picker2.querySelector('.nld-venue-select-wrap');
			var customWrap2 = picker2.querySelector('.nld-venue-custom-wrap');
			var select2 = picker2.querySelector('[data-nld-venue-select]');

			customWrap2.hidden = true;
			selectWrap2.hidden = false;
			if (select2) {
				select2.dispatchEvent(new Event('change', { bubbles: true }));
			}
			renderVenuePreview(picker2);
		}
	});

	document.addEventListener('change', function (e) {
		var select = e.target.closest && e.target.closest('[data-nld-venue-select]');
		if (!select) { return; }

		var picker = select.closest('[data-nld-venue-picker]');
		var venueInput = picker ? picker.querySelector('input[name="nld[venue]"]') : null;

		if (venueInput) {
			venueInput.value = select.value;
		}
		renderVenuePreview(picker);
	});

	$all(document, '[data-nld-venue-picker]').forEach(renderVenuePreview);
})();