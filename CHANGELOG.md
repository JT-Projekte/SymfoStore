# Changelog

All notable changes to this project are documented here. The format follows
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and the project uses [SemVer](https://semver.org/).

## [Unreleased]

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
