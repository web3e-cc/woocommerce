# Web3e Crypto Payments for WooCommerce

Accept USDT and other crypto in WooCommerce via the **Web3e** gateway — hosted checkout + signed IPN.

## How it works

1. At checkout the plugin calls `POST /invoices` and redirects the buyer to the returned `checkout_url`.
2. When the payment is credited, Web3e POSTs a **signed** IPN to `?wc-api=web3e_gateway`.
3. The handler verifies the `Webhook-Signature`, then calls `payment_complete()` on the order.

Both steps use the bundled [`web3e/crypto-gateway-php`](https://github.com/web3e-cc/crypto-gateway-php) SDK.

## Develop

```bash
bin/sync-sdk.sh        # vendor the SDK into includes/lib/ (from a sibling checkout or composer vendor)
```

The vendored SDK under `includes/lib/` is committed so the repo == the shippable plugin (WordPress hosts
have no Composer). Re-run `bin/sync-sdk.sh` and commit when the SDK changes.

## Configure (WooCommerce → Settings → Payments → Web3e Crypto)

| Field | Value |
|---|---|
| API base URL | `https://api.web3e.cc` |
| API key (public id) | `gwk_…` from your Web3e dashboard |
| API secret | the matching secret |
| Webhook secret | the IPN signing secret from your dashboard |

Then set the shown callback URL as the IPN endpoint in your Web3e merchant dashboard.

## License

GPLv2 or later — see [LICENSE](LICENSE).
