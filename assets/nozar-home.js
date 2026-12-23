/* Home page sections (markup: inc/home.php): sliders, category tabs, product search. */
(function () {
	'use strict';
	function each(list, fn) { Array.prototype.forEach.call(list, fn); }
	function el(tag, cls, label) { var b = document.createElement(tag); b.className = cls; if (label) { b.setAttribute('aria-label', label); } return b; }
	var fa = new Intl.NumberFormat('fa-IR'), calm = matchMedia('(prefers-reduced-motion: reduce)').matches;

	/* ---- sliders: native scrolling, plus dots, arrows and arrow keys ---- */
	each(document.querySelectorAll('.nz-n-hero[data-slider], .nz-n-trust[data-slider]'), function (root) {
		var track = root.querySelector('.nz-n-track');
		if (!track) { return; }
		var slides = track.children, now = 0, dots = [];
		if (slides.length < 2) { return; }
		function go(i) {
			i = Math.max(0, Math.min(slides.length - 1, i));
			var a = slides[i].getBoundingClientRect(), t = track.getBoundingClientRect();
			track.scrollBy({ left: a.right - t.right + parseFloat(getComputedStyle(track).paddingRight), behavior: calm ? 'auto' : 'smooth' });
		}
		var nav = el('div', 'nz-n-nav'), prev = el('button', 'nz-n-arrow', 'قبلی'), next = el('button', 'nz-n-arrow is-next', 'بعدی'), wrap = el('div', 'nz-n-dots');
		prev.type = next.type = 'button';
		each(slides, function (s, i) {
			var b = el('button', '', 'اسلاید ' + fa.format(i + 1));
			b.type = 'button';
			b.addEventListener('click', function () { go(i); });
			wrap.appendChild(b); dots.push(b);
		});
		nav.append(prev, wrap, next); root.appendChild(nav);
		function mark() {
			var t = track.getBoundingClientRect(), best = 1e9;
			each(slides, function (s, i) { var d = Math.abs(s.getBoundingClientRect().right - t.right); if (d < best - 1) { best = d; now = i; } });
			/* The last cards can not reach the start edge when several fit side by side. */
			if (Math.abs(track.scrollLeft) + track.clientWidth >= track.scrollWidth - 2 && track.scrollWidth > track.clientWidth + 2) { now = slides.length - 1; }
			dots.forEach(function (d, i) { d.setAttribute('aria-current', String(i === now)); });
			prev.disabled = now === 0; next.disabled = now === slides.length - 1;
			nav.hidden = track.scrollWidth <= track.clientWidth + 2;
		}
		var wait;
		track.addEventListener('scroll', function () { cancelAnimationFrame(wait); wait = requestAnimationFrame(mark); }, { passive: true });
		prev.addEventListener('click', function () { go(now - 1); });
		next.addEventListener('click', function () { go(now + 1); });
		track.addEventListener('keydown', function (e) {
			if (e.target !== track || e.key !== 'ArrowLeft' && e.key !== 'ArrowRight') { return; }
			e.preventDefault(); go(now + (e.key === 'ArrowLeft' ? 1 : -1));
		});
		new ResizeObserver(mark).observe(track);
	});

	/* ---- category tabs ---- */
	each(document.querySelectorAll('.nz-n-catsec [data-tabs]'), function (list) {
		var tabs = list.querySelectorAll('[role=tab]');
		function pick(t, focus) {
			each(tabs, function (x) {
				var on = x === t;
				x.setAttribute('aria-selected', String(on));
				x.tabIndex = on ? 0 : -1;
				document.getElementById(x.getAttribute('aria-controls')).hidden = !on;
			});
			if (focus) { t.focus(); }
		}
		each(tabs, function (t, i) {
			t.addEventListener('click', function () { pick(t); });
			t.addEventListener('keydown', function (e) {
				var d = e.key === 'ArrowLeft' ? 1 : e.key === 'ArrowRight' ? -1 : 0;
				if (d) { e.preventDefault(); pick(tabs[(i + d + tabs.length) % tabs.length], true); }
			});
		});
	});

	/* ---- products ---- */
	var box = document.querySelector('.nz-n-products');
	if (!box) { return; }
	var api = box.getAttribute('data-api'), q = document.getElementById('nz-n-q'), sort = document.getElementById('nz-n-sort');
	var grid = box.querySelector('.nz-n-grid'), status = box.querySelector('.nz-n-status'), more = box.querySelector('.nz-n-morebtn');
	var type = '', page = 1, ctl = null, timer = 0, last = '';
	function term() { var v = q.value.trim(); return v.length > 1 ? v : ''; }
	function load(next) {
		if (ctl) { ctl.abort(); }
		var mine = ctl = new AbortController(), p = next ? page + 1 : 1;
		var url = api + (api.indexOf('?') < 0 ? '?' : '&') + new URLSearchParams({ q: term(), type: type, sort: sort.value, page: p });
		last = term();
		box.setAttribute('aria-busy', 'true');
		fetch(url, { signal: mine.signal, credentials: 'same-origin' })
			.then(function (r) { if (!r.ok) { throw new Error(r.status); } return r.json(); })
			.then(function (d) {
				page = p;
				// Reset the horizontal rail when search/filter/sort replaces results.
				if (!next) { grid.textContent = ''; grid.scrollLeft = 0; }
				grid.insertAdjacentHTML('beforeend', d.html);
				more.hidden = !d.more;
				status.textContent = d.total ? (term() || type ? fa.format(d.total) + ' محصول' : '') : term() ? 'محصولی با «' + term() + '» پیدا نشد. نام کوتاه‌تری بنویسید یا نوع دیگری را انتخاب کنید.' : 'فعلاً محصولی در این بخش نیست.';
				box.removeAttribute('aria-busy');
			})
			.catch(function (e) {
				if (e.name === 'AbortError') { return; }
				box.removeAttribute('aria-busy');
				status.textContent = 'ارتباط برقرار نشد. دوباره امتحان کنید.';
			});
	}
	q.addEventListener('input', function () { clearTimeout(timer); timer = setTimeout(function () { if (term() !== last) { load(); } }, 350); });
	box.querySelector('form').addEventListener('submit', function (e) { e.preventDefault(); clearTimeout(timer); load(); q.blur(); });
	sort.addEventListener('change', function () { load(); });
	more.addEventListener('click', function () { load(true); });
	each(box.querySelectorAll('[data-type]'), function (b) {
		b.addEventListener('click', function () {
			type = b.getAttribute('data-type');
			each(box.querySelectorAll('[data-type]'), function (x) { x.setAttribute('aria-pressed', String(x === b)); });
			load();
		});
	});
	/* WooCommerce announces a finished add-to-cart through jQuery. */
	if (window.jQuery) {
		window.jQuery(document.body).on('added_to_cart', function (e, f, h, btn) {
			if (btn && btn[0] && btn[0].classList.contains('nz-n-add')) { btn[0].textContent = 'اضافه شد'; }
		});
	}
})();
