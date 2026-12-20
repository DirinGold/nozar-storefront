/* Nozar: small UI helpers on every page.
   - account drawer tab gets a text label «پنل»
*/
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
	/* «گالری پرو» in the account: tag each photo card (photo + caption + delete button) by structure so CSS can lay them out as a grid. */
	function gallery() {
		if (location.pathname.indexOf('try-on-gallery') < 0) return;
		var main = document.querySelector('.dashboard_main') || document.body;
		var imgs = main.querySelectorAll('img');
		for (var i = 0; i < imgs.length; i++) {
			var n = imgs[i], card = null;
			if (n.closest('.nz-gi')) continue;
			while (n.parentElement && n.parentElement !== main) {
				n = n.parentElement;
				if (n.querySelectorAll('img').length > 1) break;
				if (n.querySelector('button,a[href*="delete"],input[type=submit]') ) card = n;
			}
			if (card) {
				card.classList.add('nz-gi');
				if (card.parentElement) card.parentElement.classList.add('nz-gg');
			}
		}
	}
	function run() { tab(); gallery(); }
	var t = null;
	new MutationObserver(function () { clearTimeout(t); t = setTimeout(run, 150); }).observe(document.documentElement, { childList: true, subtree: true, attributes: true, attributeFilter: ['class', 'style', 'hidden'] });
	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', run); else run();
})();
