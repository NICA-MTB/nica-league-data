/* NICA League Data front end: sponsor carousel, staff pop-up, teams map + pager. No dependencies (the map uses the bundled Leaflet). */
(function () {
	'use strict';

	var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
	function all(root, sel) { return Array.prototype.slice.call(root.querySelectorAll(sel)); }
	function el(tag, cls, text) { var n = document.createElement(tag); if (cls) { n.className = cls; } if (text) { n.textContent = text; } return n; }

	/* Event list: category filter + "Show More" pagination */
	document.querySelectorAll('[data-nld-events]').forEach(function (wrap) {
		var perPage = parseInt(wrap.getAttribute('data-per-page'), 10) || 0;
		var cards = Array.prototype.slice.call(wrap.querySelectorAll('.nld-card'));
		var moreBtn = wrap.querySelector('[data-nld-events-more]');
		var noneMsg = wrap.querySelector('.nld-events-none');
		var activeType = '';
		var shownLimit = perPage;

		function refresh() {
			var matching = cards.filter(function (card) {
				return !activeType || card.getAttribute('data-type') === activeType;
			});

			cards.forEach(function (card) {
				card.hidden = true;
			});

			var visibleCount = perPage > 0 ? Math.min(shownLimit, matching.length) : matching.length;
			for (var i = 0; i < visibleCount; i++) {
				matching[i].hidden = false;
			}

			if (noneMsg) {
				noneMsg.hidden = matching.length > 0;
			}
			if (moreBtn) {
				moreBtn.parentElement.hidden = !(perPage > 0 && matching.length > visibleCount);
			}
		}

		wrap.addEventListener('click', function (e) {
			var filterBtn = e.target.closest('.nld-filter');
			if (filterBtn) {
				wrap.querySelectorAll('.nld-filter').forEach(function (btn) {
					btn.setAttribute('aria-pressed', btn === filterBtn ? 'true' : 'false');
				});
				activeType = filterBtn.getAttribute('data-type') || '';
				shownLimit = perPage;
				refresh();
				return;
			}

			if (e.target.closest('[data-nld-events-more]')) {
				shownLimit += perPage;
				refresh();
			}
		});

		refresh();
	});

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
	function initStaff() {
		const grid        = document.getElementById('nica-staff-grid');
		const modal       = document.getElementById('nica-staff-modal');
		const overlay     = modal?.querySelector('.nica-staff-modal-overlay');
		const closeBtn    = modal?.querySelector('.nica-modal-close');
		const prevBtn     = modal?.querySelector('.nica-modal-prev');
		const nextBtn     = modal?.querySelector('.nica-modal-next');
		const showMoreBtn = document.getElementById('nica-show-more-btn');

		if (!grid || !modal) return;

		let allCards = Array.from(grid.querySelectorAll('.nica-staff-card'));
		let currentIndex = 0;

		function openModal(index) {
			currentIndex = index;
			const card = allCards[index];
			if (!card) return;

			const animated = modal.querySelectorAll('.nica-modal-info-col h4, .nica-modal-job-title, .nica-modal-email, .nica-modal-bio');
			animated.forEach(el => {
				el.style.cssText = 'transition: none; opacity: 0; transform: translateY(10px);';
			});

			document.getElementById('nica-modal-name').textContent = card.dataset.name || '';
			document.querySelector('#nica-modal-title span').textContent = card.dataset.title || '';
			document.getElementById('nica-modal-title').style.display = card.dataset.title ? '' : 'none';
			document.getElementById('nica-modal-bio').innerHTML = card.dataset.bio || '';

			const emailSpan = document.querySelector('#nica-modal-email span');
			const emailRow  = document.getElementById('nica-modal-email');
			if (card.dataset.email) {
				emailSpan.innerHTML = `<a href="mailto:${card.dataset.email}">${card.dataset.email}</a>`;
				emailRow.style.display = '';
			} else {
				emailSpan.innerHTML = '';
				emailRow.style.display = 'none';
			}

			const img = document.getElementById('nica-modal-img');
			img.src = card.dataset.img || 'https://files.nationalmtb.org/hubfs/Web-Assets/staff-placeholder.jpg';
			img.style.objectPosition = card.dataset.alignment || 'center';
			img.alt = card.dataset.imgAlt || card.dataset.name || '';
			img.style.display = 'block';

			if (prevBtn) prevBtn.style.display = index === 0 ? 'none' : '';
			if (nextBtn) nextBtn.style.display = index === allCards.length - 1 ? 'none' : '';

			modal.classList.add('is-open');
			document.body.style.overflow = 'hidden';

			requestAnimationFrame(() => {
				requestAnimationFrame(() => {
					animated.forEach(el => {
						if (el.style.display === 'none') {
							el.style.cssText = 'display: none;';
						} else {
							el.style.cssText = '';
						}
					});
				});
			});
		}

		function closeModal() {
			modal.classList.remove('is-open');
			document.body.style.overflow = '';
		}

		grid.addEventListener('click', function (e) {
			if (e.target.closest('a')) return;
			const card = e.target.closest('.nica-staff-card');
			if (!card) return;
			const index = allCards.indexOf(card);
			if (index !== -1) openModal(index);
		});

		prevBtn?.addEventListener('click', () => openModal(currentIndex - 1));
		nextBtn?.addEventListener('click', () => openModal(currentIndex + 1));

		closeBtn?.addEventListener('click', closeModal);
		overlay?.addEventListener('click', closeModal);

		document.addEventListener('keydown', function (e) {
			if (!modal.classList.contains('is-open')) return;
			if (e.key === 'Escape') closeModal();
			if (e.key === 'ArrowLeft' && currentIndex > 0) openModal(currentIndex - 1);
			if (e.key === 'ArrowRight' && currentIndex < allCards.length - 1) openModal(currentIndex + 1);
		});

		if (showMoreBtn) {
			const limit = parseInt(showMoreBtn.dataset.limit, 10) || 6;
			showMoreBtn.addEventListener('click', function () {
				const hidden = grid.querySelectorAll('.nica-staff-card[style*="display:none"], .nica-staff-card[style*="display: none"]');
				let revealed = 0;
				hidden.forEach(function (card) {
					if (revealed < limit) {
						card.style.display = '';
						revealed++;
					}
				});
				allCards = Array.from(grid.querySelectorAll('.nica-staff-card'));
				const stillHidden = grid.querySelectorAll('.nica-staff-card[style*="display:none"], .nica-staff-card[style*="display: none"]');
				if (stillHidden.length === 0) showMoreBtn.parentElement.style.display = 'none';
			});
		}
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
		function setActive(i, expand) {
			items.forEach(function (b) {
				var match = i !== null && b.getAttribute('data-i') === String(i);
				b.classList.toggle('is-active', match);
				if (expand) {
					b.parentNode.classList.toggle('is-expanded', match);
					b.setAttribute('aria-expanded', match ? 'true' : 'false');
				}
			});
			if (i === null) { return; }
			var b = itemFor(i);
			if (b && list && list.scrollHeight > list.clientHeight) {
				b.parentNode.scrollIntoView({ behavior: reduceMotion ? 'auto' : 'smooth', block: 'nearest' });
			}
		}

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
				var li = b.parentNode;
				var willOpen = !li.classList.contains('is-expanded');

				setActive(willOpen ? i : null, true);

				var m = markers[i];
				if (willOpen && m && map) {
					var targetZoom = Math.max(map.getZoom(), 11);
					var pt = map.project(m.getLatLng(), targetZoom);
					pt.y -= 70; // shift map slightly so the pin + popup above it sit dead-center
					map.setView(map.unproject(pt, targetZoom), targetZoom, { animate: !reduceMotion });
					m.openPopup();
				}
			});
		});

		var pts = [];
		try { pts = JSON.parse(root.getAttribute('data-points') || '[]'); } catch (e) { pts = []; }
		if (!mapEl || !pts.length || !window.L) { return; }

		var L = window.L;
		map = L.map(mapEl, { scrollWheelZoom: false, dragging: !L.Browser.mobile, tap: !L.Browser.mobile });
		L.tileLayer(root.getAttribute('data-tiles'), { maxZoom: 18, attribution: root.getAttribute('data-attrib') || '' }).addTo(map);
		var markerUrl = root.getAttribute('data-marker');
		var PIN = '<svg viewBox="0 0 30 42" width="20" height="32" aria-hidden="true" focusable="false"><path class="nld-pin__body" d="M15 1C7.3 1 1 7.2 1 14.8 1 25 15 41 15 41s14-16 14-26.2C29 7.2 22.7 1 15 1z"/><circle class="nld-pin__hole" cx="15" cy="15" r="5.2"/></svg>';
		var icon = markerUrl
			? L.icon({ iconUrl: markerUrl, iconSize: [36, 36], iconAnchor: [18, 36], popupAnchor: [0, -34] })
			: L.divIcon({ className: 'nld-pin', html: PIN, iconSize: [30, 42], iconAnchor: [15, 41], popupAnchor: [0, -38], tooltipAnchor: [0, -36] });
		var bounds = [];
		pts.forEach(function (p) {
			var detail = root.querySelector('.nld-tlist__item[data-i="' + p.i + '"]');
			var src = detail ? detail.parentNode.querySelector('.nld-tpop') : null;
			var m = L.marker([p.lat, p.lng], { icon: icon, title: p.name, alt: p.name, keyboard: true, riseOnHover: true }).addTo(map);
			if (src) {
				m.bindPopup(function () { return src.cloneNode(true); }, {
					maxWidth: 300,
					minWidth: 210,
					className: 'nld-popup',
					autoPan: false
				});
			}
			m.on('popupopen', function () { setActive(p.i, true); });
			m.on('popupclose', function () { setActive(null, false); });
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
		initStaff();
		all(document, '[data-nld-teams]').forEach(initTeams);
	}
	if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', init); } else { init(); }
})();