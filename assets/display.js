/* NICA League Data front end: sponsor carousel, staff pop-up, teams map + pager. No dependencies (the map uses the bundled Leaflet). */
(function () {
	'use strict';

	var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
	function all(root, sel) { return Array.prototype.slice.call(root.querySelectorAll(sel)); }
	function el(tag, cls, text) { var n = document.createElement(tag); if (cls) { n.className = cls; } if (text) { n.textContent = text; } return n; }

	/* ------------------------------------------------ Sponsors: pages of logos that rotate by themselves */
	function initSponsors(root) {
		var track = root.querySelector('.nld-spons__track');
		var items = track ? all(track, '.nld-spon') : [];
		if (!items.length) { return; }
		var prev = root.querySelector('.nld-spons__arrow--prev');
		var next = root.querySelector('.nld-spons__arrow--next');
		var bar = root.querySelector('.nld-spons__bar');
		var dotsBox = root.querySelector('.nld-spons__dots');
		var pauseBtn = root.querySelector('.nld-spons__pause');
		var max = parseInt(root.getAttribute('data-per'), 10) || 6;
		var every = (parseFloat(root.getAttribute('data-interval')) || 0) * 1000;
		if (reduceMotion) { every = 0; }
		var page = 0, pages = 1, timer = null, paused = false, hovering = false;

		function perView() {
			var w = root.clientWidth, p = w < 520 ? 2 : (w < 820 ? 3 : (w < 1100 ? 4 : 6));
			return Math.max(1, Math.min(p, max));
		}
		function show() {
			var pv = perView();
			track.style.transform = 'translateX(' + (-100 * page) + '%)';
			items.forEach(function (it, i) {
				var on = i >= page * pv && i < (page + 1) * pv;
				it.setAttribute('aria-hidden', on ? 'false' : 'true');
				if (it.tagName === 'A') { it.tabIndex = on ? 0 : -1; }
			});
			all(dotsBox, 'button').forEach(function (d, i) { d.setAttribute('aria-current', i === page ? 'true' : 'false'); });
		}
		function layout() {
			var pv = perView();
			root.style.setProperty('--per', pv);
			pages = Math.max(1, Math.ceil(items.length / pv));
			if (page >= pages) { page = pages - 1; }
			dotsBox.innerHTML = '';
			for (var i = 0; i < pages; i++) {
				(function (n) {
					var d = el('button'); d.type = 'button'; d.setAttribute('aria-label', 'Sponsors page ' + (n + 1));
					d.addEventListener('click', function () { go(n, true); });
					dotsBox.appendChild(d);
				})(i);
			}
			var multi = pages > 1;
			prev.hidden = next.hidden = bar.hidden = !multi;
			pauseBtn.hidden = !(multi && every > 0);
			show();
		}
		function go(n, user) {
			page = (n + pages) % pages;
			show();
			if (user) { restart(); }
		}
		function tick() { if (!paused && !hovering && !document.hidden) { go(page + 1); } }
		function restart() {
			if (timer) { window.clearInterval(timer); timer = null; }
			if (every > 0 && pages > 1) { timer = window.setInterval(tick, every); }
		}

		prev.addEventListener('click', function () { go(page - 1, true); });
		next.addEventListener('click', function () { go(page + 1, true); });
		pauseBtn.addEventListener('click', function () {
			paused = !paused;
			pauseBtn.setAttribute('aria-pressed', paused ? 'true' : 'false');
			pauseBtn.textContent = paused ? 'Play' : 'Pause';
		});
		root.addEventListener('mouseenter', function () { hovering = true; });
		root.addEventListener('mouseleave', function () { hovering = false; });
		root.addEventListener('focusin', function () { hovering = true; });
		root.addEventListener('focusout', function () { hovering = false; });

		var width = root.clientWidth;
		function relayout() { if (root.clientWidth !== width) { width = root.clientWidth; layout(); restart(); } }
		if (window.ResizeObserver) { new window.ResizeObserver(relayout).observe(root); } else { window.addEventListener('resize', relayout); }
		root.classList.add('is-ready');
		layout();
		restart();
	}

	/* ------------------------------------------------ Staff: click a circle for the bio */
	var modal = null, modalOwner = null, modalList = [], modalIndex = 0, lastFocus = null;

	function buildModal() {
		var m = el('div', 'nld-modal'); m.hidden = true;
		m.innerHTML = '<div class="nld-modal__backdrop" data-close></div>' +
			'<div class="nld-modal__box" role="dialog" aria-modal="true" aria-labelledby="nld-modal-name" tabindex="-1">' +
			'<button type="button" class="nld-modal__x" data-close aria-label="Close">&times;</button>' +
			'<button type="button" class="nld-modal__nav nld-modal__prev" aria-label="Previous person">&larr;</button>' +
			'<div class="nld-modal__body"></div>' +
			'<button type="button" class="nld-modal__nav nld-modal__next" aria-label="Next person">&rarr;</button>' +
			'</div>';
		m.addEventListener('click', function (e) {
			if (e.target.closest && e.target.closest('[data-close]')) { closeModal(); }
		});
		m.querySelector('.nld-modal__prev').addEventListener('click', function () { fill(modalIndex - 1); });
		m.querySelector('.nld-modal__next').addEventListener('click', function () { fill(modalIndex + 1); });
		document.body.appendChild(m);
		return m;
	}
	function fill(i) {
		if (i < 0 || i >= modalList.length) { return; }
		modalIndex = i;
		var c = modalList[i], body = modal.querySelector('.nld-modal__body');
		body.innerHTML = '';
		var photo = c.getAttribute('data-photo');
		if (photo) { var img = el('img', 'nld-modal__photo'); img.src = photo; img.alt = ''; body.appendChild(img); }
		var name = el('div', 'nld-modal__name', c.getAttribute('data-name')); name.id = 'nld-modal-name'; body.appendChild(name);
		var title = c.getAttribute('data-title');
		if (title) { body.appendChild(el('div', 'nld-modal__title', title)); }
		var email = c.getAttribute('data-email');
		if (email) {
			var line = el('div', 'nld-modal__email'), a = el('a', '', email);
			a.href = 'mailto:' + email;
			line.appendChild(el('strong', '', 'Email: ')); line.appendChild(a); body.appendChild(line);
		}
		var bio = el('div', 'nld-modal__bio'); bio.innerHTML = c.querySelector('.nld-crew__bio').innerHTML; body.appendChild(bio);
		modal.querySelector('.nld-modal__prev').hidden = i === 0;
		modal.querySelector('.nld-modal__next').hidden = i === modalList.length - 1;
	}
	function openModal(root, card) {
		if (!modal) { modal = buildModal(); }
		modalOwner = root;
		modalList = all(root, '.nld-crew__card').filter(function (c) { return c.querySelector('.nld-crew__bio'); });
		lastFocus = document.activeElement;
		fill(modalList.indexOf(card));
		modal.hidden = false;
		document.documentElement.classList.add('nld-noscroll');
		modal.querySelector('.nld-modal__box').focus();
	}
	function closeModal() {
		if (!modal || modal.hidden) { return; }
		modal.hidden = true;
		document.documentElement.classList.remove('nld-noscroll');
		if (lastFocus && lastFocus.focus) { lastFocus.focus(); }
	}
	document.addEventListener('keydown', function (e) {
		if (!modal || modal.hidden) { return; }
		if (e.key === 'Escape') { closeModal(); }
		else if (e.key === 'ArrowRight') { fill(modalIndex + 1); }
		else if (e.key === 'ArrowLeft') { fill(modalIndex - 1); }
		else if (e.key === 'Tab') {
			var f = all(modal, 'button:not([hidden]), a[href]');
			if (!f.length) { return; }
			var first = f[0], last = f[f.length - 1];
			if (e.shiftKey && (document.activeElement === first || document.activeElement === modal.querySelector('.nld-modal__box'))) { e.preventDefault(); last.focus(); }
			else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
		}
	});
	function initCrew(root) {
		root.addEventListener('click', function (e) {
			var btn = e.target.closest ? e.target.closest('[data-nld-open]') : null;
			if (btn) { openModal(root, btn.closest('.nld-crew__card')); }
		});
	}

	/* ------------------------------------------------ Teams: list + map with pop-ups */
	function initTeams(root) {
		root.classList.add('is-js');
		var items = all(root, '.nld-tlist__item');
		var list = root.querySelector('.nld-tlist');
		var listWrap = root.querySelector('.nld-tlist-wrap');
		var toggle = root.querySelector('.nld-teams__toggle');
		var mapEl = root.querySelector('.nld-teams__map');
		var markers = {};
		var map = null;

		function itemFor(i) { return root.querySelector('.nld-tlist__item[data-i="' + i + '"]'); }
		function setActive(i) {
			items.forEach(function (b) { b.classList.toggle('is-active', i !== null && b.getAttribute('data-i') === String(i)); });
			if (i === null) { return; }
			var b = itemFor(i);
			if (b && list && list.scrollHeight > list.clientHeight) { // keep the picked team visible inside the list, without moving the page
				var top = b.parentNode.offsetTop;
				if (top < list.scrollTop || top + b.offsetHeight > list.scrollTop + list.clientHeight) { list.scrollTop = Math.max(0, top - 8); }
			}
		}
		function stacked() { return toggle && window.getComputedStyle(toggle).display !== 'none'; }

		if (toggle) {
			toggle.addEventListener('click', function () {
				var open = !listWrap.classList.contains('is-open');
				listWrap.classList.toggle('is-open', open);
				toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
				toggle.textContent = toggle.getAttribute(open ? 'data-hide' : 'data-show');
			});
		}

		items.forEach(function (b) {
			b.addEventListener('click', function () {
				var i = parseInt(b.getAttribute('data-i'), 10);
				var m = markers[i];
				if (m && map) {
					if (stacked() && mapEl) { mapEl.scrollIntoView({ behavior: reduceMotion ? 'auto' : 'smooth', block: 'center' }); }
					map.setView(m.getLatLng(), Math.max(map.getZoom(), 11), { animate: !reduceMotion });
					m.openPopup();
					setActive(i);
					return;
				}
				var li = b.parentNode; // no pin: open the details right in the list
				var open = !li.classList.contains('is-expanded');
				li.classList.toggle('is-expanded', open);
				b.setAttribute('aria-expanded', open ? 'true' : 'false');
			});
		});

		var pts = [];
		try { pts = JSON.parse(root.getAttribute('data-points') || '[]'); } catch (e) { pts = []; }
		if (!mapEl || !pts.length || !window.L) { return; }

		var L = window.L;
		map = L.map(mapEl, { scrollWheelZoom: false, dragging: !L.Browser.mobile, tap: !L.Browser.mobile }); // phones: one finger scrolls the page, two fingers move the map
		L.tileLayer(root.getAttribute('data-tiles'), { maxZoom: 18, attribution: root.getAttribute('data-attrib') || '' }).addTo(map);
		var markerUrl = root.getAttribute('data-marker');
		var PIN = '<svg viewBox="0 0 30 42" width="30" height="42" aria-hidden="true" focusable="false"><path class="nld-pin__body" d="M15 1C7.3 1 1 7.2 1 14.8 1 25 15 41 15 41s14-16 14-26.2C29 7.2 22.7 1 15 1z"/><circle class="nld-pin__hole" cx="15" cy="15" r="5.2"/></svg>';
		var icon = markerUrl
			? L.icon({ iconUrl: markerUrl, iconSize: [36, 36], iconAnchor: [18, 36], popupAnchor: [0, -34] })
			: L.divIcon({ className: 'nld-pin', html: PIN, iconSize: [30, 42], iconAnchor: [15, 41], popupAnchor: [0, -38], tooltipAnchor: [0, -36] });
		var bounds = [];
		pts.forEach(function (p) {
			var detail = root.querySelector('.nld-tlist__item[data-i="' + p.i + '"]');
			var src = detail ? detail.parentNode.querySelector('.nld-tpop') : null;
			var m = L.marker([p.lat, p.lng], { icon: icon, title: p.name, alt: p.name, keyboard: true, riseOnHover: true }).addTo(map);
			if (src) { m.bindPopup(function () { return src.cloneNode(true); }, { maxWidth: 300, minWidth: 210, className: 'nld-popup', autoPanPadding: [24, 24] }); }
			m.on('popupopen', function () { setActive(p.i); });
			m.on('popupclose', function () { setActive(null); });
			markers[p.i] = m;
			bounds.push([p.lat, p.lng]);
		});
		if (bounds.length === 1) { map.setView(bounds[0], 11); } else { map.fitBounds(bounds, { padding: [34, 34], maxZoom: 12 }); }
		map.on('focus', function () { map.scrollWheelZoom.enable(); });
		map.on('blur', function () { map.scrollWheelZoom.disable(); });
		if (window.ResizeObserver) { new window.ResizeObserver(function () { map.invalidateSize(); }).observe(mapEl); }
	}

	/* ------------------------------------------------ Results & Photos: year dropdown */
	function initResults(wrap) {
		var select = wrap.querySelector('.nld-year');
		if (!select) { return; }
		var rows = all(wrap, '.nld-result');
		var none = wrap.querySelector('.nld-none');

		function apply(year) {
			var shown = 0;
			rows.forEach(function (r) {
				var match = !year || r.getAttribute('data-year') === year;
				r.hidden = !match;
				if (match) { shown++; }
			});
			select.value = year;
			if (none) { none.hidden = shown !== 0; }
		}
		select.addEventListener('change', function () {
			apply(select.value);
			try {
				var url = new URL(window.location.href);
				url.searchParams.set('event_year', select.value || 'all');
				window.history.replaceState(null, '', url.toString());
			} catch (e) { /* filtering still works */ }
		});
		// ?event_year=2025 opens that year, ?event_year=all opens everything, otherwise the shortcode default.
		var wanted = wrap.getAttribute('data-default') || '';
		try {
			var q = new URL(window.location.href).searchParams.get('event_year');
			if (q === 'all') { wanted = ''; } else if (q) { wanted = q; }
		} catch (e) { /* keep default */ }
		var valid = Array.prototype.some.call(select.options, function (o) { return o.value === wanted; });
		apply(valid ? wanted : '');
	}

	function initEvents(wrap) {
		var buttons = all(wrap, '.nld-filter');
		if (!buttons.length) { return; }
		var cards = all(wrap, '.nld-card');
		var none = wrap.querySelector('.nld-events-none');
		buttons.forEach(function (b) {
			b.addEventListener('click', function () {
				var type = b.getAttribute('data-type') || '';
				var shown = 0;
				cards.forEach(function (c) {
					var match = !type || c.getAttribute('data-type') === type;
					c.hidden = !match;
					if (match) { shown++; }
				});
				buttons.forEach(function (x) { x.setAttribute('aria-pressed', x === b ? 'true' : 'false'); });
				if (none) { none.hidden = shown !== 0; }
			});
		});
	}

	document.addEventListener('click', function (e) {
		var btn = e.target.closest ? e.target.closest('[data-nld-share]') : null;
		if (!btn) { return; }
		e.preventDefault();
		var url = btn.getAttribute('data-url');
		var title = btn.getAttribute('data-title') || document.title;
		if (navigator.share) {
			navigator.share({ title: title, url: url }).catch(function () {});
			return;
		}
		function done() { btn.classList.add('is-copied'); window.setTimeout(function () { btn.classList.remove('is-copied'); }, 1800); }
		if (navigator.clipboard && navigator.clipboard.writeText) {
			navigator.clipboard.writeText(url).then(done, function () { window.prompt('Copy this link:', url); });
		} else {
			window.prompt('Copy this link:', url);
		}
	});

	function init() {
		all(document, '[data-nld-events]').forEach(initEvents);
		all(document, '[data-nld-results]').forEach(initResults);
		all(document, '[data-nld-spons]').forEach(initSponsors);
		all(document, '[data-nld-crew]').forEach(initCrew);
		all(document, '[data-nld-teams]').forEach(initTeams);
	}
	if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', init); } else { init(); }
})();
