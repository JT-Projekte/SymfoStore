# 0013 – Growth features (phase 4)

Date: 2026-12-06 · Status: accepted

- **Prices**: a customer group with own prices uses only those; within the set the highest reached
  tier wins (total quantity of the variant in the cart). Pages of such customers are never stored in
  shared caches. Group "net display" shows net + „zzgl. MwSt.“; documents stay gross-based.
- **Promotions** are allocated only to their eligible lines; the cart calculator's line allocation is
  the single source for order items, so tax per rate is exact. Coupons apply after promotions.
  Buy-X-get-Y rules are deferred.
- **Cacheability**: anything that reads the session (flashes, `is_granted`, the firewall) makes a
  response private. Storefront code only touches the security context when a session cookie exists;
  a regression test asserts that catalog pages stay public.
- **Digital goods**: downloads use expiring URLs signed with `UriSigner` (24 h on pages, configurable
  in mails) plus a per-item download limit. License keys are assigned with one atomic
  `UPDATE … LIMIT` per item – no double assignment under concurrent webhooks.
- **Search**: Meilisearch is optional and only used without filters/sorting; any error falls back to
  MySQL full-text, so search never fails. No SDK – a small HttpClient wrapper.
- **E-invoicing**: XRechnung 3 / ZUGFeRD EN 16931 from the immutable invoice snapshot. Net line
  amounts are derived per line; one charge/allowance per tax rate reconciles shipping, discounts and
  rounding with the authoritative tax basis (BR-CO-13/15 hold exactly). Credit notes as e-invoice
  are deferred.
- **Texts & e-mails**: instead of a mail-template editor, a translator decorator applies per-key
  overrides from the database. Any text (mail subjects and bodies, buttons) is editable, ICU
  placeholders keep working, invalid syntax falls back to the shipped text.
- **API**: API Platform with DTO resources and explicit providers/processors – entities stay
  internal and the API contract stable. Stateless bearer tokens (hash only). Swagger UI is off
  because it needs inline scripts (CSP); the OpenAPI document is available.
- **Webhooks**: one Messenger message per endpoint and event, so a slow or failing receiver cannot
  block others; HMAC-SHA256 signature over the raw body; at-least-once delivery with delivery id.
- **DHL**: the label is created inside the shipping transaction; if the database write fails after
  the API call, the label exists at DHL and can be cancelled in the business portal (accepted).
- **Deferred**: French as third language (every route has explicit de/en paths, ~1000 texts and
  French legal texts need professional translation – hreflang and sitemaps already follow the
  enabled languages); express checkout buttons (PayPal/Apple Pay); multiple stock locations;
  one-click updates from the admin (CLI updater exists, ADR 0012).
