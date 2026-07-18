<?php
/**
 * WooCommerce Blocks (Cart & Checkout blocks) integration for the Web3e gateway.
 *
 * The classic WC_Gateway_Web3e only renders in the shortcode checkout. WooCommerce 8+/WordPress block
 * themes ship the Checkout *block* by default, which discovers payment methods through this
 * AbstractPaymentMethodType + a registerPaymentMethod() call in assets/blocks.js. Payment itself is
 * still server-side: the block checkout calls the gateway's process_payment(), which returns the
 * hosted-checkout redirect — so no client-side payment logic is needed here.
 *
 * @package Web3e\WooCommerce
 */

if (!defined('ABSPATH')) {
    exit;
}

use Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType;

final class Web3e_Blocks_Support extends AbstractPaymentMethodType
{
    /** Must match WC_Gateway_Web3e::$id and the JS registerPaymentMethod name. */
    protected $name = 'web3e';

    public function initialize()
    {
        $this->settings = get_option('woocommerce_web3e_settings', []);
    }

    public function is_active()
    {
        return isset($this->settings['enabled']) && $this->settings['enabled'] === 'yes';
    }

    /**
     * @return string[]
     */
    public function get_payment_method_script_handles()
    {
        wp_register_script(
            'web3e-blocks',
            WEB3E_CRYPTO_URL . 'assets/blocks.js',
            ['wc-blocks-registry', 'wp-element', 'wp-html-entities', 'wp-i18n'],
            WEB3E_CRYPTO_VERSION,
            true
        );

        if (function_exists('wp_set_script_translations')) {
            wp_set_script_translations('web3e-blocks', 'web3e-crypto');
        }

        return ['web3e-blocks'];
    }

    /**
     * Data handed to the client script as `wc.wcSettings.getSetting('web3e_data')`.
     *
     * @return array<string,mixed>
     */
    public function get_payment_method_data()
    {
        return [
            'title'       => $this->get_setting('title', __('Crypto (USDT)', 'web3e-crypto')),
            'description' => $this->get_setting('description', __('Pay with cryptocurrency. You will be redirected to a secure checkout.', 'web3e-crypto')),
            'icon'        => apply_filters('web3e_gateway_icon', WEB3E_CRYPTO_URL . 'assets/web3e-icon.svg'),
            'supports'    => ['products'],
        ];
    }
}
