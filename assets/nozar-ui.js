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
	function run() { tab(); }
	var t = null;
	new MutationObserver(function () { clearTimeout(t); t = setTimeout(run, 150); }).observe(document.documentElement, { childList: true, subtree: true, attributes: true, attributeFilter: ['class', 'style', 'hidden'] });
	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', run); else run();
})();
