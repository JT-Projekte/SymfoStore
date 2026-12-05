# Installation

SymfoStore runs either as a Docker stack (recommended) or on classic PHP hosting.

## Requirements

- PHP 8.3 or 8.4 with `intl`, `pdo_mysql`, `gd` (or `imagick`), `zip`, `sodium`
- MySQL 8.0+ or MariaDB 10.11+
- 2 GB RAM, a cron job every minute (without a permanent worker)
- Redis and a permanent Messenger worker are optional

## Docker (recommended)

```bash
cp .env .env.local                     # then set APP_SECRET, MAILER_DSN, …
SERVER_NAME=shop.example.com APP_SECRET=… \
docker compose -f compose.yaml -f compose.prod.yaml up -d
```

Caddy obtains a Let's Encrypt certificate for `SERVER_NAME` automatically. The `php` container runs
database migrations on start; the `worker` container consumes async messages (mails, image variants).
Create the first admin:

```bash
docker compose exec php bin/console symfostore:admin:create you@example.com "Your Name"
```

Set `LOAD_DEMO_DATA=1` once to start with the demo shop.

## Classic hosting (no root, no Docker)

1. Upload the release ZIP (contains `vendor/` and compiled assets) and point the document root to `public/`.
2. Create `.env.local` with `APP_ENV=prod`, `APP_SECRET`, `DATABASE_URL`, `MAILER_DSN`.
3. Run `php bin/console doctrine:migrations:migrate` and `php bin/console symfostore:admin:create`.
4. Without a permanent worker, add a cron job that processes async messages every minute:

```cron
* * * * * cd /path/to/shop && php bin/console messenger:consume async scheduler_shop --time-limit=55 --quiet
```

Mails, image variants and other background work are delayed by at most one minute.

## Local development

See the README: `make up` (Docker) or the Symfony CLI with `LOCAL=1`.
