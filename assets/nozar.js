/* Nozar child: product page gallery counter + dots (WoodMart carousel), thousands separator in plugin boxes. */
(function () {
	'use strict';
	var fa = function (n) { return n.toLocaleString('fa-IR'); };

	function initGallery() {
		var gallery = document.querySelector('.woocommerce-product-gallery');
		if (!gallery) { return; }
		var wrap = gallery.querySelector('.wd-gallery-images');
		if (!wrap) { return; }
		var slides = function () { return [].slice.call(wrap.querySelectorAll('.wd-carousel-item')); };
		var n = slides().length;
		if (n < 2) { return; }

		var pill = document.createElement('span');
		pill.className = 'nz-counter';
		pill.setAttribute('aria-hidden', 'true');
		gallery.appendChild(pill);

		var dots = document.createElement('div');
		dots.className = 'nz-dots';
		dots.setAttribute('aria-hidden', 'true');
		dots.removeAttribute('aria-hidden');
		for (var i = 0; i < n; i++) {
			var d = document.createElement('button');
			d.type = 'button';
			d.setAttribute('aria-label', 'تصویر ' + fa(i + 1) + ' از ' + fa(n));
			(function (idx) {
				d.addEventListener('click', function () {
					var car = wrap.querySelector('.wd-carousel'); // WoodMart's own Swiper instance
					if (car && car.swiper) { car.swiper.slideTo(idx); }
				});
			})(i);
			dots.appendChild(d);
		}
		gallery.insertAdjacentElement('afterend', dots);

		var update = function () {
			var list = slides();
			var at = 0;
			list.forEach(function (el, idx) { if (el.classList.contains('wd-active')) { at = idx; } });
			pill.textContent = fa(at + 1) + ' / ' + fa(list.length);
			[].forEach.call(dots.children, function (d, idx) { d.className = idx === at ? 'on' : ''; });
		};
		new MutationObserver(update).observe(wrap, { subtree: true, attributes: true, attributeFilter: ['class'] });
		update();
	}

	// «,» between digits -> «٬» inside Gold Engine's boxes (they format numbers themselves).
	function fixSeparators() {
		document.querySelectorAll('.nozar-daily-gold-rate, .nozar-price-breakdown').forEach(function (box) {
			var walker = document.createTreeWalker(box, NodeFilter.SHOW_TEXT);
			var node;
			while ((node = walker.nextNode())) {
				var v = node.nodeValue.replace(/(\d),(?=\d{3})/g, '$1\u066C');
				if (v !== node.nodeValue) { node.nodeValue = v; }
			}
		});
	}

	// Labels only (numbers untouched): «سود فروشنده» -> «سود»; percents from product meta; tax label.
	function relabel() {
		var d = document.querySelector('.nz-pcts');
		var pct = function (v) { return v ? ' (' + fa(parseFloat(v)) + '٪)' : ''; };
		document.querySelectorAll('.nozar-price-breakdown li > span').forEach(function (el) {
			if (el.getAttribute('data-nz')) { return; }
			var t = el.textContent.trim();
			if (t === 'سود فروشنده' || t === 'سود') { el.textContent = 'سود' + (d ? pct(d.dataset.profit) : ''); el.setAttribute('data-nz', '1'); }
			else if (t === 'اجرت ساخت' || t === 'اجرت') { el.textContent = 'اجرت ساخت' + (d ? pct(d.dataset.making) : ''); el.setAttribute('data-nz', '1'); }
			else if (t === 'مالیات') { el.textContent = 'مالیات بر اجرت و سود'; el.setAttribute('data-nz', '1'); }
		});
	}

	// Short description: two lines, the rest behind a toggle.
	function initShortDesc() {
		var box = document.querySelector('.summary-inner > .woocommerce-product-details__short-description');
		if (!box || box.hasAttribute('data-nz')) { return; }
		box.setAttribute('data-nz', '1');
		box.classList.add('nz-clamp');
		if (box.scrollHeight <= box.clientHeight + 2) { box.classList.remove('nz-clamp'); return; }
		if (!box.id) { box.id = 'nz-short-desc'; }
		var btn = document.createElement('button');
		btn.type = 'button';
		btn.className = 'nz-more-btn';
		btn.setAttribute('aria-controls', box.id);
		btn.setAttribute('aria-expanded', 'false');
		btn.textContent = 'ادامهٔ توضیحات';
		btn.addEventListener('click', function () {
			var open = !box.classList.toggle('nz-clamp');
			btn.setAttribute('aria-expanded', open ? 'true' : 'false');
			btn.textContent = open ? 'بستن' : 'ادامهٔ توضیحات';
		});
		box.insertAdjacentElement('afterend', btn);
	}

	// Long description: about eight lines, then a toggle (no wall of text on mobile).
	function initLongDesc() {
		document.querySelectorAll('.woocommerce-Tabs-panel--description').forEach(function (panel) {
			if (panel.hasAttribute('data-nz') || panel.scrollHeight < 400) { return; }
			panel.setAttribute('data-nz', '1');
			panel.classList.add('nz-desc-clamp');
			var btn = document.createElement('button');
			btn.type = 'button';
			btn.className = 'nz-more-btn';
			btn.setAttribute('aria-expanded', 'false');
			btn.textContent = 'خواندن همهٔ توضیحات';
			btn.addEventListener('click', function () {
				var open = !panel.classList.toggle('nz-desc-clamp');
				btn.setAttribute('aria-expanded', open ? 'true' : 'false');
				btn.textContent = open ? 'بستن' : 'خواندن همهٔ توضیحات';
			});
			panel.insertAdjacentElement('afterend', btn);
		});
	}

	function run() {
		initGallery(); relabel(); initShortDesc(); fixSeparators();
		// WoodMart opens the first accordion item by script, so measure after load and after each toggle.
		initLongDesc();
		if (document.readyState !== 'complete') { window.addEventListener('load', initLongDesc); }
		setTimeout(initLongDesc, 1200);
		document.addEventListener('click', function (e) {
			if (e.target.closest && e.target.closest('.wd-accordion-title, .wd-nav-tabs a, .wc-tabs a')) { setTimeout(initLongDesc, 350); }
		});
	}
	if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', run); } else { run(); }
})();
