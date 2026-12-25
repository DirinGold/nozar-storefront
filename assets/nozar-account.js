/* Authenticated account shell. Links and records come from the live account menu and localized customer data. */
(function () {
	'use strict';

	var data = window.nozarAccount || {};
	var PRIMARY = ['orders', 'wd_wishlist', 'edit-account', 'edit-address', 'plus-invoices', 'tickets', 'wc-wallet'];
	var NAV = ['dashboard', 'try-on-gallery', 'orders', 'wd_wishlist', 'edit-address', 'edit-account', 'plus-invoices', 'tickets', 'wc-wallet'];
	var MORE = ['notifications', 'offers', 'downloads'];
	var LABELS = {
		dashboard: 'پیشخوان',
		'try-on-gallery': 'گالری من',
		orders: 'سفارش‌های من',
		wd_wishlist: 'علاقه‌مندی‌ها',
		'edit-address': 'آدرس‌های من',
		'edit-account': 'اطلاعات حساب',
		'plus-invoices': 'فاکتورها',
		tickets: 'تیکت‌ها',
		'wc-wallet': 'کیف پول',
		notifications: 'اطلاعیه‌ها',
		offers: 'کدهای تخفیف',
		downloads: 'دانلودها',
		'customer-logout': 'خروج از حساب'
	};
	var ICONS = {
		dashboard: '<path d="M4 11.5 12 4l8 7.5"/><path d="M7 10.5V20h10v-9.5"/>',
		'try-on-gallery': '<rect x="4" y="5" width="16" height="14" rx="2"/><path d="m8 15 2.2-2.4 2 1.8L15 11l3 4"/>',
		orders: '<path d="M7 7h10l-1 12H8L7 7z"/><path d="M9 7V6a3 3 0 0 1 6 0v1"/>',
		wd_wishlist: '<path d="M12 19s-6.5-4-6.5-8.2A3.6 3.6 0 0 1 12 8.2a3.6 3.6 0 0 1 6.5 2.6C18.5 15 12 19 12 19z"/>',
		'edit-address': '<path d="M12 20s5.5-4.6 5.5-9A5.5 5.5 0 0 0 6.5 11c0 4.4 5.5 9 5.5 9z"/><circle cx="12" cy="11" r="1.7"/>',
		'edit-account': '<circle cx="12" cy="8" r="3"/><path d="M5.5 19c1.3-2.8 3.7-4.2 6.5-4.2S17.2 16.2 18.5 19"/>',
		'plus-invoices': '<path d="M7 4h10v16H7z"/><path d="M9 8h6M9 12h6M9 16h4"/>',
		tickets: '<path d="M5 6h14v9H9l-4 3V6z"/>',
		'wc-wallet': '<rect x="4" y="7" width="16" height="11" rx="2"/><path d="M4 10h16"/>',
		notifications: '<path d="M6 16h12l-1.2-2.2V10a4.8 4.8 0 0 0-9.6 0v3.8L6 16z"/><path d="M10 18a2 2 0 0 0 4 0"/>',
		offers: '<path d="M4 12V6h6l10 10-6 6L4 12z"/><circle cx="8.2" cy="8.2" r="1"/>',
		downloads: '<path d="M12 4v10"/><path d="m8 10 4 4 4-4"/><path d="M5 19h14"/>',
		'customer-logout': '<path d="M10 5H6v14h4"/><path d="M10 12h9"/><path d="m16 8 4 4-4 4"/>'
	};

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

	function linksByEndpoint() {
		var found = {};
		document.querySelectorAll('a[href]').forEach(function (link) {
			var endpoint = endpointOf(link.href);
			if (endpoint && !found[endpoint]) found[endpoint] = link.href;
		});
		return found;
	}

	function icon(endpoint) {
		return '<svg viewBox="0 0 24 24" aria-hidden="true">' + (ICONS[endpoint] || ICONS.dashboard) + '</svg>';
	}

	function chevron() {
		return '<svg class="nz-lux-chev" viewBox="0 0 24 24" aria-hidden="true"><path d="M14 6 8 12l6 6"/></svg>';
	}

	function showPhoto(card, src, alt) {
		if (!src || card.classList.contains('has-photo')) return;
		var photo = card.querySelector('.nz-lux-gallery-photo');
		var picture = document.createElement('img');
		picture.src = src;
		picture.alt = alt || 'تصویر گالری پرو مجازی';
		photo.appendChild(picture);
		photo.hidden = false;
		card.classList.add('has-photo');
	}

	function currentEndpoint() {
		return endpointOf(window.location.href) || 'dashboard';
	}

	function ensureShell() {
		if (document.querySelector('.nz-lux')) return document.querySelector('.nz-lux');
		var host = document.querySelector('.dashboard_container') || document.querySelector('.woocommerce-account .woocommerce') || document.body;
		var shell = document.createElement('div');
		shell.className = 'nz-lux';
		host.insertBefore(shell, host.firstChild);
		return shell;
	}

	function renderHeader(shell) {
		if (shell.querySelector('.nz-lux-top')) return;
		var top = document.createElement('header');
		top.className = 'nz-lux-top';
		var brand = document.createElement('a');
		brand.className = 'nz-lux-brand';
		brand.href = data.homeUrl || '/';
		brand.textContent = 'نوزر';
		var back = document.createElement('a');
		back.className = 'nz-lux-back';
		back.href = data.homeUrl || '/';
		back.innerHTML = '<span>بازگشت به فروشگاه</span><span aria-hidden="true">←</span>';
		top.appendChild(brand);
		top.appendChild(back);
		shell.appendChild(top);
	}

	function renderNav(shell, links) {
		if (shell.querySelector('.nz-lux-nav')) return;
		var nav = document.createElement('nav');
		nav.className = 'nz-lux-nav';
		nav.setAttribute('aria-label', 'بخش‌های حساب');
		var current = currentEndpoint();
		NAV.forEach(function (endpoint) {
			if (!links[endpoint]) return;
			var item = document.createElement('a');
			item.href = links[endpoint];
			item.innerHTML = icon(endpoint) + '<span>' + LABELS[endpoint] + '</span>';
			if (endpoint === current) item.setAttribute('aria-current', 'page');
			nav.appendChild(item);
		});
		if (links['customer-logout']) {
			var out = document.createElement('a');
			out.className = 'nz-lux-nav-out';
			out.href = links['customer-logout'];
			out.innerHTML = icon('customer-logout') + '<span>خروج از حساب</span>';
			nav.appendChild(out);
		}
		shell.appendChild(nav);
	}

	function renderDashboard(shell, links) {
		if (!document.body.classList.contains('woocommerce-dashboard')) return;
		if (shell.querySelector('.nz-lux-main')) return;
		var main = document.createElement('div');
		main.className = 'nz-lux-main';

		var hello = document.createElement('h1');
		hello.className = 'nz-lux-hello';
		hello.textContent = data.name ? ('سلام، ' + data.name) : 'سلام';
		main.appendChild(hello);

		var pair = document.createElement('div');
		pair.className = 'nz-lux-pair';

		if (links['try-on-gallery']) {
			var gallery = document.createElement('a');
			gallery.className = 'nz-lux-gallery';
			gallery.href = links['try-on-gallery'];
			gallery.innerHTML = '<span class="nz-lux-gallery-photo" hidden></span><span class="nz-lux-gallery-copy"><strong>گالری من</strong><span>تصاویر پرو مجازی شما</span><span class="nz-lux-gallery-btn">ورود به گالری <span aria-hidden="true">←</span></span></span>';
			pair.appendChild(gallery);
			fillGalleryPhoto(gallery, links['try-on-gallery']);
		}

		var order = data.order;
		var orderCard = document.createElement('section');
		orderCard.className = 'nz-lux-order';
		if (order && order.url) {
			orderCard.innerHTML = '<h2>آخرین سفارش</h2><div class="nz-lux-order-row"></div>';
			var row = orderCard.querySelector('.nz-lux-order-row');
			if (order.image) {
				var img = document.createElement('img');
				img.src = order.image;
				img.alt = order.title || '';
				row.appendChild(img);
			}
			var meta = document.createElement('div');
			var title = document.createElement('b');
			title.textContent = 'سفارش ' + order.number;
			var status = document.createElement('span');
			status.className = 'nz-lux-status';
			status.textContent = order.status || '';
			meta.appendChild(title);
			meta.appendChild(status);
			if (order.title) {
				var product = document.createElement('small');
				product.textContent = order.title;
				meta.appendChild(product);
			}
			row.appendChild(meta);
			var details = document.createElement('a');
			details.className = 'nz-lux-order-link';
			details.href = order.url;
			details.innerHTML = '<span aria-hidden="true">←</span><span>مشاهده جزئیات</span>';
			orderCard.appendChild(details);
		} else {
			orderCard.innerHTML = '<h2>آخرین سفارش</h2><p class="nz-lux-empty">هنوز سفارشی ثبت نشده است.</p>';
		}
		pair.appendChild(orderCard);
		main.appendChild(pair);

		var grid = document.createElement('nav');
		grid.className = 'nz-lux-grid';
		grid.setAttribute('aria-label', 'کارهای اصلی حساب');
		PRIMARY.forEach(function (endpoint) {
			if (!links[endpoint]) return;
			var tile = document.createElement('a');
			tile.href = links[endpoint];
			tile.dataset.endpoint = endpoint;
			tile.innerHTML = icon(endpoint) + '<span>' + LABELS[endpoint] + '</span>' + chevron();
			if (endpoint === 'wc-wallet') tile.className = 'nz-lux-wallet';
			grid.appendChild(tile);
		});
		main.appendChild(grid);

		var moreItems = MORE.filter(function (endpoint) {
			if (!links[endpoint]) return false;
			if (endpoint === 'downloads' && !data.hasDownloads) return false;
			return true;
		});
		if (moreItems.length) {
			var more = document.createElement('details');
			more.className = 'nz-lux-more';
			more.innerHTML = '<summary>سایر امکانات' + chevron() + '</summary><div class="nz-lux-more-list"></div>';
			if (window.matchMedia('(min-width: 900px)').matches) more.open = true;
			var list = more.querySelector('.nz-lux-more-list');
			moreItems.forEach(function (endpoint) {
				var link = document.createElement('a');
				link.href = links[endpoint];
				link.innerHTML = icon(endpoint) + '<span>' + LABELS[endpoint] + '</span>' + chevron();
				list.appendChild(link);
			});
			main.appendChild(more);
		}

		if (links['customer-logout']) {
			var logout = document.createElement('a');
			logout.className = 'nz-lux-logout';
			logout.href = links['customer-logout'];
			logout.innerHTML = icon('customer-logout') + '<span>خروج از حساب</span>';
			main.appendChild(logout);
		}

		shell.appendChild(main);
		document.body.classList.add('nz-lux-dashboard');
	}

	function fillGalleryPhoto(card, galleryUrl) {
		fetch(galleryUrl, { credentials: 'same-origin' }).then(function (response) {
			return response.text();
		}).then(function (html) {
			var doc = new DOMParser().parseFromString(html, 'text/html');
			var img = doc.querySelector('[data-nozar-gallery] img, .nozar-gal img');
			var src = img && (img.getAttribute('src') || img.getAttribute('data-src'));
			if (src) showPhoto(card, src, img.getAttribute('alt'));
			else if (data.galleryFallback) showPhoto(card, data.galleryFallback, 'تصویر محصول');
		}).catch(function () {
			if (data.galleryFallback) showPhoto(card, data.galleryFallback, 'تصویر محصول');
		});
	}

	function markDownloads(links) {
		if (data.hasDownloads) return;
		document.querySelectorAll('.woocommerce-MyAccount-navigation-link--downloads, a[href]').forEach(function (node) {
			var href = node.href || (node.querySelector && node.querySelector('a') && node.querySelector('a').href);
			if (href && endpointOf(href) === 'downloads') {
				var item = node.closest ? (node.closest('li') || node) : node;
				item.classList.add('nz-account-quiet');
			}
		});
	}

	var built = false;
	function run() {
		if (built) return;
		if (!document.body.classList.contains('logged-in') || !document.body.classList.contains('woocommerce-account')) return;
		var links = linksByEndpoint();
		if (!links.dashboard && !links.orders) return;
		built = true;
		var shell = ensureShell();
		renderHeader(shell);
		renderNav(shell, links);
		renderDashboard(shell, links);
		markDownloads(links);
		document.body.classList.add('nz-account-ready', 'nz-lux-on');
	}

	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', run);
	else run();
	new MutationObserver(function () { run(); }).observe(document.documentElement, { childList: true, subtree: true });
})();
