<?php
/**
 * Inbound IPN webhook handler. Registered on the `woocommerce_api_web3e_gateway` route, i.e.
 * https://SHOP/?wc-api=web3e_gateway — set that as the callback URL in the Web3e dashboard.
 *
 * @package Web3e\WooCommerce
 */

if (!defined('ABSPATH')) {
    exit;
}

use Web3e\Gateway\WebhookVerifier;

class Web3e_Webhook_Handler
{
    public function __construct()
    {
        add_action('woocommerce_api_web3e_gateway', [$this, 'handle']);
    }

    public static function url(): string
    {
        return add_query_arg('wc-api', 'web3e_gateway', home_url('/'));
    }

    public function handle(): void
    {
        $raw        = file_get_contents('php://input');
        $webhook_id = isset($_SERVER['HTTP_SM_WEBHOOK_ID']) ? sanitize_text_field(wp_unslash($_SERVER['HTTP_SM_WEBHOOK_ID'])) : '';
        $signature  = isset($_SERVER['HTTP_SM_WEBHOOK_SIGNATURE']) ? sanitize_text_field(wp_unslash($_SERVER['HTTP_SM_WEBHOOK_SIGNATURE'])) : '';

        $settings = get_option('woocommerce_web3e_settings', []);
        $secret   = isset($settings['webhook_secret']) ? $settings['webhook_secret'] : '';

        $verifier = new WebhookVerifier($secret);
        if (!$verifier->verify((string) $raw, $webhook_id, $signature)) {
            status_header(401);
            echo 'invalid signature';
            exit;
        }

        $event   = json_decode((string) $raw, true);
        $payment = isset($event['payment']) && is_array($event['payment']) ? $event['payment'] : [];
        $order_id = isset($payment['merchant_order_id']) ? $payment['merchant_order_id'] : null;
        $status   = isset($payment['status']) ? $payment['status'] : '';

        if ($order_id !== null) {
            $order = wc_get_order($order_id);
            if ($order) {
                $this->apply_status($order, (string) $status);
            }
        }

        status_header(200);
        echo 'ok';
        exit;
    }

    /**
     * Map a Web3e payment status onto the WooCommerce order. Idempotent — a redelivered "credited"
     * never double-completes (payment_complete() is a no-op once paid).
     */
    private function apply_status(WC_Order $order, string $status): void
    {
        switch ($status) {
            case 'credited':
            case 'overpaid':
                if (!$order->is_paid()) {
                    $order->add_order_note(__('Web3e: crypto payment confirmed and credited.', 'web3e-crypto'));
                    $order->payment_complete();
                }
                break;

            case 'underpaid':
                $order->update_status(
                    'on-hold',
                    __('Web3e: underpayment received — less than the invoiced amount. Review before fulfilling.', 'web3e-crypto')
                );
                break;

            case 'expired':
                if (!$order->is_paid()) {
                    $order->update_status('cancelled', __('Web3e: payment window expired.', 'web3e-crypto'));
                }
                break;

            case 'refunded':
                $order->add_order_note(__('Web3e: payment refunded on-chain.', 'web3e-crypto'));
                break;

            // pending / seen / confirmed — in-flight; leave the order pending.
            default:
                break;
        }
    }
}
