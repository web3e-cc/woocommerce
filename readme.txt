=== Web3e Crypto Payments for WooCommerce ===
Contributors: web3e
Tags: woocommerce, crypto, usdt, payment gateway, cryptocurrency
Requires at least: 5.8
Tested up to: 6.7
Requires PHP: 7.4
Stable tag: 0.4.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Accept USDT and other cryptocurrencies in WooCommerce via the Web3e payment gateway (hosted checkout + signed IPN).

== Description ==

Web3e Crypto Payments lets your WooCommerce store accept cryptocurrency. At checkout the buyer is
redirected to a secure Web3e hosted checkout; once the payment is credited, a signed IPN webhook marks
the order complete automatically.

* Hosted checkout — no card/crypto data ever touches your server.
* Signed webhooks (HMAC-SHA256, timestamped, rotation-aware) — spoofed IPNs are rejected.
* Idempotent — a double checkout submit never creates two invoices; a redelivered IPN never double-completes.
* USDT and other supported networks/assets, configured in your Web3e merchant dashboard.

You need a Web3e merchant account and an API key (public id + secret) plus a webhook secret.

== Installation ==

1. Upload the plugin to `/wp-content/plugins/` and activate it (or install the zip from Plugins → Add New).
2. Go to WooCommerce → Settings → Payments → Web3e Crypto.
3. Enter your API base URL, API key (public id), API secret and webhook secret.
4. Copy the shown callback URL into your Web3e dashboard as the IPN endpoint.

== Frequently Asked Questions ==

= Which coins are supported? =
Whatever your Web3e merchant account enables (USDT and other networks/assets).

= Is it custodial? =
That depends on your Web3e merchant settlement mode; the plugin works with either.

== Changelog ==

= 0.4.1 =
* Fix: checkout failed with "Idempotency-Key header is required" — the bundled SDK sent the pre-rename header. Updated to SDK 1.0.2.

= 0.1.0 =
* Initial release: hosted-checkout gateway + signed IPN handler.
