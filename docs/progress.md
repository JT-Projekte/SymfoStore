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
- [ ] Legal: electronic withdrawal (account + guests via order number/email, EU 2023/2673), per-product withdrawal exclusion, cookie consent (essential only before consent), legal text admin
- [ ] SEO: meta title/description templates + snippet preview, JSON-LD (Product, Offer, BreadcrumbList, Organization, WebSite/SearchAction), Open Graph/Twitter, XML sitemaps (async), editable robots.txt, redirect manager + 404 log, automatic 301 on slug change
- [ ] Accessibility: WCAG 2.1 AA review of the default theme, keyboard-operable checkout
- [ ] Security: nelmio/security-bundle (CSP with nonces, headers), HTML sanitizing, audit log of admin changes, IP anonymisation in logs, Dependabot policy
- [ ] Self-hosting: web installer `/install`, CLI installer, updater with maintenance mode, backup command (DB dump + media, optional S3 upload), release ZIP + Docker image workflow
- [ ] Load test script (k6, 50 concurrent checkouts)
- [ ] Go-live gate: end-to-end test (Panther) + manual checklist
- [ ] Tests, docs, phase summary
