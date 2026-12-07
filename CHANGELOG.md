# Changelog

All notable changes to this project are documented here. The format follows
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and the project uses [SemVer](https://semver.org/).

## [Unreleased]

### Changed – Storefront redesign
- New design system: Tailwind v4 tokens (accent scale, neutrals, semantic colours, radius, shadow,
  fluid type), component classes and Inter as Latin subset; re-branding via accent scale and font
  (`docs/theming.md`).
- Fully responsive storefront from 320 px: sticky header with mobile drawer and search, desktop
  category menus by hover, click and keyboard; filter bottom sheet with active-filter chips;
  swipeable product gallery, sticky buy box and mobile add-to-cart bar; cart cards with quantity
  stepper; checkout with steps, choice cards and mobile summary; account tabs and order cards;
  cookie consent as bottom sheet with equal-weight choices.
- Add-to-cart toast instead of a page change; sale badges and the 30-day lowest price on every
  product card with a compare-at price; „Neu im Shop“ no longer repeats recommended products.
- Twig blocks around all major storefront regions (`templates/overrides/README.md`).
- Responsive Panther test (`tests/E2E/ResponsiveTest.php`).

### Fixed – Storefront redesign
- hreflang alternates are absolute URLs; legal pages have a meta description.
- The lowest-price note on the product page is shown net in net-price mode.
- Links in running text are underlined (not distinguished by colour alone).

### Added – Phase 4 (Growth)
- Customer-group and tier prices, net display for B2B groups, automatic promotions.
- Signed expiring download links, download limits, license-key pools.
- Delivery times, cross-selling, wishlist, back-in-stock alerts, moderated reviews of verified buyers.
- Optional Meilisearch search with MySQL fallback.
- Newsletter with double opt-in (Brevo/Mailchimp sync), Google Merchant and idealo feeds.
- Return requests from the account, store pickup, DHL labels.
- XRechnung and ZUGFeRD e-invoices.
- Blog and content pages, editable shop and e-mail texts.
- REST API (API Platform) and signed webhooks.

### Fixed – Phase 4
- Catalog pages were never publicly cacheable (session accessed on every request).

### Added – Phase 3 (Go-live readiness)
- Withdrawal button „Vertrag widerrufen“ (§ 356a BGB) for guests and customers, receipt confirmation
  mail, merchant notification, returns back office; per-product withdrawal exclusion.
- Cookie consent banner (necessary only before consent, revocable via the footer).
- SEO: meta templates + snippet preview, JSON-LD, Open Graph, XML sitemaps with hreflang and images,
  editable robots.txt, automatic 301 on slug changes, redirect manager, 404 log.
- Security: nonce-based CSP and security headers, HTML sanitizer for rich text, audit log of admin
  changes, IP anonymisation in logs, `SECURITY.md`.
- Self-hosting: web installer `/install`, `symfostore:install`, `symfostore:update`, maintenance mode,
  `symfostore:backup` (local or S3), release ZIP and GHCR images on tags.
- Go-live gate: Panther browser test, k6 load test, go-live checklist.

### Fixed – Phase 3
- Customer addresses were rendered unescaped on order pages (stored XSS).
- Product buy box live controller failed in browsers (add to cart without effect).
- Shop defaults (taxes, shipping, payment methods, legal texts) are installed without demo data.
- Docker image: merchant code in `custom/` was not autoloaded.

### Added – Phase 2 (Selling)
- Cart for guests and customers (merge on login), Turbo mini-cart, quantity changes, stock checks, coupons.
- One-page checkout with Packstation support, server-side revalidation and „Zahlungspflichtig bestellen“.
- Base prices (PAngV), lowest price of the last 30 days next to compare-at prices, minimum order value.
- Shipping zones, methods, weight/value tiers, free-shipping threshold, shipping info page.
- Orders with snapshots, gapless numbers, order/payment/shipping state machines, timeline and notes.
- Payments: Stripe Checkout, PayPal, prepayment, test gateway; verified, idempotent webhooks; refunds.
- Invoices and credit notes as immutable PDFs (§ 14 UStG, § 19 UStG switch).
- Transactional mails (confirmation with withdrawal policy + model form, payment, shipment, cancellation, refund).
- Customer account: orders, documents, downloads, address book, JSON data export, deletion request.
- Admin: order management (confirm payment, partial shipments with tracking, cancel, refund, return),
  coupons, shipping, payment methods, versioned legal texts, download files.
- Automatic cancellation of unpaid orders (Symfony Scheduler / cron).

### Added – Phase 1 (Foundation)
- Modular monolith skeleton (Symfony 7.4, Doctrine ORM 3, PHP 8.3+), Docker Compose stack
  (Caddy, PHP-FPM, MySQL 8, Redis, worker), Makefile, GitHub Actions CI.
- `Money` value object on brick/money, domain events, timestamps, soft delete, UUID v7 ids.
- Customer accounts: registration with double opt-in, login, logout, password reset, rate limiting.
- Admin users with roles (admin, shop manager, support, warehouse) and mandatory TOTP 2FA.
- Shop settings page, German tax defaults (19 %, 7 %, 0 %).
- Catalog: products (physical/digital/service), variants, categories (tree), properties,
  manufacturers, media with async WebP variants – full admin CRUD.
- Storefront: responsive, accessible Tailwind theme, category navigation, home page, category
  listing with filters, sorting and pagination, product page with live variant selection, search.
- Demo data: 49 products with 266 variants (`symfostore:demo:load`).
