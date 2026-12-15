<!-- file generated with AI assistance: Claude Code - 2026-12-14 22:36:16 UTC -->

# Doctrine DBAL type

[Documentation index](README.md) · [Package README](../README.md)

With `doctrine/dbal` installed (suggested, not required), `Dmstr\NeuronPgvectorStore\Doctrine\VectorType` maps the column `vector` onto a Doctrine entity, for example to expose the documents read-only or to manage the schema with Doctrine migrations. Register it as the type `vector`:

```php
use Doctrine\DBAL\Types\Type;
use Dmstr\NeuronPgvectorStore\Doctrine\VectorType;

Type::addType(VectorType::VECTOR, VectorType::class);
```

Map the store's dimensionless column without `length` (`#[ORM\Column(type: VectorType::VECTOR)]`); a fixed-dimension `vector(N)` column is declared with `length: N`. The PHP value is a float array, the database value the pgvector literal `[0.1,0.2,...]`; `null` reads as an empty array. The type supports PostgreSQL only and throws a `RuntimeException` when a column declaration is generated for another platform.

## The ORM schema tool

DBAL's PostgreSQL schema manager does not read the dimension of a `vector(N)` column, so the database side always shows plain `vector`. More importantly, the ORM schema tool does not leave a mapped store table alone, even with `schema_filter`: the generated schema then contains the table without the per-model and full-text indexes. Remove the store table from the generated schema, for example in a `postGenerateSchema` listener, and keep the database side out of the diff with `schema_filter`. Create the indexes in hand-written migrations as described in [schema-and-indexes.md](schema-and-indexes.md#managing-the-schema-in-migrations).

To build neuron-ai documents from rows read through Doctrine or plain SQL, use `PgVectorStore::hydrate($row)` ([scoping-and-api.md](scoping-and-api.md#reading-the-table-outside-the-store)).

See also: [schema-and-indexes.md](schema-and-indexes.md) · [scoping-and-api.md](scoping-and-api.md)
