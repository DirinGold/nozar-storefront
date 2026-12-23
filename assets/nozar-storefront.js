/* Nozar 0.18: progressive replacement of parent navigation.
 * No plugin internals or customer data are modified. A missing parent node leaves
 * the ordinary WoodMart navigation intact. Native dialog provides focus trapping,
 * keyboard Escape and modal semantics; original cart and assistant retain handlers.
 */
(function () {
	'use strict';
	function init() {
		const header = document.querySelector('#nz-sf-header');
		const parent = document.querySelector('.whb-header');
		const bottom = document.querySelector('#nz-sf-bottom');
		const menu = document.querySelector('#nz-sf-menu');
		if (!header || (!parent && !header.hasAttribute('data-nz-server-rendered')) || !menu || !bottom || typeof menu.showModal !== 'function') return;
		if (parent) parent.before(header); // Legacy fallback only.
		header.hidden = false;
		bottom.hidden = false;
		document.body.classList.add('nz-sf-active');
		// Remove hidden parent drawer from keyboard/screen-reader navigation.
		const parentDrawer = document.querySelector('.mobile-nav.wd-side-hidden-nav');
		if (parentDrawer) { parentDrawer.inert = true; parentDrawer.setAttribute('aria-hidden', 'true'); }
		document.querySelectorAll('a.wd-skip-links').forEach(a => {
			if (a.getAttribute('href')?.startsWith('#menu-')) a.setAttribute('href', '#nz-sf-header');
		});
		// Move the same search form to the drawer on mobile, avoiding duplicate IDs.
		const form = header.querySelector('.nz-sf-search');
		const desk = header.querySelector('.nz-sf-desktop-search');
		const slot = menu.querySelector('#nz-sf-search-slot');
		const mobile = window.matchMedia('(max-width: 1024px)');
		function placeSearch() { (mobile.matches ? slot : desk).append(form); }
		placeSearch();
		mobile.addEventListener('change', function () { if (menu.open) menu.close(); placeSearch(); });
		// Native details supports click, touch and keyboard without JavaScript.
		// Hover is an enhancement only for a fine pointer on desktop.
		const mega = header.querySelector('.nz-sf-mega');
		if (mega) {
			const summary = mega.querySelector('summary');
			const fine = window.matchMedia('(min-width:1025px) and (hover:hover) and (pointer:fine)');
			let timer;
			const cancel = () => window.clearTimeout(timer);
			mega.addEventListener('pointerenter', () => {
				cancel();
				if (fine.matches) timer = window.setTimeout(() => { mega.open = true; }, 170);
			});
			mega.addEventListener('pointerleave', () => {
				cancel();
				if (fine.matches) timer = window.setTimeout(() => {
					if (!mega.contains(document.activeElement) || document.activeElement === summary) mega.open = false;
				}, 220);
			});
			mega.addEventListener('focusout', e => {
				if (!mega.contains(e.relatedTarget) && !mega.matches(':hover')) { cancel(); mega.open = false; }
			});
			summary.addEventListener('click', cancel);
			mega.addEventListener('keydown', e => {
				if (e.key === 'Escape' && mega.open) {
					e.preventDefault(); cancel(); mega.open = false; summary.focus();
				}
			});
			document.addEventListener('pointerdown', e => {
				if (!mega.contains(e.target)) { cancel(); mega.open = false; }
			});
			mobile.addEventListener('change', () => { cancel(); mega.open = false; });
		}
		let previous = null;
		function close() { if (menu.open) menu.close(); }
		document.addEventListener('click', function (e) {
			const open = e.target.closest('[data-nz-open]');
			if (open) {
				previous = open;
				if (menu.open) close();
				else {
					menu.showModal();
					open.setAttribute('aria-expanded', 'true');
					menu.classList.toggle('is-search', open.dataset.nzOpen === 'search');
					if (open.dataset.nzOpen === 'search') form.querySelector('input[type=search]').focus();
					else menu.querySelector('[data-nz-close]').focus();
				}
			}
			if (e.target.closest('[data-nz-close]') || e.target === menu || e.target.closest('#nz-sf-menu a')) close();
			const chat = e.target.closest('[data-nz-assistant]');
			if (chat) {
				const fab = document.querySelector('.nza-fab');
				if (!fab) return;
				close();
				if (fab.getAttribute('aria-expanded') !== 'true') fab.click();
				else document.querySelector('.nza-input')?.focus();
			}
		});
		menu.addEventListener('close', function () {
			if (previous) { previous.setAttribute('aria-expanded', 'false'); previous.focus(); previous = null; }
		});
		// Hide the plugin's floating trigger ONLY after we have a working alternate trigger.
		function assistant() {
			const fab = document.querySelector('.nza-fab');
			if (!fab) return;
			document.body.classList.add('nz-sf-assistant-ready');
			document.querySelectorAll('[data-nz-assistant],[data-nz-assist-section]').forEach(el => { el.hidden = false; });
		}
		assistant();
		if (!document.querySelector('.nza-fab')) {
			const obs = new MutationObserver(function () { if (document.querySelector('.nza-fab')) { assistant(); obs.disconnect(); } });
			obs.observe(document.body, { childList: true, subtree: true });
			window.setTimeout(() => obs.disconnect(), 15000);
		}
		// Swap parent credit for actual storefront links; keep footer element and widgets intact.
		const footer = document.querySelector('.wd-footer');
		const template = document.querySelector('#nz-sf-footer-template');
		if (footer && template) {
			const copyright = footer.querySelector('.wd-copyrights');
			if (copyright) copyright.replaceWith(template.content.cloneNode(true));
			else footer.append(template.content.cloneNode(true));
		}
		const strip = document.querySelector('.nz-rate-strip');
		if (strip && typeof window.nzSfRateUrl === 'string' && window.nzSfRateUrl) {
			const a = document.createElement('a');
			a.className = 'nz-sf-rate-link';
			a.href = window.nzSfRateUrl;
			a.setAttribute('aria-label', 'تابلوی نرخ لحظه‌ای طلا');
			while (strip.firstChild) a.append(strip.firstChild);
			strip.append(a);
		}
		// Mark the active destination without intercepting link navigation.
		document.querySelectorAll('#nz-sf-bottom a').forEach(a => {
			if (new URL(a.href).pathname === location.pathname) a.setAttribute('aria-current', 'page');
		});
	}
	if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init, { once: true });
	else init();
})();
