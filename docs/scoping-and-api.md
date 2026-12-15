<!-- file generated with AI assistance: Claude Code - 2026-12-14 22:36:16 UTC -->

# Scoping and API

[Documentation index](README.md) · [Package README](../README.md)

## Constructor

```php
new PgVectorStore(
    PDO $pdo,
    string $tableName = 'neuron_documents',
    int $topK = 4,
    Distance $distance = Distance::Cosine,
    ?DocumentSchema $schema = null,
);
```

The schema declares the metadata fields that filters may name ([filters.md](filters.md)); without one, `DocumentSchema::default()` is used. The store always adds the filterable string field `model`. Table name, distance and schema are not stored in the database, so pass the same values at every construction.

## Model scope

Reads and writes go through an instance scoped to one embedding model:

```php
$nomic = $store->forModel('nomic-embed-text', 768);
```

`forModel()`, `withFilters()` and `withTopK()` return modified copies and never change the instance they are called on, so a store registered as a shared service can be scoped freely. `getModel()` and `getDimension()` return the scope (`null` when unscoped).

A scoped instance only reads and writes rows of its model:

- `addDocument()` and `addDocuments()` upsert by id and write the model into each row. Before the first row is written, every document is validated against the schema, a document without embedding is refused (`VectorStoreException`) and a vector whose length differs from the scoped dimension is refused (`InvalidArgumentException`). The rows are not written in a transaction of their own; wrap the call in one if a database error must not leave a partial batch.
- `search(SearchRequest $request)` returns at most the request's `topK` (the store's without one) rows of the scoped model, restricted by the scope of `withFilters()` and the request's filters, nearest first.
- `keywordSearch($query, $language)` returns at most the store's `topK` rows of the scoped model, restricted by the scope of `withFilters()` ([keyword-search.md](keyword-search.md)). During a reindex a document has rows of two models; the scope keeps the hits free of stale rows and duplicate ids.
- `countBy($sourceType, $sourceName)` counts the scoped model's rows of one source group.
- `delete()` and `deleteBy()` delete only the scoped model's rows.

Every returned document carries its model in the metadata under `model`. On an unscoped instance `addDocument(s)()`, `search()`, `keywordSearch()` and `countBy()` throw a `LogicException`, while `delete()` and `deleteBy()` delete across all models.

`withFilters(array $filters)` takes key/value pairs that are matched by JSONB containment (`metadata @> ...`) and validated like `Filter::eq()` conditions; it applies to `search()` and `keywordSearch()`. `withTopK(int $topK)` sets the limit for `keywordSearch()` and for search requests without `topK`.

## Search internals

With the `hnsw` index method, `search()` runs `SET hnsw.iterative_scan = strict_order` on the connection before the query. HNSW hands out `hnsw.ef_search` (default 40) candidates before the filters apply; when they all belong to other models or collections, a search without iterative scans finds nothing. The setting stays on the PDO session. `hnsw.iterative_scan` and the per-model partial expression indexes need pgvector >= 0.8, which is why the README asks for that version.

`searchSql($request)` and `searchParameters($request)` return the statement and its parameters, and `keywordSearchSql($language)` and `keywordSearchParameters($query)` those of the keyword search, for example for `EXPLAIN`.

## Scores

`Document::getScore()` of a `search()` hit is `VectorSimilarity::similarityFromDistance()` of the distance, which in neuron-ai 4.x is `1 - distance`. Its range depends on the `Distance`:

| `Distance` | pgvector returns | Score |
| --- | --- | --- |
| `Cosine` | cosine distance, 0..2 | cosine similarity, -1..1 |
| `InnerProduct` | negative inner product | `1 + inner product` |
| `L1`, `L2` | distance, >= 0 | `1 - distance`, at most 1 and possibly negative |

Higher is closer in every case, and the order of the hits follows the distance. Scores are not normalised: they are comparable within one model and one distance only, never across models. The score of a `keywordSearch()` hit is the `ts_rank_cd` value and is not comparable with either.

## Deletes

- `delete(FilterExpression $filters)` deletes the rows matching a portable filter ([filters.md](filters.md)).
- `deleteBy($sourceType, $sourceName = null)` is shorthand for `delete()` with `sourceType` (and `sourceName`); the neuron-ai 3.x name `deleteBySource()` does not exist.
- `deleteByModel($model, array $filters = [])` deletes all rows of one model, optionally only those whose metadata contains `$filters`, on scoped and unscoped instances alike.

```php
$nomic->deleteBy('chunk', $sourceName);   // this model only
$store->deleteBy('chunk', $sourceName);   // all models
$store->delete(Filter::where('sourceType', 'chunk')->where('collection', 'manuals'));
$store->deleteByModel('nomic-embed-text', ['collection' => 'manuals']);
```

`sourceType` and `sourceName` are grouping keys chosen by the caller, for example a source kind and the id of the source document; the store only uses them to replace, count or delete a group of rows.

## Reading the table outside the store

`PgVectorStore::hydrate(array $row)` builds a neuron-ai `Document` from a table row (`id`, `content`, `source_type`, `source_name`, `metadata`, `model`) without score, so other readers of the table, for example an admin API, build the same document. The row's model goes into the metadata key `model`; metadata keys reserved by neuron-ai (`DocumentSchema::RESERVED_FIELDS`) and a stored `model` key are skipped.

## Validation of SQL literals

Model names, dimensions, keyword languages and the index method end up in SQL as literals, because index expressions and partial-index predicates cannot take bound parameters. They are validated; every other value is a bound parameter.

| Value | Rule | Checked in |
| --- | --- | --- |
| model | matches `PgVectorStore::MODEL_PATTERN` (`^[A-Za-z0-9][A-Za-z0-9._:/-]*$`), at most `MAX_MODEL_LENGTH` (190) characters | `forModel()`, `ensureModelIndex()`, `deleteByModel()` |
| dimension | 1..`MAX_DIMENSION` (2000) | `forModel()`, `ensureModelIndex()` |
| language | in `KEYWORD_LANGUAGES`; `assertValidKeywordLanguage()` is public | `ensureKeywordIndex()`, `keywordIndexName()`, `keywordSearch()` |
| index method | `^[a-z_]+$` | `setupTable()` |

Violations throw an `InvalidArgumentException`. The table name is not validated, see [schema-and-indexes.md](schema-and-indexes.md#the-table).

Public constants: `MODEL_FIELD` (`model`), `MODEL_PATTERN`, `MAX_MODEL_LENGTH`, `MAX_DIMENSION`, `KEYWORD_LANGUAGES`.

See also: [schema-and-indexes.md](schema-and-indexes.md) · [filters.md](filters.md) · [keyword-search.md](keyword-search.md)
