<!-- file generated with AI assistance: Claude Code - 2026-12-14 22:36:16 UTC -->

# Development

[Documentation index](README.md) · [Package README](../README.md)

The PHPUnit 12 configuration `phpunit.dist.xml` has two suites:

- `unit` (`tests/Unit`) needs no database: it checks the SQL the filters compile to, the validation of SQL literals, the schema validation and the Doctrine type. The in-memory SQLite connection it uses only satisfies the constructor.
- `integration` (`tests/Integration`) runs against PostgreSQL with pgvector. It creates the extension and the scratch table `pgvector_store_test`, and drops the table after each test. The connection is configured with the libpq environment variables `PGHOST` (required), `PGPORT` (default `5432`), `PGDATABASE` (default `postgres`), `PGUSER` (default `postgres`) and `PGPASSWORD` (default empty), see `tests/Integration/PostgresConnection.php`. Without `PGHOST` the integration tests are skipped.

PHP 8.5 needs `pdo_pgsql` and `pdo_sqlite`:

```bash
composer install
vendor/bin/phpunit --testsuite unit

docker run --rm -d --name pgvector-test -e POSTGRES_PASSWORD=postgres \
    -p 5432:5432 pgvector/pgvector:0.8.6-pg16
PGHOST=127.0.0.1 PGPASSWORD=postgres \
    vendor/bin/phpunit --testsuite integration --fail-on-skipped
docker stop pgvector-test
```

`--fail-on-skipped` turns a missing `PGHOST` into a failure instead of a silent skip.

The GitHub Action `.github/workflows/tests.yml` runs `composer validate --strict` and both suites on PHP 8.5 with a `pgvector/pgvector:0.8.6-pg16` service container, for pushes to `main`, `master` and `feature/**` and for pull requests.

A change to the table, an index name or an index expression breaks applications that mirror the schema in their own migrations: list it as breaking in the [CHANGELOG](../CHANGELOG.md) and add the steps to an `upgrading.md` in this directory.

See also: [schema-and-indexes.md](schema-and-indexes.md) · [scoping-and-api.md](scoping-and-api.md)
