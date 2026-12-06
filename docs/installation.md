# Installation

SymfoStore runs either as a Docker stack (recommended) or on classic PHP hosting. In both cases the
**web installer** at `https://<your-shop>/install` guides you through the setup: it checks the
requirements, asks for the database (classic hosting only), the shop data and the first admin, and
installs taxes (19 %/7 %), shipping (DHL), payment methods and starter legal texts. It disappears
once the first admin exists.

## Requirements

- PHP 8.3 or 8.4 with `intl`, `pdo_mysql`, `mbstring`, `dom`, `zip`, `sodium`, `fileinfo` and `gd`
  (or `imagick`), `memory_limit` ≥ 256M
- MySQL 8.0+ or MariaDB 10.11+
- 2 GB RAM, a cron job every minute (without a permanent worker)
- Redis and a permanent Messenger worker are optional

## Docker (recommended)

```bash
cp .env .env.local                     # set APP_SECRET, MAILER_DSN, DEFAULT_URI=https://shop.example.com
SERVER_NAME=shop.example.com docker compose -f compose.yaml -f compose.prod.yaml up -d
```

Caddy obtains a Let's Encrypt certificate for `SERVER_NAME` automatically. On every start the `php`
container applies database migrations and new defaults; the `worker` container consumes background
jobs (mails, image variants, sitemap). Open `https://shop.example.com/install` to finish the setup.

Prebuilt images are published for every release: `ghcr.io/jt-projekte/symfostore-php` and
`ghcr.io/jt-projekte/symfostore-caddy` (pin a version with `IMAGE_TAG=1.2.0`). Set `LOAD_DEMO_DATA=1`
once to start with the demo shop instead.

## Classic hosting (no root, no Docker)

1. Download `symfostore-<version>.zip` from the GitHub releases (contains `vendor/` and compiled
   assets), upload it and point the document root of your domain to `public/`.
2. Open `https://<your-shop>/install`. Enter the database credentials – the installer writes them to
   `.env.local` (or create that file yourself, see below) – then the shop data and the first admin.
3. Add a cron job that processes background jobs every minute:

```cron
* * * * * cd /path/to/shop && php bin/console messenger:consume async scheduler_shop --time-limit=55 --quiet
```

Mails, image variants and other background work are delayed by at most one minute.

Minimal `.env.local` if you prefer to write it yourself:

```dotenv
APP_ENV=prod
APP_SECRET=<32 random hex characters>
DATABASE_URL="mysql://user:password@127.0.0.1:3306/symfostore?serverVersion=mariadb-10.11.6&charset=utf8mb4"
MAILER_DSN=smtp://user:password@smtp.example.com:587
DEFAULT_URI=https://shop.example.com
```

### Protecting the installer

Until the first admin exists, anyone who reaches `/install` first can set up the shop. On a public
server either install right after uploading or set `INSTALL_TOKEN=<random>` in `.env.local` and open
`/install?token=<random>`.

## Command line installation

```bash
php bin/console symfostore:install \
    --shop-name="Kaffeerösterei Nord" --company="Rösterei Nord GmbH" --email=info@example.com \
    --admin-email=you@example.com --admin-name="Your Name"        # asks for the password
```

Options: `--small-business` (§ 19 UStG), `--demo` (demo catalog), `--admin-password=…`. Without a
TTY (`-n`) and without a password, a random password is generated and printed once.

After the installation log in at `/admin` (or your `ADMIN_PATH`); two-factor authentication is set up
on the first login. Then check *System → Settings* (company data, bank account) and *Legal texts*.

## Next steps

- [Configuration](configuration.md) – mail, payment providers, Redis, storage
- [Updating](updating.md) and [backups](backup.md)
- [Security](security.md)

## Local development

See the README: `make up` (Docker) or the Symfony CLI with `LOCAL=1`.
