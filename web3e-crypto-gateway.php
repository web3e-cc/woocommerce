<?php
/**
 * Plugin Name:       Web3e Crypto Payments for WooCommerce
 * Plugin URI:        https://web3e.cc
 * Description:       Accept USDT and other crypto via the Web3e payment gateway — hosted checkout + signed IPN.
 * Version:           0.4.1
 * Author:            Web3e
 * Author URI:        https://web3e.cc
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * WC requires at least: 6.0
 * WC tested up to:   10.9
 * Text Domain:       web3e-crypto
 * Domain Path:       /languages
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 *
 * @package Web3e\WooCommerce
 */

if (!defined('ABSPATH')) {
    exit;
}

define('WEB3E_CRYPTO_VERSION', '0.4.1');
define('WEB3E_CRYPTO_PATH', plugin_dir_path(__FILE__));
define('WEB3E_CRYPTO_URL', plugin_dir_url(__FILE__));

// Bundled SDK (vendored from web3e/crypto-gateway-php via bin/sync-sdk.sh — no Composer on the host required).
require_once WEB3E_CRYPTO_PATH . 'includes/lib/Web3e/Gateway/GatewayException.php';
require_once WEB3E_CRYPTO_PATH . 'includes/lib/Web3e/Gateway/Signer.php';
require_once WEB3E_CRYPTO_PATH . 'includes/lib/Web3e/Gateway/Client.php';
require_once WEB3E_CRYPTO_PATH . 'includes/lib/Web3e/Gateway/WebhookVerifier.php';

// Declare High-Performance Order Storage (HPOS) + Cart/Checkout blocks compatibility.
add_action('before_woocommerce_init', static function () {
    if (class_exists(\Automattic\WooCommerce\Utilities\FeaturesUtil::class)) {
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility('custom_order_tables', __FILE__, true);
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility('cart_checkout_blocks', __FILE__, true);
    }
});

// Register the payment method with the Checkout block (WooCommerce Blocks).
add_action('woocommerce_blocks_payment_method_type_registration', static function ($registry) {
    require_once WEB3E_CRYPTO_PATH . 'includes/class-web3e-blocks-support.php';
    $registry->register(new Web3e_Blocks_Support());
});

add_action('plugins_loaded', static function () {
    if (!class_exists('WC_Payment_Gateway')) {
        add_action('admin_notices', static function () {
            echo '<div class="error"><p>'
                . esc_html__('Web3e Crypto Payments requires WooCommerce to be active.', 'web3e-crypto')
                . '</p></div>';
        });
        return;
    }

    require_once WEB3E_CRYPTO_PATH . 'includes/class-wc-gateway-web3e.php';
    require_once WEB3E_CRYPTO_PATH . 'includes/class-web3e-webhook-handler.php';

    add_filter('woocommerce_payment_gateways', static function ($gateways) {
        $gateways[] = 'WC_Gateway_Web3e';
        return $gateways;
    });

    new Web3e_Webhook_Handler();
}, 11);
