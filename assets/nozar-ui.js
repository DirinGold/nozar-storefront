/* Nozar: small UI helpers on every page.
   - account drawer tab gets a text label «پنل»
   - Nozar assistant: tag its pill and the "like it?" bubble (found by text, plugin untouched) so CSS can place and style them. */
(function () {
	function tab() {
		var t = document.querySelector('.dashboard_sidebar__container .btn_toggle__sidebar');
		if (t && !t.querySelector('.nz-tab-label')) {
			var s = document.createElement('span');
			s.className = 'nz-tab-label';
			s.textContent = 'پنل';
			t.appendChild(s);
		}
	}
	function smallest(re, maxLen) {
		var best = null, all = document.body.querySelectorAll('div,span,button,a,p');
		for (var i = 0; i < all.length; i++) {
			var e = all[i], tx = (e.textContent || '').replace(/\s+/g, ' ').trim();
			if (tx.length && tx.length < maxLen && re.test(tx) && !e.closest('#wpadminbar,.nz-addons')) {
				if (!best || best.contains(e)) best = e;
			}
		}
		return best;
	}
	function asst() {
		var bubble = document.querySelector('.nz-asst-bubble');
		if (!bubble) {
			var b = smallest(/این رو پسندیدید/, 140);
			if (b) {
				while (b.parentElement && b.parentElement !== document.body && (b.parentElement.textContent || '').length < 160 && !/fixed|absolute/.test(getComputedStyle(b).position)) b = b.parentElement;
				b.classList.add('nz-asst-bubble');
				bubble = b;
			}
		}
		if (!document.querySelector('.nz-asst-pill')) {
			var p = smallest(/^دستیار نوزر$/, 30);
			if (p) {
				var q = p.closest('button,a') || p;
				q.classList.add('nz-asst-pill');
			}
		}
		var open = bubble && bubble.offsetParent !== null && getComputedStyle(bubble).visibility !== 'hidden';
		document.documentElement.classList.toggle('nz-asst-bubble-on', !!open);
	}
	function run() { tab(); asst(); }
	var t = null;
	new MutationObserver(function () { clearTimeout(t); t = setTimeout(run, 150); }).observe(document.documentElement, { childList: true, subtree: true, attributes: true, attributeFilter: ['class', 'style', 'hidden'] });
	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', run); else run();
})();
