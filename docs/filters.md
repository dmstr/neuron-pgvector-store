<!-- file generated with AI assistance: Claude Code - 2026-12-14 22:36:16 UTC -->

# Filters and document schema

[Documentation index](README.md) · [Package README](../README.md)

The store implements the neuron-ai 4.x `VectorStoreInterface`: `getSchema()`, `addDocument()`, `addDocuments()`, `delete(FilterExpression)` and `search(SearchRequest)`. Portable filters reach it through `SearchRequest` and `delete()`; the store's own `withFilters()` and `deleteByModel()` take key/value arrays instead.

## Document schema

A filter may name

- `sourceType` and `sourceName`, compared with the columns `source_type` and `source_name`,
- `model`, the store column, which the store declares as a filterable string in every schema,
- the metadata keys that the `DocumentSchema` passed to the constructor declares `filterable()`.

Any other key throws a `DocumentSchemaException` (a subclass of neuron-ai's `VectorStoreException`), also through `withFilters()` and `deleteByModel()`, whose arrays are validated like `Filter::eq()` conditions; a non-scalar value there throws a `VectorStoreException`. Pass the same schema at every construction of the store, because it is not stored in the database.

```php
use Dmstr\NeuronPgvectorStore\PgVectorStore;
use NeuronAI\RAG\Schema\DocumentField;
use NeuronAI\RAG\Schema\DocumentSchema;

$store = new PgVectorStore($pdo, schema: DocumentSchema::of(
    DocumentField::string('collection')->filterable(),
    DocumentField::integer('year')->filterable(),
));
```

## What the filters compile to

| Filter | On a metadata key | On `sourceType`, `sourceName`, `model` |
| --- | --- | --- |
| `eq` | `metadata @> '{"key": value}'` (GIN index) | `column = value` |
| `neq` | `NOT metadata @> ...`; the field must be `required()` | `column <> value` |
| `in` | one containment per value, ORed | `column IN (...)` |
| `containsAny` | one containment of `[value]` per value, ORed | not supported |
| `containsAll` | containment of the whole array | not supported |
| `gt`, `gte`, `lt`, `lte` | numeric comparison of `metadata->>'key'`, only where the value is a JSON number | not supported |

`FilterGroup::allOf()` and `anyOf()` (and `Filter::where(...)->where(...)`) nest as AND and OR. Values are bound parameters (`:f0`, `:f1`, ...); metadata keys must be identifiers (`^[A-Za-z_][A-Za-z0-9_]*$`). An operator that is not supported on a column throws a `VectorStoreException`.

```php
use NeuronAI\RAG\VectorStore\Filter\Filter;
use NeuronAI\RAG\VectorStore\Filter\FilterGroup;
use NeuronAI\RAG\VectorStore\SearchRequest;

$nomic = $store->forModel('nomic-embed-text', 768);   // search() needs a scoped instance
$hits = $nomic->search(new SearchRequest($embedding, FilterGroup::allOf(
    Filter::eq('collection', 'manuals'),
    FilterGroup::anyOf(Filter::gte('year', 2024), Filter::eq('sourceType', 'faq')),
)));
```

The filters of a request are ANDed with the scope of `withFilters()` and with the model.

## Raw filters

A raw filter must be tagged with this class and is inlined as it is:

```php
Filter::raw(PgVectorStore::class, "content ILIKE '%warranty%'");
```

It must never carry request input. A raw filter tagged with another store, or with an empty fragment, throws a `VectorStoreException`.

See also: [scoping-and-api.md](scoping-and-api.md) · [keyword-search.md](keyword-search.md) · [schema-and-indexes.md](schema-and-indexes.md)
