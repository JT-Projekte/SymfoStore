# Backups

```bash
php bin/console symfostore:backup            # keeps the newest 7 backups
php bin/console symfostore:backup --keep=30
```

Each backup is one ZIP `symfostore-YYYYMMDD-HHMMSS.zip` with

- `database.sql` – complete dump of the database (created in PHP, no `mysqldump` needed),
- `media/` – product images and other uploads,
- `private/` – invoices, credit notes and digital products.

Backups are stored in `var/storage/private/backups` (Docker: the `private_storage` volume). Run it
daily via cron:

```cron
30 2 * * * cd /path/to/shop && php bin/console symfostore:backup --quiet
```

Docker: `docker compose exec php bin/console symfostore:backup`.

## Off-site backups (S3-compatible storage)

A backup on the same server does not help when the server is lost. Store backups in an S3-compatible
object storage (AWS S3, Hetzner Object Storage, IONOS, MinIO, …):

```bash
composer require league/flysystem-aws-s3-v3
```

`custom/config/packages/flysystem.yaml`:

```yaml
services:
    backup.s3_client:
        class: Aws\S3\S3Client
        arguments:
            - version: latest
              region: '%env(BACKUP_S3_REGION)%'
              endpoint: '%env(BACKUP_S3_ENDPOINT)%'
              use_path_style_endpoint: true
              credentials:
                  key: '%env(BACKUP_S3_KEY)%'
                  secret: '%env(BACKUP_S3_SECRET)%'

flysystem:
    storages:
        backup.storage:
            adapter: 'aws'
            options:
                client: 'backup.s3_client'
                bucket: '%env(BACKUP_S3_BUCKET)%'
                prefix: 'symfostore'
```

Then set the `BACKUP_S3_*` variables in `.env.local`. Use a bucket with versioning or object lock
and a key that may only write to it.

## Restore

1. Switch on maintenance mode: `php bin/console symfostore:maintenance on`.
2. Unzip the backup.
3. Import the database (this replaces all tables):
   `mysql -u USER -p DATABASE < database.sql`
4. Copy `media/` to `public/media/uploads/` and `private/` to `var/storage/private/`.
5. `php bin/console cache:clear` and `php bin/console symfostore:update`.
6. `php bin/console symfostore:maintenance off`.

Test the restore once on a second system – a backup that was never restored is only a hope.
