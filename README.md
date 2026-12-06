# SymfoStore

A lean, self-hostable **single-store e-commerce system** built with Symfony – physical and digital
products, German/EU legal compliance and SEO built in, no plugin zoo.

> Status: under active development (see [docs/progress.md](docs/progress.md)).

## Features (so far)

- Catalog with variants (size, colour, pack size), categories, properties, manufacturers and media
- Responsive, accessible storefront (Tailwind, Turbo, Live Components) in German and English
- Filters, sorting, pagination and full-text search
- Customer accounts with double opt-in, password reset and rate limiting
- Admin (EasyAdmin) with least-privilege roles and mandatory two-factor authentication
- Gross/net pricing on an integer `Money` type, German tax defaults, price history

## Quick start (Docker)

```bash
git clone https://github.com/JT-Projekte/SymfoStore.git && cd SymfoStore
make up
```

- Shop: <https://localhost> (accept the local certificate) – Mailpit: <http://localhost:8025>
- Admin: <https://localhost/admin> – `admin@example.com` / `admin-demo-2026`
  (you are asked to set up two-factor authentication on first login)
- Demo customer: `kunde@example.com` / `kunde-demo-2026`

## Quick start (Symfony CLI, no Docker)

Requirements: PHP 8.3+ (intl, pdo_mysql, gd, zip, sodium), Composer, MySQL 8.0+ / MariaDB 10.11+.

```bash
composer install
echo 'DATABASE_URL="mysql://user:pass@127.0.0.1:3306/symfostore?serverVersion=8.0.36&charset=utf8mb4"' > .env.local
echo 'APP_SECRET='$(php -r 'echo bin2hex(random_bytes(16));') >> .env.local
make db-reset LOCAL=1        # schema + demo data
make assets LOCAL=1          # Tailwind CSS
symfony serve
```

## Development

| Command | What it does |
|---|---|
| `make test` | PHPUnit (the test database is prepared automatically) |
| `make stan` | PHPStan level 8 |
| `make fix` / `make cs` | Rector + PHP-CS-Fixer / style check |
| `make qa` | Everything CI runs |
| `make worker` | Process async messages (mails, image variants) |

Append `LOCAL=1` to run any target with the Symfony CLI instead of Docker.

## Documentation

- [Installation](docs/installation.md) · [Configuration](docs/configuration.md) · [Updating](docs/updating.md) · [Backups](docs/backup.md)
- [Security](docs/security.md) · [Go-live checklist](docs/go-live-checklist.md) · [Extending](docs/extending.md) · [REST API & webhooks](docs/api.md)
- [Architecture decisions](docs/decisions/) · [Progress](docs/progress.md) · [Changelog](CHANGELOG.md)

## License

MIT – see [LICENSE](LICENSE). The bundled Inter font is licensed under the SIL Open Font License.
