/* Nozar: gift add-ons offered on the cart page (block cart). */
(function () {
	var cfg = window.NZ_ADDONS;
	if (!cfg || !cfg.items || !cfg.items.length) return;
	var KEY = 'wc/store/cart';
	var fmt = function (n) { return Math.round(n).toLocaleString('fa-IR'); };
	var busy = false, noteTimer = null;

	function cart() { return wp.data.select(KEY); }
	function inCart(id) {
		var items = cart().getCartData().items || [];
		for (var i = 0; i < items.length; i++) if (items[i].id === id) return items[i];
		return null;
	}
	function hasGold() {
		var ids = cfg.items.map(function (x) { return x.id; });
		return (cart().getCartData().items || []).some(function (i) { return ids.indexOf(i.id) < 0; });
	}
	function esc(s) { var d = document.createElement('div'); d.textContent = s; return d.innerHTML; }

	function saveNote(v) {
		var data = { namespace: 'nozar-addons', data: { note: v } };
		if (window.wc && wc.blocksCheckout && wc.blocksCheckout.extensionCartUpdate) {
			wc.blocksCheckout.extensionCartUpdate(data);
		} else if (wp.apiFetch) {
			wp.apiFetch({ path: '/wc/store/v1/cart/extensions', method: 'POST', data: data });
		}
	}

	function act(id, add) {
		if (busy) return;
		busy = true;
		var d = wp.data.dispatch(KEY);
		var p;
		if (add) {
			p = d.addItemToCart(id, 1);
		} else {
			var it = inCart(id);
			p = it ? d.removeItemFromCart(it.key) : Promise.resolve();
		}
		Promise.resolve(p).catch(function () {}).then(function () { busy = false; render(); });
	}

	function html() {
		var boxes = cfg.items.filter(function (x) { return x.type === 'box'; });
		var card = cfg.items.filter(function (x) { return x.type === 'card'; })[0];
		var h = '<div class="nz-addons__head"><strong>هدیه‌اش کنید</strong><span>اختیاری</span></div>';
		if (boxes.length) {
			h += '<div class="nz-addons__label">جعبه هدیه</div><div class="nz-addons__list">';
			boxes.forEach(function (b) {
				var on = !!inCart(b.id);
				h += '<button type="button" class="nz-addon' + (on ? ' is-on' : '') + '" data-id="' + b.id + '" data-kind="box" aria-pressed="' + on + '">' +
					(b.img ? '<img src="' + esc(b.img) + '" alt="" loading="lazy">' : '<i class="nz-addon__ph"></i>') +
					'<b>' + esc(b.name) + '</b><em>' + fmt(b.price) + ' تومان</em><u>' + (on ? 'انتخاب شد ✓' : 'افزودن') + '</u></button>';
			});
			h += '</div>';
		}
		if (card) {
			var on2 = !!inCart(card.id);
			h += '<div class="nz-addons__label">کارت تبریک</div>' +
				'<label class="nz-addons__card"><input type="checkbox" data-id="' + card.id + '" data-kind="card"' + (on2 ? ' checked' : '') + '>' +
				'<span>' + esc(card.name) + ' — <em>رایگان</em></span></label>' +
				'<div class="nz-addons__note"' + (on2 ? '' : ' hidden') + '><textarea maxlength="300" rows="3" placeholder="متن کارت را بنویسید؛ همان روی کاغذ چاپ می‌شود">' + esc(cfg.note || '') + '</textarea><small>حداکثر ۳۰۰ حرف</small></div>';
		}
		return h;
	}

	function render() {
		var host = document.querySelector('.wp-block-woocommerce-cart-items-block');
		if (!host) return;
		var box = document.getElementById('nz-addons');
		if (!hasGold()) { if (box) box.remove(); return; }
		if (!box) {
			box = document.createElement('div');
			box.id = 'nz-addons';
			box.className = 'nz-addons';
			host.appendChild(box);
			box.addEventListener('click', function (e) {
				var b = e.target.closest('button.nz-addon');
				if (b) act(+b.dataset.id, b.getAttribute('aria-pressed') !== 'true');
			});
			box.addEventListener('change', function (e) {
				var c = e.target;
				if (c.matches('input[data-kind=card]')) act(+c.dataset.id, c.checked);
			});
			box.addEventListener('input', function (e) {
				if (!e.target.matches('textarea')) return;
				cfg.note = e.target.value;
				clearTimeout(noteTimer);
				noteTimer = setTimeout(function () { saveNote(cfg.note); }, 600);
			});
		}
		var ta = box.querySelector('textarea');
		var keep = ta && document.activeElement === ta;
		if (keep) { /* don't rebuild while typing */ return; }
		box.innerHTML = html();
	}

	function start() {
		if (!window.wp || !wp.data || !wp.data.select(KEY)) return setTimeout(start, 300);
		var last = '';
		wp.data.subscribe(function () {
			var s = JSON.stringify((cart().getCartData().items || []).map(function (i) { return i.key; }));
			if (s !== last) { last = s; render(); }
		});
		new MutationObserver(function () { if (!document.getElementById('nz-addons')) render(); })
			.observe(document.body, { childList: true, subtree: true });
		render();
	}
	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start); else start();
})();
