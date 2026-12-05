# 0010 – Payments: gateways, webhooks, idempotency

Date: 2026-12-05 · Status: accepted

- Own `PaymentGatewayInterface` with adapters: **Stripe Checkout** (hosted; cards, SEPA, Klarna &
  co. via Stripe's dynamic payment methods), **PayPal** (Orders API v2, redirect), **prepayment**
  (bank transfer, confirmed in the admin) and a **test gateway** for development and e2e tests.
  No card data ever reaches the shop (PCI-DSS SAQ A).
- The **webhook is authoritative**. Return URLs only lead the customer back (PayPal additionally
  captures the approved order there). Webhooks are verified (Stripe signature, PayPal
  verify-webhook-signature API, HMAC for the test gateway) and processed exactly once:
  `payment_webhook_event` has a unique (gateway, external event id) key.
- Gateways without credentials are hidden at checkout; keys come from environment variables
  (`STRIPE_*`, `PAYPAL_*`). `PAYMENT_TEST_GATEWAY` is enabled only in `.env.dev`/`.env.test` –
  the production default is off.
- Refunds go through the gateway (prepayment: recorded as manual transfer) and always produce a
  credit note when an invoice exists.
- Mollie and other providers can be added as further adapters without touching the core.
