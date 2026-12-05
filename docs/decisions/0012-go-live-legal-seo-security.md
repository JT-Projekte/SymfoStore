# 0012 – Withdrawal, SEO and security hardening

Date: 2026-12-05 · Status: accepted

- **Withdrawal button** (§ 356a BGB / directive (EU) 2023/2673): every page links „Vertrag widerrufen“
  in the footer. Guests identify the order by number + email (rate-limited, no hint whether the order
  exists), customers start from their order. The confirmation button reads „Widerruf bestätigen“; the
  receipt is confirmed immediately on screen and by email (durable medium) with date and time, and the
  merchant is notified. Declarations become `OrderReturn` cases. Whether the period has expired is only
  indicated – the merchant decides. Per-product exclusions (§ 312g (2) BGB) are copied to order items.
- **Cookie consent**: only technically necessary cookies (session, cart, consent itself) are set
  without consent. The consent is stored client-side (`symfostore_consent`), revocable via the footer.
  Optional scripts register for a category; the core ships none.
- **SEO**: titles/descriptions come from merchant templates unless set per product/category. JSON-LD is
  generated in PHP and encoded with `JSON_HEX_TAG` so content cannot leave the script element. Sitemaps
  are generated asynchronously into the private storage (daily + command) and served by a controller,
  so they work with read-only web roots and multiple app containers. Hosts in the sitemap come from
  `DEFAULT_URI` – it must be the public shop URL in production.
- **Redirects**: slug changes are recorded automatically (301 via slug history); manual redirects are
  looked up on 404 only, so they never cost anything on normal requests. The 404 log stores path, hit
  count and the referrer without query string – no IP addresses. Scanner probes are not logged.
- **CSP** is set by an own listener instead of nelmio/security-bundle: the storefront gets a strict
  nonce-based `script-src`, the admin (EasyAdmin needs inline scripts) `'unsafe-inline'`; one bundle
  cannot vary the policy per area. Merchants extend it via `symfostore.csp_extra`. Pages cached by the
  HTTP cache reuse the nonce of the cached copy – acceptable because the storefront has no inline
  scripts besides the importmap, so the nonce protects against injection only together with output
  escaping, which stays the primary defense.
- **HTML**: admin rich text is sanitized on output (`app.rich_text`), customer input is always escaped.
- **Audit log**: a Doctrine `onFlush` listener records every change made by a logged-in admin
  (field old/new, secrets masked) – append-only, visible to `ROLE_ADMIN`.
- **Logs**: a Monolog processor shortens IP addresses; Caddy writes no access log.
