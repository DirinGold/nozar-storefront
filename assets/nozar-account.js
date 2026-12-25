/* Account panel order for the logged-in WoodMart Plus shell.
   Discovers real menu links, raises the Try-On gallery, and moves notices
   and discount codes off the main panel. Endpoints stay reachable. */
(function () {
	'use strict';

	var ORDER = ['dashboard', 'try-on-gallery', 'orders', 'plus-invoices', 'wd_wishlist', 'edit-address', 'edit-account', 'tickets', 'wc-wallet', 'customer-logout'];
	var QUIET = ['notifications', 'offers'];
	var HIDE = ['notifications', 'offers', 'downloads', 'plus_feedback'];

	function endpointOf(href) {
		try {
			var url = new URL(href, window.location.origin);
			var parts = url.pathname.replace(/\/+$/, '').split('/').filter(Boolean);
			var index = parts.lastIndexOf('my-account');
			if (index === -1) return '';
			return parts[index + 1] || 'dashboard';
		} catch (error) {
			return '';
		}
	}

	function itemLink(item) {
		if (!item) return null;
		if (item.matches && item.matches('a[href]')) return item;
		return item.querySelector ? item.querySelector('a[href]') : null;
	}

	function itemEndpoint(item) {
		var link = itemLink(item);
		var fromHref = link ? endpointOf(link.href) : '';
		if (fromHref) return fromHref;
		var className = item && item.className ? String(item.className) : '';
		var match = className.match(/woocommerce-MyAccount-navigation-link--([^\s]+)/);
		return match ? match[1] : '';
	}

	function menus() {
		return Array.prototype.slice.call(document.querySelectorAll('.dashboard_menu, .wpnav-menu, .woocommerce-MyAccount-navigation ul'));
	}

	function organize(menu) {
		if (!menu || menu.dataset.nzAccount === '1') return;
		var items = Array.prototype.slice.call(menu.children);
		if (!items.length) return;
		menu.dataset.nzAccount = '1';
		var known = {};
		items.forEach(function (item) {
			var endpoint = itemEndpoint(item);
			if (!endpoint) return;
			known[endpoint] = item;
			if (HIDE.indexOf(endpoint) !== -1) item.classList.add('nz-account-quiet');
			if (endpoint === 'try-on-gallery') item.classList.add('nz-account-gallery-link');
		});
		ORDER.forEach(function (endpoint) {
			if (known[endpoint]) menu.appendChild(known[endpoint]);
		});
		items.forEach(function (item) {
			var endpoint = itemEndpoint(item);
			if (HIDE.indexOf(endpoint) === -1 && ORDER.indexOf(endpoint) === -1) menu.appendChild(item);
		});
		items.forEach(function (item) {
			if (item.classList.contains('nz-account-quiet')) menu.appendChild(item);
		});
	}

	function firstHref(endpoint) {
		var links = document.querySelectorAll('a[href]');
		for (var i = 0; i < links.length; i++) {
			if (endpointOf(links[i].href) === endpoint) return links[i].href;
		}
		return '';
	}

	function dashboardMain() {
		return document.querySelector('.dashboard_main') || document.querySelector('.woocommerce-MyAccount-content');
	}

	function promoteGallery() {
		if (!document.body.classList.contains('woocommerce-dashboard')) return;
		if (document.querySelector('.nz-account-gallery')) return;
		var href = firstHref('try-on-gallery');
		var main = dashboardMain();
		if (!href || !main) return;
		var card = document.createElement('a');
		card.className = 'nz-account-gallery';
		card.href = href;
		card.innerHTML = '<span class="nz-account-gallery__eyebrow">پرو مجازی</span><strong>گالری من</strong><span class="nz-account-gallery__text">تصویرهای پروشده را اینجا ببینید.</span><span class="nz-account-gallery__go">دیدن گالری</span>';
		var head = main.querySelector('.wpdash-hero, .main_dashboard__head, .dashboard_user__status');
		if (head && head.parentNode === main) head.after(card);
		else main.insertBefore(card, main.firstChild);
	}

	function labelOf(item) {
		var link = itemLink(item);
		var text = link ? (link.textContent || '') : (item.textContent || '');
		return text.replace(/\s+/g, ' ').trim();
	}

	function buildMobileNav() {
		if (document.querySelector('.nz-account-nav')) return;
		var source = menus()[0];
		var main = dashboardMain();
		if (!source || !main) return;
		var nav = document.createElement('nav');
		nav.className = 'nz-account-nav';
		nav.setAttribute('aria-label', 'بخش‌های حساب');
		Array.prototype.forEach.call(source.children, function (item) {
			var endpoint = itemEndpoint(item);
			var link = itemLink(item);
			if (!link || !endpoint || HIDE.indexOf(endpoint) !== -1) return;
			if (endpoint === 'try-on-gallery' && document.body.classList.contains('woocommerce-dashboard')) return;
			var copy = document.createElement('a');
			copy.href = link.href;
			copy.textContent = labelOf(item) || endpoint;
			if (item.classList.contains('is-active') || link.getAttribute('aria-current')) copy.setAttribute('aria-current', 'page');
			if (endpoint === 'try-on-gallery') copy.className = 'nz-account-nav__gallery';
			nav.appendChild(copy);
		});
		if (!nav.children.length) return;
		main.insertBefore(nav, main.firstChild);
	}

	function quietElsewhere() {
		if (!document.body.classList.contains('woocommerce-edit-account')) return;
		if (document.querySelector('.nz-account-more')) return;
		var notes = firstHref('notifications');
		var offers = firstHref('offers');
		var main = dashboardMain();
		if (!main || (!notes && !offers)) return;
		var box = document.createElement('p');
		box.className = 'nz-account-more';
		box.appendChild(document.createTextNode('پیام‌ها و کدها: '));
		if (notes) {
			var a = document.createElement('a');
			a.href = notes;
			a.textContent = 'اطلاعیه‌ها';
			box.appendChild(a);
		}
		if (notes && offers) box.appendChild(document.createTextNode(' · '));
		if (offers) {
			var b = document.createElement('a');
			b.href = offers;
			b.textContent = 'کدهای تخفیف';
			box.appendChild(b);
		}
		main.appendChild(box);
	}

	function hideDashboardNoise() {
		if (!document.body.classList.contains('woocommerce-dashboard')) return;
		var main = dashboardMain();
		if (!main) return;
		Array.prototype.forEach.call(main.children, function (node) {
			if (node.classList && (node.classList.contains('nz-account-gallery') || node.classList.contains('nz-account-nav'))) return;
			var heading = node.querySelector && node.querySelector('h1, h2, h3, h4, .title, strong');
			var text = ((heading && heading.textContent) || '').replace(/\s+/g, ' ').trim();
			if (text === 'اطلاعیه‌ها' || text === 'اطلاعیه ها' || text === 'کدهای تخفیف' || text === 'کد تخفیف') {
				node.classList.add('nz-account-quiet-block');
			}
		});
	}

	function run() {
		if (!document.body.classList.contains('logged-in')) return;
		menus().forEach(organize);
		promoteGallery();
		buildMobileNav();
		quietElsewhere();
		hideDashboardNoise();
		if (menus().length || firstHref('try-on-gallery')) document.body.classList.add('nz-account-ready');
	}

	var timer = null;
	function schedule() {
		clearTimeout(timer);
		timer = setTimeout(run, 80);
	}

	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', run);
	else run();
	new MutationObserver(schedule).observe(document.documentElement, { childList: true, subtree: true });
})();
