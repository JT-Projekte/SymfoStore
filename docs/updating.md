# Updating

Make a [backup](backup.md) first: `php bin/console symfostore:backup`.

## Docker

```bash
IMAGE_TAG=1.3.0 docker compose -f compose.yaml -f compose.prod.yaml pull
IMAGE_TAG=1.3.0 docker compose -f compose.yaml -f compose.prod.yaml up -d
```

The `php` container applies migrations and new defaults on start (`symfostore:install --upgrade-only`).

## Classic hosting

1. `php bin/console symfostore:maintenance on` – visitors see a 503 page. IPs listed in
   `MAINTENANCE_ALLOWED_IPS` (e.g. your own) can still use the shop.
2. Upload the new release ZIP over the existing installation. Keep `.env.local`, `custom/`,
   `templates/overrides/`, `public/media/` and `var/storage/`.
3. Run:

```bash
php bin/console cache:clear
php bin/console symfostore:update        # migrations, new defaults, sitemap
php bin/console symfostore:maintenance off
```

`symfostore:update` switches maintenance mode on by itself when you skip step 1. If a step fails,
maintenance mode stays on so customers do not see a half-updated shop; fix the problem (or restore
the backup) and run `symfostore:maintenance off`.

## Breaking changes

Read the release notes before updating across a major version. Template overrides in
`templates/overrides/` may need adjustments when the core template they replace changed.
