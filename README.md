# SubClear UK — DMCC Subscription Checkout & Cancellation Guard for WooCommerce

Practical open-source (GPLv2) toolkit helping UK WooCommerce and Shopify stores comply with the **Digital Markets, Competition and Consumers (DMCC) Act 2024** subscription rules (`SI 2026/1365`, effective 1 January 2027).

Live checkout box generator & direct plugin download: https://subclear-uk.pages.dev

## Included in the Free WooCommerce Plugin (`plugin/subclear-uk-dmcc/`)

- **Key Pre-Contract Information box (DMCC s. 256 / Schedule 23)** rendered immediately above the WooCommerce checkout button whenever a subscription item is in the cart.
- **Explicit recurring payment consent & order button text (DMCC s. 257)** with UTC disclosure timestamp saved to WooCommerce HPOS order meta.
- **Online cancellation hub (`[subclear_cancel_hub]`, DMCC s. 260)** sending durable email confirmations to both customer and store admin and recording a local audit trail.
- **Statutory reminder schedule preview (DMCC s. 258–259)** inside `WooCommerce > SubClear UK (DMCC)`.

Zero external scripts, zero cloud lock-in, WooCommerce HPOS compatible.

> Disclaimer: Technical checkout and workflow tooling only; not formal UK legal advice.

## Development & Tests

```bash
npm install
npm run typecheck
npm run build
npm test
```

## License

GPLv2 or later (`plugin/subclear-uk-dmcc/LICENSE`).
