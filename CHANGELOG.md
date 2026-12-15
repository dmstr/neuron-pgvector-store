<!-- file generated with AI assistance: Claude Code - [2026-11-25 15:33:32 UTC] -->

# Changelog

All notable changes to this package. The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/); versions follow [SemVer](https://semver.org/) and come from the Git tags.

## [Unreleased]

### Changed

- README restructured into Introduction, Installation, Configuration, Usage and Features; the details moved to `docs/` (schema and indexes, scoping and API, filters, keyword search, Doctrine type, development). The docs now also describe the score range per `Distance`, the index-method scope of `setupTable()` and the unvalidated table name.

### Fixed

- Model names and the index method with a trailing newline are rejected: `MODEL_PATTERN` and the index-method pattern now use the `D` modifier, so `$` no longer matches before a final newline.
- `addDocuments()` checks the vector length of every document before the first row is written; a batch with one vector of the wrong length no longer leaves the documents before it upserted.

## [0.1.0] - 2026-11-25

Initial public release.

### Added

- `PgVectorStore`, a model-agnostic PostgreSQL pgvector store implementing the neuron-ai 4.x `VectorStoreInterface`: one table for the vectors of several embedding models, a partial HNSW index per model, upserts by id, portable filters validated against a `DocumentSchema`, and full-text keyword search with one GIN index per language.
- `Distance` with the pgvector operators and index opclasses (cosine, inner product, L1, L2).
- Optional Doctrine DBAL type `Doctrine\VectorType` for `vector` and `vector(N)` columns.
- PHPUnit suites `unit` (no database) and `integration` (PostgreSQL with pgvector), and a GitHub Action running both.

### Notes

- Licensed under MIT.
- Requires PHP >= 8.5 and `neuron-core/neuron-ai` `^4.1`.

[Unreleased]: https://github.com/dmstr/neuron-pgvector-store/compare/0.1.0...HEAD
[0.1.0]: https://github.com/dmstr/neuron-pgvector-store/releases/tag/0.1.0
