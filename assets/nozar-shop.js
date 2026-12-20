/* Nozar: shop and category pages. Sheets, load-more, collapsed description. No dependencies. */
(function () {
	'use strict';
	var doc = document;
	var root = doc.documentElement;

	/* ---- sticky offset = bottom edge of the header while it is visible, 0 when WoodMart hides it ---- */
	var hdr = doc.querySelector('.whb-header'), tick = false;
	function headerH() {
		tick = false;
		var v = hdr ? hdr.getBoundingClientRect().bottom : 0;
		root.style.setProperty('--nz-hh', Math.round(Math.min(Math.max(v, 0), 90)) + 'px');
	}
	headerH();
	window.addEventListener('scroll', function () { if (!tick) { tick = true; requestAnimationFrame(headerH); } }, { passive: true });
	window.addEventListener('resize', headerH);

	/* ---- one breadcrumb line above the H1 (moves WoodMart/Rank Math's own element; nothing duplicated) ---- */
	var crumb = doc.querySelector('.shop-loop-head .wd-breadcrumbs, .shop-loop-head .rank-math-breadcrumb, .shop-loop-head .woocommerce-breadcrumb');
	var tw = doc.querySelector('.wd-page-title .wd-title-wrapp');
	if (crumb && tw) { tw.parentNode.insertBefore(crumb, tw); }

	/* ---- filter button joins the title row (same row as the H1) ---- */
	var fw = doc.querySelector('.nz-fwrap');
	if (fw && tw) { tw.classList.add('nz-title-row'); tw.appendChild(fw); }

	/* ---- bottom sheets ---- */
	var openEl = null, lastBtn = null;
	function openSheet(name, btn) {
		var el = doc.getElementById('nz-sheet-' + name);
		if (!el) { return; }
		closeSheet();
		openEl = el; lastBtn = btn;
		el.hidden = false;
		requestAnimationFrame(function () { el.classList.add('is-open'); });
		root.classList.add('nz-lock');
		var f = el.querySelector('input, a, button.nz-sheet__x');
		if (f) { f.focus({ preventScroll: true }); }
	}
	function closeSheet() {
		if (!openEl) { return; }
		var el = openEl; openEl = null;
		el.classList.remove('is-open');
		root.classList.remove('nz-lock');
		setTimeout(function () { el.hidden = true; }, 200);
		if (lastBtn) { lastBtn.focus({ preventScroll: true }); }
	}
	doc.addEventListener('click', function (e) {
		var o = e.target.closest('[data-nz-open]');
		if (o) { e.preventDefault(); openSheet(o.getAttribute('data-nz-open'), o); return; }
		if (e.target.closest('[data-nz-close]') || (openEl && e.target === openEl)) { closeSheet(); }
	});
	doc.addEventListener('keydown', function (e) { if (e.key === 'Escape') { closeSheet(); } });

	/* ---- do not send empty filter fields ---- */
	var form = doc.querySelector('[data-nz-filter]');
	if (form) {
		form.addEventListener('submit', function () {
			Array.prototype.forEach.call(form.querySelectorAll('input[type=number]'), function (i) { if (i.value === '') { i.disabled = true; } });
		});
	}

	/* ---- load more (real pagination links stay in the page for crawlers) ---- */
	var grid = doc.querySelector('.wd-products-element .wd-products, .wd-products');
	var pag = doc.querySelector('.woocommerce-pagination');
	if (grid && pag) {
		var next = pag.querySelector('a.next');
		pag.classList.add('nz-pag-hidden');
		if (next) {
			var btn = doc.createElement('button');
			btn.type = 'button'; btn.className = 'nz-loadmore'; btn.textContent = 'نمایش بیشتر';
			pag.parentNode.insertBefore(btn, pag);
			var url = next.href, busy = false;
			btn.addEventListener('click', function () {
				if (busy || !url) { return; }
				busy = true; btn.disabled = true; btn.textContent = 'در حال بارگذاری…';
				fetch(url, { credentials: 'same-origin' }).then(function (r) { return r.text(); }).then(function (html) {
					var d = new DOMParser().parseFromString(html, 'text/html');
					var items = d.querySelectorAll('.wd-products .product');
					Array.prototype.forEach.call(items, function (it) { grid.appendChild(doc.importNode(it, true)); });
					var n = d.querySelector('.woocommerce-pagination a.next');
					if (n) { url = n.href; busy = false; btn.disabled = false; btn.textContent = 'نمایش بیشتر'; } else { btn.remove(); }
				}).catch(function () { busy = false; btn.disabled = false; btn.textContent = 'تلاش دوباره'; });
			});
		}
	}

	/* ---- collapsed category description ---- */
	var d = doc.querySelector('[data-nz-desc]');
	if (d) {
		var body = d.querySelector('.nz-cat-desc__body'), b = d.querySelector('[data-nz-desc-btn]');
		var measure = function () {
			if (body.scrollHeight > 120) { d.classList.add('is-clamped'); b.hidden = false; }
		};
		measure();
		b.addEventListener('click', function () {
			var open = d.classList.toggle('is-open');
			b.textContent = open ? 'بستن توضیحات' : 'ادامه‌ی توضیحات';
		});
	}
})();
