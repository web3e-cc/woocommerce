/**
 * Web3e crypto gateway — WooCommerce Cart & Checkout blocks registration.
 *
 * Vanilla JS (no build step): uses the globals WooCommerce Blocks exposes. Registers the payment
 * method so it appears in the Checkout block; the actual charge is server-side (the gateway's
 * process_payment() returns the hosted-checkout redirect, which the block follows on order placement).
 */
(function () {
	'use strict';

	if (!window.wc || !window.wc.wcBlocksRegistry || !window.wp || !window.wp.element) {
		return;
	}

	var data = window.wc.wcSettings.getSetting('web3e_data', {});
	var el = window.wp.element.createElement;
	var decode = window.wp.htmlEntities ? window.wp.htmlEntities.decodeEntities : function (s) { return s; };

	var title = decode(data.title || 'Crypto (USDT)');
	var description = decode(data.description || '');

	var Label = function () {
		var children = [el('span', { key: 'label' }, title)];
		if (data.icon) {
			children.push(
				el('img', {
					key: 'icon',
					src: data.icon,
					alt: title,
					style: { marginLeft: 'auto', height: '24px', maxWidth: '72px' }
				})
			);
		}
		return el(
			'span',
			{ style: { display: 'flex', alignItems: 'center', width: '100%' } },
			children
		);
	};

	var Content = function () {
		return el('div', {}, description);
	};

	window.wc.wcBlocksRegistry.registerPaymentMethod({
		name: 'web3e',
		label: el(Label, null),
		content: el(Content, null),
		edit: el(Content, null),
		canMakePayment: function () { return true; },
		ariaLabel: title,
		supports: {
			features: data.supports || ['products']
		}
	});
})();
