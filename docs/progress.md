# Progress

## Phase 1 – Foundation

### Plan
- [x] Symfony 7.4 skeleton, module structure, Composer platform PHP 8.3
- [x] Docker Compose (Caddy, php-fpm, MySQL, Redis, worker, Mailpit for dev), Makefile
- [x] CI: PHPUnit (PHP 8.3 + MySQL 8.0, PHP 8.4 + MariaDB 10.11), PHPStan level 8, PHP-CS-Fixer, Rector dry-run, `composer audit`, lints, Docker smoke test; Dependabot
- [x] Shared kernel: `Money` (brick/money), domain events + publisher, UUID v7, timestamps, soft delete, translations base
- [x] Customer authentication: registration with double opt-in, login/logout, password reset, rate limiting, account pages
- [x] Admin users with roles and mandatory TOTP 2FA, admin login, CLI `symfostore:admin:create`
- [x] `ShopSettings` singleton + admin settings page, German tax defaults
- [x] Catalog: products, variants, categories (closure table), properties, manufacturers, media + async WebP variants; admin CRUD for all
- [x] Pricing basics (tax classes/rates, prices, price history) and inventory basics (stock items) as needed by the catalog
- [x] Storefront theme: layout, header with category navigation, footer, home, category listing with filters/sorting/pagination, product page with variant selection, search
- [x] Demo data (49 products, 266 variants, 16 categories) – `symfostore:demo:load`
- [x] Docs: README, installation, configuration, extending, ADRs 0000–0008

### Summary
**Built:** everything listed above. The storefront is bilingual (de at `/`, en at `/en`), uses one
canonical URL per product (`/{main-category}/{product}`, other paths redirect with 301) and needs no
third-party requests (self-hosted Inter font, GD-drawn demo images). Listing pages use a read model
with a fixed number of queries (no N+1). The admin enforces 2FA enrolment before any page can be used.

**Quality:** 50 tests / 290 assertions (unit + functional incl. admin 2FA flow, registration
double opt-in, password reset, filters, canonical redirects, live variant selection), PHPStan
level 8 clean, PHP-CS-Fixer and Rector clean, schema validated against migrations.

**Deferred (planned in later phases):**
- Base price (€/kg, €/l) data on variants and its display → phase 2 (pricing)
- Add-to-cart in the product buy box → phase 2 (cart)
- Meta title templates, snippet preview, JSON-LD, sitemaps, slug-change redirects → phase 3 (SEO)
- Legal pages in footer / privacy link in the registration form → phase 3 (legal)
- HTML sanitizing of admin-entered descriptions (symfony/html-sanitizer is installed) → phase 3 (security)
- Audit log of admin changes → phase 3/4

**Known issues:**
- Local development uses MariaDB 10.4 (below the supported minimum); CI covers MySQL 8.0 and MariaDB 10.11.
- The Docker stack is verified by CI only (Docker is not used on the maintainer's machine).

## Phase 2 – Selling

### Plan
- [x] Shipping: zones, methods (translations), weight/price tiers, free-shipping threshold, calculator, admin CRUD, shipping info page
- [x] Pricing: base price (€/kg, €/l), lowest price of the last 30 days, gross/net display, coupons, minimum order value
- [x] Cart: guest + customer carts, merge on login, mini-cart via Turbo, quantity changes without reload, stock check
- [x] Content (minimal): versioned legal texts + legal pages (needed by checkout and mails; completed in phase 3)
- [x] Order: orders with snapshots, gapless numbers, order/payment/shipping workflows + domain events, history/notes
- [x] Payment: payment methods, `PaymentGatewayInterface`, prepayment, Stripe Checkout, PayPal, test gateway; webhooks with signature check + idempotency
- [x] Checkout: one-page checkout (addresses incl. Packstation, shipping, payment, review, „Zahlungspflichtig bestellen“), server-side revalidation, stock reservation
- [x] Invoices and credit notes (gapless, § 14 UStG, small-business switch, immutable, PDF via dompdf)
- [x] Transactional mails: order confirmation (+ withdrawal policy/form PDF, T&C version), payment received, shipped, cancelled, refund
- [x] Customer account: orders, invoices, addresses, downloads, data export (JSON), deletion request
- [x] Admin: order list with filters, order detail with timeline, notes, transitions, cancel, partial shipment, refunds
- [x] Auto-cancel unpaid prepayment orders (default 7 days) and release stock (Scheduler + cron)
- [x] Tests, docs, phase summary

### Summary
**Built:** everything listed above. A complete purchase works end to end with the demo data:
cart → one-page checkout → payment (test gateway, prepayment; Stripe/PayPal as soon as keys are set) →
verified webhook → order paid → invoice PDF + mails → partial/complete shipment with tracking →
refund with credit note. Digital-only orders are delivered immediately and downloadable in the account.
Mixed tax rates (19 % / 7 %) are split correctly including the proportional tax on shipping; base prices
and the 30-day lowest price follow the PAngV.

**Quality:** 74 tests / 574 assertions (incl. full prepayment and online payment flows, webhook
signature + idempotency, stock reservation/release, auto-cancel, mixed tax rates, digital delivery,
GDPR export), PHPStan level 8, PHP-CS-Fixer and Rector clean, schema in sync with migrations.

**Deferred:**
- Electronic withdrawal function, cookie consent, CSP, full SEO and the legal-text admin polish → phase 3.
- Expiring signed download links for guests and license keys → phase 4 (customers download in their account).
- Customer-group and tier prices in the price resolver (data model exists) → phase 4.
- DHL/DPD label creation, return portal (RMA) → phase 4 (returns are recorded manually in the admin).
- Gross/net switch for B2B groups is stored but the storefront still shows gross prices → phase 4 with group prices.

**Known issues:**
- Real Stripe/PayPal calls are implemented against the official APIs but could only be exercised with
  the test gateway (no credentials available); see docs/configuration.md for the webhook setup.
- The admin order page uses inline `confirm()` handlers – to be replaced when the CSP is introduced in phase 3.

## Phase 3 – Go-live readiness

### Plan
- [x] Legal: electronic withdrawal (account + guests via order number/email, EU 2023/2673), per-product withdrawal exclusion, cookie consent (essential only before consent), legal text admin
- [x] SEO: meta title/description templates + snippet preview, JSON-LD (Product, Offer, BreadcrumbList, Organization, WebSite/SearchAction), Open Graph/Twitter, XML sitemaps (async), editable robots.txt, redirect manager + 404 log, automatic 301 on slug change
- [x] Accessibility: WCAG 2.1 AA review of the default theme, keyboard-operable checkout
- [x] Security: CSP with nonces + headers (own listener instead of nelmio/security-bundle, ADR 0012), HTML sanitizing, audit log of admin changes, IP anonymisation in logs, Dependabot policy
- [x] Self-hosting: web installer `/install`, CLI installer, updater with maintenance mode, backup command (DB dump + media, optional S3 upload), release ZIP + Docker image workflow
- [x] Load test script (k6, 50 concurrent checkouts)
- [x] Go-live gate: end-to-end test (Panther) + manual checklist
- [x] Tests, docs, phase summary

### Summary
**Built:**
- **Legal:** withdrawal button „Vertrag widerrufen“ (§ 356a BGB) for guests and customers with
  confirmation of receipt by mail, merchant notification and a returns back office; per-product
  withdrawal exclusion; cookie consent banner (necessary only before consent, revocable in the footer).
- **SEO:** meta title/description templates with snippet preview, JSON-LD (Product/Offer/AggregateOffer,
  BreadcrumbList, Organization, WebSite + SearchAction), Open Graph/Twitter, XML sitemaps per language
  with hreflang and images (daily + command), editable robots.txt, automatic 301 on slug changes,
  redirect manager and a privacy-friendly 404 log with „create redirect“.
- **Security:** strict nonce-based CSP for the storefront and security headers, HTML sanitizing of admin
  rich text, audit log of all back-office changes, IP anonymisation in logs. Fixed a stored XSS
  (customer addresses rendered unescaped on order pages).
- **Self-hosting:** web installer `/install` (incl. database step for classic hosting), `symfostore:install`,
  `symfostore:update` with maintenance mode, `symfostore:maintenance`, `symfostore:backup` (pure-PHP dump +
  media + private files, local or S3, restore verified), release workflow (ZIP + GHCR images).
- **Go-live gate:** Panther browser test against a running shop (also in CI against the Docker stack),
  k6 load test (100 browsing + 50 checkout users, manual workflow), go-live checklist incl. legal and
  accessibility (BFSG) items.
- **Accessibility:** reviewed the default theme for WCAG 2.1 AA (skip link, landmarks, labels, live
  regions, focus, contrast); automated checks for lang/h1/alt/skip link/labels in the browser test.

**Quality:** 91 tests / 793 assertions + 2 browser tests, PHPStan level 8, PHP-CS-Fixer and Rector clean,
schema in sync with migrations.

**Fixed along the way:** the product buy box live controller failed in the browser (invalid
`data-loading` syntax) so add-to-cart did nothing – only visible in a real browser; shop defaults (taxes,
shipping, payment, legal texts) were only installed together with demo data; the Docker image used an
authoritative class map that would not load merchant code from `custom/`.

**Deferred:**
- Accessibility audit with assistive technology (NVDA/VoiceOver) – automated checks only.
- One-click updates from the admin → phase 4 (CLI updater + maintenance mode exist).

**Known issues:**
- The k6 script could not be run locally (k6 not installed); it runs in the manual „Load test“ workflow.
- On the development machine every PHP request through the Symfony CLI server takes ~6 s (also a plain
  `<?php echo 1;`), while `php -S` answers in < 0.5 s – an environment issue of Symfony CLI/php-cgi on
  Windows, not of the shop.

## Phase 4 – Growth

### Plan
Ordered by value for a typical German small shop; each block is committed separately.
- [x] Pricing: customer-group and tier prices in the price resolver, net display for B2B groups, rule-based cart promotions (percentage/fixed per category or cart, buy X get Y), coupon conditions
- [x] Digital goods: signed, expiring download links (guests too), download limits, license key pools assigned on payment
- [x] Catalog extras: delivery time per product/variant, cross-selling (related/accessories), wishlist, back-in-stock notification (double opt-in), product reviews (verified buyers, moderation, JSON-LD rating)
- [x] Search: `SearchEngine` interface with the MySQL implementation and a Meilisearch adapter (indexing via Messenger)
- [x] Marketing: newsletter double opt-in (consent log) with Brevo/Mailchimp sync, product feeds (Google Merchant Center XML, idealo CSV)
- [x] After-sales: customer return requests (RMA) in the account, store pickup shipping method, DHL parcel label adapter (Parcel DE API)
- [x] E-invoicing: ZUGFeRD/Factur-X (PDF/A-3 + XML) and XRechnung (UBL/CII) for B2B
- [x] Content: blog/CMS pages, editable mail templates in the admin
- [ ] ~~i18n: French~~ (deferred, ADR 0013) as third locale, generalised hreflang/sitemaps for any enabled locale
- [x] Integration: REST API (API Platform, token auth) for products/stock/orders, outgoing signed webhooks
- [x] Tests, docs, phase summary; final report

### Summary
**Built:**
- **Pricing:** customer-group and tier prices, net display for B2B groups, automatic promotions
  (percentage/fixed, categories, group, minimum value, time window) with exact per-rate tax.
- **Digital goods:** signed expiring download links (guests included), download limits, license-key
  pools with atomic assignment on payment.
- **Catalog:** delivery times, cross-selling, wishlist, back-in-stock alerts (double opt-in), reviews
  for verified buyers with moderation and rating rich snippets.
- **Search:** optional Meilisearch with automatic MySQL fallback and async indexing.
- **Marketing:** newsletter with double opt-in and consent record, Brevo/Mailchimp sync; Google
  Merchant and idealo feeds.
- **After-sales:** return requests (RMA) from the account, store pickup, DHL labels (Parcel DE API).
- **E-invoicing:** XRechnung 3 XML and ZUGFeRD PDF/A-3 (EN 16931).
- **Content:** blog and content pages; editable shop and e-mail texts per language.
- **Integration:** REST API (API Platform, bearer tokens) for products, stock, orders and shipments;
  signed outgoing webhooks with retries.

**Quality:** 133 tests / 1349 assertions + 2 browser tests, PHPStan level 8, CS-Fixer and Rector
clean, no deprecations, schema in sync with migrations. ADR 0013, docs/api.md, configuration docs.

**Fixed along the way:** catalog pages were never publicly cacheable (session touched by flashes,
the header login check and the admin 2FA subscriber); ICU messages mixing a plural selector with the
same plain argument failed silently; the store-pickup default lacked a rate on fresh installations.

**Deferred:** French locale, express checkout, multiple stock locations, one-click updates,
buy-X-get-Y promotions, credit notes as e-invoice (reasons in ADR 0013).

**Known issues:**
- Real calls to Brevo, Mailchimp, Meilisearch and DHL are implemented against their documented APIs
  and covered with mocked HTTP responses; they could not be run against the live services.
- On the development machine VS Code forwards 127.0.0.1:3306 (Ports view), which hides the local
  MariaDB for anything connecting to 127.0.0.1 – tests ran with `DATABASE_URL` pointing to `[::1]`.

## Storefront redesign

Branch `feat/storefront-redesign`. Frontend only (templates, CSS, Stimulus, translations);
admin, e-mails, PDFs and installer unchanged. Decisions: ADR 0014, tokens: docs/theming.md.

### Plan
- [x] Design tokens (accent 50–900, neutrals, semantic colours, radius, shadow, fluid type) and base styles
- [x] Components: buttons, inputs, badges, price block, quantity stepper, breadcrumb, pagination, alerts, empty state, drawer, accordion/tabs, skeleton; Stimulus: drawer, quantity, tabs, sticky header, sticky CTA, toast
- [x] Header: sticky with shadow, mobile row layout + search, off-canvas drawer with category accordion and language switch, desktop category bar with click/keyboard sub-menus (no clipping), cache-safe
- [x] Footer: columns / stacked on mobile, legal links, price notice, payment methods, newsletter
- [x] Home: hero, category tiles, recommendations and „Neu im Shop“ without duplicates, USP bar from configured data, mobile carousels
- [x] Product card: badges (sale/new/digital; „nur noch X“ in warning colour on the product page – the listing query has no stock count), clamp, price block with „statt“ and lowest-price note, stock dot, hover
- [x] Category & search: sticky sidebar, toolbar (count, sort, active chips, reset), mobile filter bottom sheet, grid 2/3/4, responsive pagination, scrollable sub-category chips
- [x] Product page: scroll-snap gallery with dots + thumbnails, sticky buy box, variant pills/swatches, quantity stepper, mobile sticky add-to-cart bar, tabs (desktop) / accordions (mobile)
- [x] Cart: card line items, sticky summary / mobile bottom bar, add-to-cart toast
- [x] Checkout: step indicator, autocomplete/inputmode, method cards, collapsible mobile summary; full summary directly above „Zahlungspflichtig bestellen“
- [x] Customer area: auth cards, account navigation tabs on mobile, tables → cards
- [x] Remaining pages (content, legal, blog, confirmation, withdrawal, stock, newsletter, test gateway, breadcrumbs, flashes), cookie consent sheet
- [x] Responsive Panther test (375/768/1280, overflow, drawers via keyboard, screenshots), Lighthouse
- [x] ADR 0014, docs/theming.md, overrides README, changelog, final report
