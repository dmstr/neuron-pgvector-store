<!-- file generated with AI assistance: Claude Code - [2026-11-25 15:33:32 UTC] -->

# dmstr/neuron-pgvector-store

[![Packagist](https://img.shields.io/packagist/v/dmstr/neuron-pgvector-store)](https://packagist.org/packages/dmstr/neuron-pgvector-store) [![Tests](https://github.com/dmstr/neuron-pgvector-store/actions/workflows/tests.yml/badge.svg)](https://github.com/dmstr/neuron-pgvector-store/actions/workflows/tests.yml) [![License](https://img.shields.io/packagist/l/dmstr/neuron-pgvector-store)](LICENSE)

PostgreSQL [pgvector](https://github.com/pgvector/pgvector) vector store for the [Neuron AI](https://github.com/neuron-core/neuron-ai) PHP framework 4.x. It is model-agnostic: one table holds the vectors of several embedding models with different dimensions side by side, and every model gets its own partial vector index. Metadata filters compile to JSONB containment and keyword search is PostgreSQL full-text search on the same table, so a RAG application can switch or compare embedding models without a second store.

## Installation

Requirements: PHP >= 8.5 with `ext-pdo` and the `pdo_pgsql` driver, PostgreSQL >= 13 with the pgvector extension `vector` >= 0.8 (for example the Docker image `pgvector/pgvector:0.8.6-pg16`), `neuron-core/neuron-ai` ^4.1; optional `doctrine/dbal` for the [Doctrine type](docs/doctrine.md).

```bash
composer require dmstr/neuron-pgvector-store
```

The package is a plain library: there is no bundle to register and no service is defined. Construct the store with a `PDO` connection, scope it to the embedding model your agent uses and hand it to neuron-ai wherever a `VectorStoreInterface` is expected, for example to a RAG agent:

```php
use Dmstr\NeuronPgvectorStore\PgVectorStore;

$pdo = new \PDO('pgsql:host=db;dbname=app', 'app', $password);
$store = (new PgVectorStore($pdo, 'neuron_documents'))->forModel('nomic-embed-text', 768);

$agent = SupportAgent::make()->setVectorStore($store);   // SupportAgent extends NeuronAI\RAG\RAG
```

Returning the same expression from the agent's `vectorStore()` method works as well. Create the table once with `setupTable()` and the index of each model with `ensureModelIndex()`, or mirror these statements in your own migrations ([docs/schema-and-indexes.md](docs/schema-and-indexes.md)). `setupTable()` runs `CREATE EXTENSION IF NOT EXISTS vector`, so the database user needs the right to create the extension, or the extension has to exist already.

## Configuration

The store has no configuration file and reads no environment variables; everything is a constructor argument or a method call.

| Argument / call | Default | Purpose |
|---|---|---|
| `PDO $pdo` | required | connection to PostgreSQL with pgvector |
| `string $tableName` | `neuron_documents` | table of all models; written into SQL as it is |
| `int $topK` | `4` | result limit when a request names none; `withTopK()` changes it on a copy |
| `Distance $distance` | `Distance::Cosine` | distance operator and index opclass: `Cosine`, `InnerProduct`, `L1`, `L2` |
| `?DocumentSchema $schema` | `DocumentSchema::default()` | metadata fields filters may name; the store adds `model` |
| `setupTable(string $indexMethod)` | `hnsw` | index access method for later `ensureModelIndex()` calls on the same instance |
| `forModel(string $model, int $dimension)` | unscoped | the model and dimension reads and writes are bound to |

Pass the same table name, distance and schema at every construction. Validation rules and pitfalls: [docs/scoping-and-api.md](docs/scoping-and-api.md).

## Usage

```php
use Dmstr\NeuronPgvectorStore\PgVectorStore;
use NeuronAI\RAG\Schema\DocumentField;
use NeuronAI\RAG\Schema\DocumentSchema;
use NeuronAI\RAG\VectorStore\Filter\Filter;
use NeuronAI\RAG\VectorStore\SearchRequest;

$store = new PgVectorStore($pdo, schema: DocumentSchema::of(
    DocumentField::string('collection')->filterable(),
));
$store->setupTable();
$store->ensureModelIndex('nomic-embed-text', 768);

$nomic = $store->forModel('nomic-embed-text', 768);
$nomic->addDocuments($documents);   // each document has a 768-value embedding

$hits = $nomic->search(new SearchRequest($embedding, Filter::eq('collection', 'manuals'), topK: 5));
$keywordHits = $nomic->withFilters(['collection' => 'manuals'])
    ->keywordSearch('maximum temperature of the XR-200 controller', 'english');

$store->deleteByModel('nomic-embed-text');   // drop a model's rows, e.g. after a reindex
```

| Entry point | Purpose |
|---|---|
| `setupTable()`, `dropTable()` | create or drop the table and its non-vector indexes |
| `ensureModelIndex($model, $dimension)` | create the partial vector index of one model |
| `forModel()`, `withFilters()`, `withTopK()` | scoped copies; the original instance is not changed |
| `addDocument(s)()`, `search()`, `keywordSearch()`, `countBy()` | reads and writes of the scoped model |
| `delete()`, `deleteBy()`, `deleteByModel()` | deletes; across all models on an unscoped instance |
| `PgVectorStore::hydrate($row)` | a neuron-ai `Document` from a table row, for readers outside the store |
| `Doctrine\VectorType` | DBAL type `vector` for entities and migrations |

## Features

- One table for several embedding models, with a partial vector index per model ([docs/schema-and-indexes.md](docs/schema-and-indexes.md))
- Cosine, inner product, L1 and L2 distance with the matching pgvector opclass ([docs/schema-and-indexes.md](docs/schema-and-indexes.md))
- Immutable scoping by model, metadata and result limit, safe for a shared service ([docs/scoping-and-api.md](docs/scoping-and-api.md))
- Upserts by id; deletes by source group, filter or model ([docs/scoping-and-api.md](docs/scoping-and-api.md))
- neuron-ai 4.x portable filters, validated against a `DocumentSchema` and compiled to JSONB containment ([docs/filters.md](docs/filters.md))
- Full-text keyword search with OR semantics and one GIN index per language ([docs/keyword-search.md](docs/keyword-search.md))
- Optional Doctrine DBAL type for mapping the table onto an entity ([docs/doctrine.md](docs/doctrine.md))

## Documentation

Detailed documentation: [docs/README.md](docs/README.md). Changes per release: [CHANGELOG.md](CHANGELOG.md).

## License

MIT, see [LICENSE](LICENSE).
