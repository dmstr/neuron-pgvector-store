<!-- file generated with AI assistance: Claude Code - 2026-12-14 22:36:16 UTC -->

# Schema and indexes

[Documentation index](README.md) · [Package README](../README.md)

All embedding models share one table. The vector column has no dimension; each model gets a partial index on a cast of that column, so models with different dimensions live side by side and each search can still use an index.

## The table

`setupTable()` runs `CREATE EXTENSION IF NOT EXISTS vector` and creates the table `<table>` (constructor argument `tableName`, default `neuron_documents`):

| Column | Type |
| --- | --- |
| `id` | `UUID NOT NULL PRIMARY KEY` |
| `content` | `TEXT` |
| `source_type`, `source_name` | `VARCHAR(255)` |
| `metadata` | `JSONB NOT NULL DEFAULT '{}'` |
| `model` | `VARCHAR(190) NOT NULL` |
| `vector` | `vector NOT NULL` (no dimension) |

It also creates a GIN index on `metadata` (`idx_<table>_metadata`), a B-tree index on `(source_type, source_name)` (`idx_<table>_source`) and one full-text index per keyword language (see below). It creates no vector index, because those are per model. All statements use `IF NOT EXISTS`, so calling `setupTable()` again is harmless. `dropTable()` runs `DROP TABLE IF EXISTS <table>`.

The table name is written into the statements and into the index names as it is, without quoting or validation. Pass a constant, unquoted identifier without schema prefix: a schema-qualified name such as `rag.documents` produces invalid index names.

## Per-model vector indexes

`ensureModelIndex($model, $dimension)` creates the partial index of one model. With the default HNSW method and cosine distance:

```sql
CREATE INDEX IF NOT EXISTS idx_<table>_vector_<hash>
    ON <table> USING hnsw ((vector::vector(<dimension>)) vector_cosine_ops)
    WHERE model = '<model>'
```

`<hash>` is the first 12 hex characters of `sha1($model)`, because model names may contain `:`, `.` and `/` and PostgreSQL truncates identifiers at 63 characters. `modelIndexName($model)` returns the name and `modelIndexExists($model)` checks whether it exists on the current `search_path`. For a table `embedding` the index of `nomic-embed-text` is `idx_embedding_vector_6f5738e62b5b` and that of `mxbai-embed-large` is `idx_embedding_vector_d281fab09939`.

A scoped search casts the column exactly like this index expression and inlines the model as a literal, so the planner can use the model's partial index ([scoping-and-api.md](scoping-and-api.md)).

The access method comes from `setupTable(string $indexMethod = 'hnsw')`, validated against `^[a-z_]+$`. It is stored on that instance (and its `forModel()` copies) only; a newly constructed store uses `hnsw` again. Call `ensureModelIndex()` on the instance that ran `setupTable()` if you use another method such as `ivfflat`. pgvector's HNSW index supports at most 2000 dimensions, which is also the store's dimension limit.

## Distances

The opclass follows the store's `Distance`, the fourth constructor argument (`new PgVectorStore($pdo, 'neuron_documents', 4, Distance::L2)`):

| `Distance` | Operator | Opclass |
| --- | --- | --- |
| `Cosine` (default) | `<=>` | `vector_cosine_ops` |
| `InnerProduct` | `<#>` | `vector_ip_ops` |
| `L1` | `<+>` | `vector_l1_ops` |
| `L2` | `<->` | `vector_l2_ops` |

An index only serves searches with its own operator, so construct the store with the same `Distance` for indexing and searching. How the distance becomes a score is described in [scoping-and-api.md](scoping-and-api.md#scores).

## Full-text indexes

`ensureKeywordIndex($language)` creates the full-text index of one language; `setupTable()` calls it for every language in `PgVectorStore::KEYWORD_LANGUAGES` (`german`, `english`):

```sql
CREATE INDEX IF NOT EXISTS idx_<table>_fts_<language>
    ON <table> USING gin (to_tsvector('<language>'::regconfig, coalesce(content, '')))
```

`keywordIndexName($language)` returns the name. The index covers the rows of all models; the model is a condition of the query, not of the index. There is no `tsvector` column, so writes are the same with or without keyword search. Supporting another language means a new entry in `KEYWORD_LANGUAGES`, a new index and, in applications with their own migrations, a new migration.

## Managing the schema in migrations

An application that manages its schema with migrations mirrors these statements there instead of calling `setupTable()` at runtime: the table, `idx_<table>_metadata`, `idx_<table>_source`, one `idx_<table>_fts_<language>` per language with exactly the expression above (for a table `embedding`: `idx_embedding_fts_german` and `idx_embedding_fts_english`) and one `idx_<table>_vector_<hash>` per model. Because every statement uses `IF NOT EXISTS`, such a migration is harmless where `setupTable()` already ran. A change to the table, an index name or an index expression in this package is therefore a breaking change and is listed as such in the [CHANGELOG](../CHANGELOG.md). With Doctrine, see [doctrine.md](doctrine.md) for keeping the table out of the generated schema.

See also: [scoping-and-api.md](scoping-and-api.md) · [keyword-search.md](keyword-search.md) · [doctrine.md](doctrine.md)
