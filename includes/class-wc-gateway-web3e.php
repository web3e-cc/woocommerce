<?php
/**
 * Web3e crypto payment gateway for WooCommerce.
 *
 * @package Web3e\WooCommerce
 */

if (!defined('ABSPATH')) {
    exit;
}

use Web3e\Gateway\Client;
use Web3e\Gateway\GatewayException;

class WC_Gateway_Web3e extends WC_Payment_Gateway
{
    public function __construct()
    {
        $this->id                 = 'web3e';
        $this->icon               = apply_filters('web3e_gateway_icon', WEB3E_CRYPTO_URL . 'assets/web3e-icon.svg');
        $this->method_title       = __('Web3e Crypto', 'web3e-crypto');
        $this->method_description = __('Accept crypto (USDT and more) via Web3e hosted checkout.', 'web3e-crypto');
        $this->has_fields         = false;
        $this->supports           = ['products', 'refunds'];

        $this->init_form_fields();
        $this->init_settings();

        $this->title       = $this->get_option('title', __('Crypto (USDT)', 'web3e-crypto'));
        $this->description = $this->get_option('description');

        add_action('woocommerce_update_options_payment_gateways_' . $this->id, [$this, 'process_admin_options']);
    }

    public function init_form_fields()
    {
        $this->form_fields = [
            'enabled' => [
                'title'   => __('Enable/Disable', 'web3e-crypto'),
                'type'    => 'checkbox',
                'label'   => __('Enable Web3e Crypto Payments', 'web3e-crypto'),
                'default' => 'no',
            ],
            'title' => [
                'title'   => __('Title', 'web3e-crypto'),
                'type'    => 'text',
                'default' => __('Crypto (USDT)', 'web3e-crypto'),
                'desc_tip' => true,
            ],
            'description' => [
                'title'   => __('Description', 'web3e-crypto'),
                'type'    => 'textarea',
                'default' => __('Pay with cryptocurrency. You will be redirected to a secure checkout.', 'web3e-crypto'),
            ],
            'api_base' => [
                'title'   => __('API base URL', 'web3e-crypto'),
                'type'    => 'text',
                'default' => 'https://api.web3e.cc',
                'desc_tip' => true,
            ],
            'public_id' => [
                'title' => __('API key (public id)', 'web3e-crypto'),
                'type'  => 'text',
            ],
            'api_secret' => [
                'title' => __('API secret', 'web3e-crypto'),
                'type'  => 'password',
            ],
            'webhook_secret' => [
                'title'       => __('Webhook secret', 'web3e-crypto'),
                'type'        => 'password',
                'description' => sprintf(
                    /* translators: %s: webhook callback URL */
                    __('Set this in your Web3e merchant dashboard. Callback URL: %s', 'web3e-crypto'),
                    esc_html(Web3e_Webhook_Handler::url())
                ),
            ],
        ];
    }

    /**
     * @param int $order_id
     * @return array
     */
    public function process_payment($order_id)
    {
        $order  = wc_get_order($order_id);
        $client = new Client(
            $this->get_option('public_id'),
            $this->get_option('api_secret'),
            $this->get_option('api_base', 'https://api.web3e.cc')
        );

        try {
            $invoice = $client->createInvoice(
                [
                    'order_id'         => (string) $order->get_id(),
                    'order_amount'     => (string) $order->get_total(),
                    'order_currency'   => $order->get_currency(),
                    'order_description' => sprintf(
                        /* translators: %s: order number */
                        __('Order %s', 'web3e-crypto'),
                        $order->get_order_number()
                    ),
                    'success_url'  => $this->get_return_url($order),
                    'cancel_url'   => $order->get_cancel_order_url_raw(),
                    'callback_url' => Web3e_Webhook_Handler::url(),
                    'buyer_email'  => $order->get_billing_email(),
                ],
                // Stable idempotency key so a double-submit never mints two invoices.
                'wc-' . $order->get_id() . '-' . $order->get_order_key()
            );
        } catch (GatewayException $e) {
            wc_add_notice(__('Payment error: ', 'web3e-crypto') . $e->getMessage(), 'error');
            return ['result' => 'failure'];
        }

        if (empty($invoice['checkout_url'])) {
            wc_add_notice(__('Payment error: no checkout URL returned.', 'web3e-crypto'), 'error');
            return ['result' => 'failure'];
        }

        $order->update_status('pending', __('Awaiting crypto payment via Web3e.', 'web3e-crypto'));
        $order->update_meta_data('_web3e_invoice_id', $invoice['id']);
        $order->save();

        wc_reduce_stock_levels($order_id);
        if (WC()->cart) {
            WC()->cart->empty_cart();
        }

        return [
            'result'   => 'success',
            'redirect' => $invoice['checkout_url'],
        ];
    }
}
