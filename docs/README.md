<!-- file generated with AI assistance: Claude Code - 2026-12-14 22:36:16 UTC -->

# Documentation

[Package README](../README.md)

| File | Content |
|---|---|
| [schema-and-indexes.md](schema-and-indexes.md) | Table, per-model vector indexes, distances, full-text indexes, mirroring them in migrations |
| [scoping-and-api.md](scoping-and-api.md) | Constructor, model scope, writes, search, deletes, scores, validation, public constants |
| [filters.md](filters.md) | Document schema, portable neuron-ai filters and the SQL they compile to, raw filters |
| [keyword-search.md](keyword-search.md) | Full-text search: query parsing, ranking, languages, stemming |
| [doctrine.md](doctrine.md) | The optional DBAL type `vector` and the ORM schema tool |
| [development.md](development.md) | Running the unit and integration tests, CI |

Where to start: [scoping-and-api.md](scoping-and-api.md), because every read and write goes through an instance scoped to one model.
