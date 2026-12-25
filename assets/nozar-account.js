/* WoodMart Plus owns all account links, routes, forms and data. Rearrange
 * observed DOM only; if the gallery endpoint is absent leave the panel intact. */
(function(){
	'use strict';
	function init(){
		const menus=[...document.querySelectorAll('body.plus-myaccount .wpnav-menu')];
		let link=null;
		const order=['dashboard','try-on-gallery','orders','plus-invoices','wd_wishlist','edit-address','edit-account','tickets','wc-wallet','offers','notifications','plus_feedback','downloads'];
		// Plus renders separate desktop and mobile lists; reorder each actual list.
		menus.forEach(nav=>{
			const gallery=nav.querySelector('.woocommerce-MyAccount-navigation-link--try-on-gallery');
			const source=gallery?.querySelector('a[href]');
			if(!source)return;
			link=link||source;
			if(nav.dataset.nzOrganized)return;
			nav.dataset.nzOrganized='1';
			order.forEach(key=>{const node=nav.querySelector('.woocommerce-MyAccount-navigation-link--'+key);if(node)nav.append(node);});
			gallery.classList.add('nz-account-gallery-link');
		});
		if(!link)return;
		// Low-value links hidden only in navigation; preserve underlying endpoints.
		document.body.classList.add('nz-account-refined');
		const hero=document.querySelector('body.woocommerce-dashboard .wpdash-hero');
		if(hero&&!document.querySelector('.nz-account-gallery-feature')){
			const tile=document.createElement('a');tile.className='nz-account-gallery-feature';tile.href=link.href;
			const group=document.createElement('span'),title=document.createElement('strong'),desc=document.createElement('span'),action=document.createElement('span');
			title.textContent='گالری من';desc.textContent='تصاویر پرو مجازی و انتخاب‌های شخصی شما';action.textContent='مشاهده گالری ←';action.className='nz-account-gallery-action';
			group.append(title,desc);tile.append(group,action);hero.after(tile);
		}
	}
	if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',init,{once:true});else init();
})();
