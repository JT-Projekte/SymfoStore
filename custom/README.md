# Merchant customizations

Everything in this directory belongs to the shop owner and is never touched by updates.

- `custom/bundles.php` – return `[My\Bundle::class => ['all' => true]]` to register your own bundles.
- `custom/config/packages/*.yaml` – configuration overrides (e.g. Redis cache, S3 storage).
- `custom/config/services.yaml` – your own services (namespace `Custom\`, autoloaded from `custom/`).
- `custom/config/routes/*.yaml` – additional routes.

See `docs/extending.md`.
