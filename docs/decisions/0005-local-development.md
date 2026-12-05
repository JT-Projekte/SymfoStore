# 0005 – Local development without Docker

Date: 2026-12-05 · Status: accepted

The maintainer develops with the Symfony CLI and a local MariaDB (XAMPP 10.4) on Windows.

- `make <target> LOCAL=1` runs every Makefile target through `symfony php` / `symfony console`.
- MariaDB 10.4 is below the supported minimum (MySQL 8.0 / MariaDB 10.11) and only used locally;
  migrations are generated there but CI runs them from an empty database on **MySQL 8.0** and
  **MariaDB 10.11** and validates the schema, so portability is enforced.
- MySQL commits DDL implicitly, so migrations are configured as non-transactional
  (`doctrine_migrations.transactional: false`).
- The Docker stack (`compose.yaml` + `compose.override.yaml`) is still the default way to run the
  shop and is exercised by the CI "Docker stack smoke test" job.
