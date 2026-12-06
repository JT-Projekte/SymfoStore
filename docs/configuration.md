# Configuration

## Infrastructure (`.env.local` / environment variables)

Only infrastructure is configured through the environment. Never commit secrets.

| Variable | Default | Purpose |
|---|---|---|
| `APP_ENV` | `dev` | `prod` on live systems |
| `APP_SECRET` | – | Random secret (signing of URLs, CSRF, remember-me) |
| `DATABASE_URL` | MySQL on 127.0.0.1 | Keep `serverVersion` in sync with the real server |
| `MAILER_DSN` | `null://null` | e.g. `smtp://user:pass@smtp.example.com:587` |
| `MESSENGER_TRANSPORT_DSN` | Doctrine | `redis://redis:6379/messages` for Redis |
| `REDIS_URL` | empty | Optional Redis for cache/sessions (see below) |
| `ADMIN_PATH` | `admin` | URL segment of the admin; clear the cache after changing it |
| `DEFAULT_URI` | `http://localhost:8000` | Absolute base URL for mails and CLI |
| `PRIVATE_STORAGE_DIR` | `var/storage/private` | Downloads, invoices – outside the web root |
| `TRUSTED_PROXIES` | empty | Reverse proxy / load balancer IPs |

## Payment providers

Payment methods are managed under System → Payment methods. A method is only offered when its
gateway is configured:

| Variable | Purpose |
|---|---|
| `STRIPE_SECRET_KEY` | Stripe secret key (`sk_test_…` / `sk_live_…`) |
| `STRIPE_WEBHOOK_SECRET` | Signing secret of the webhook endpoint `https://<shop>/payment/webhook/stripe` (events `checkout.session.completed`, `checkout.session.async_payment_succeeded`, `checkout.session.async_payment_failed`, `checkout.session.expired`) |
| `PAYPAL_CLIENT_ID`, `PAYPAL_CLIENT_SECRET` | PayPal REST app credentials |
| `PAYPAL_WEBHOOK_ID` | Id of the webhook `https://<shop>/payment/webhook/paypal` (events `PAYMENT.CAPTURE.COMPLETED`, `PAYMENT.CAPTURE.DENIED`) |
| `PAYPAL_SANDBOX` | `1` = sandbox (default), `0` = live |
| `PAYMENT_TEST_GATEWAY` | Simulated provider – `1` only in development/testing, never in production |

Prepayment (bank transfer) needs no credentials; enter the bank account under Settings. The
merchant confirms incoming transfers on the order page; unpaid orders are cancelled automatically
after the configured number of days.

## Shop settings (admin → System → Settings)

Shop name, company address, VAT ID, register data, small-business mode (§ 19 UStG), currency,
languages, mail sender, LUCID number, products per page, minimum order value, cancellation period for
unpaid orders and the bank account printed on invoices and shown for prepayment. Tax classes and rates are managed under
System → Tax classes (German defaults 19 %, 7 %, 0 %).

## Optional services

Put overrides into `custom/config/packages/*.yaml` (never touched by updates):

```yaml
# custom/config/packages/cache.yaml – Redis cache
framework:
    cache:
        app: cache.adapter.redis
        default_redis_provider: '%env(REDIS_URL)%'
```

```yaml
# custom/config/packages/flysystem.yaml – S3-compatible media storage
flysystem:
    storages:
        media.storage:
            adapter: 'aws'
            options:
                client: 'app.s3_client'
                bucket: 'shop-media'
            public_url: 'https://shop-media.example.com'
```

## Search (optional Meilisearch)

Out of the box the shop searches with MySQL full-text search – no extra service needed. For
typo-tolerant search ("Kermikbecher" finds "Keramikbecher") start Meilisearch and set:

```dotenv
MEILISEARCH_URL=http://meilisearch:7700   # Docker: docker compose --profile search up -d
MEILISEARCH_KEY=<master key>
```

Then build the index once with `bin/console symfostore:search:reindex`. Afterwards products are
re-indexed automatically in the background when they change. Searches with filters or a price/name
sort, and every search while Meilisearch is unreachable, use the MySQL search, so the shop never
loses its search.

## Newsletter

Sign-up in the footer and in the customer account, always with double opt-in. The shop keeps the
consent record (consent text, source, sign-up and confirmation time, shortened IP of the
confirmation click); unconfirmed sign-ups are deleted after 7 days. Write and send newsletters in
your newsletter tool – confirmed subscribers and unsubscriptions are synchronised automatically:

| Variable | Purpose |
|---|---|
| `NEWSLETTER_PROVIDER` | `brevo`, `mailchimp` or empty (keep subscribers in the shop only; CSV export in the admin) |
| `BREVO_API_KEY`, `BREVO_LIST_ID` | Brevo API key and list id |
| `MAILCHIMP_API_KEY`, `MAILCHIMP_LIST_ID` | Mailchimp API key (`…-us21`) and audience id |

Disable the provider's own double opt-in for API sign-ups – it already happened in the shop.

## Product feeds

| Feed | URL |
|---|---|
| Google Merchant Center | `https://<shop>/feeds/google-de.xml` (one per language: `google-en.xml`) |
| idealo (CSV, `;`-separated) | `https://<shop>/feeds/idealo.csv` |

Feeds are regenerated at most hourly (HTTP cache). Set `FEED_TOKEN` to require `?token=…`.
Shipping costs are configured in the respective merchant portal.

## DHL labels (optional)

With a DHL business customer account the admin creates parcel labels directly from the order
(„DHL-Label erstellen und versenden“): the shipment is recorded with its tracking number, the
customer receives the shipping mail and the label PDF stays available on the order.

| Variable | Purpose |
|---|---|
| `DHL_API_KEY` | API key of your app in the DHL developer portal |
| `DHL_USERNAME`, `DHL_PASSWORD` | Business customer portal (GKP) user for the API |
| `DHL_BILLING_NUMBER` | 14-digit billing number (EKP + procedure 01 + participation) |
| `DHL_SANDBOX` | `1` = sandbox (default), `0` = live |

Packstation addresses („Packstation 123“ with the post number in the address addition) are
supported. Store pickup: enable the shipping method „Abholung im Laden“ under System → Shipping.
