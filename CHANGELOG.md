# Changelog

All notable changes to this project are documented here. The format follows
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/) and the project uses [SemVer](https://semver.org/).

## [Unreleased]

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
