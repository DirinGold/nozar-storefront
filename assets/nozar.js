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
		for (var i = 0; i < n; i++) { dots.appendChild(document.createElement('span')); }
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

	function run() { initGallery(); fixSeparators(); }
	if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', run); } else { run(); }
})();
