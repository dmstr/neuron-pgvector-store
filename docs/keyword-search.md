<!-- file generated with AI assistance: Claude Code - 2026-12-14 22:36:16 UTC -->

# Keyword search

[Documentation index](README.md) · [Package README](../README.md)

`keywordSearch(string $query, string $language)` is PostgreSQL full-text search on `content`, on an instance scoped with `forModel()`. It complements the vector search for terms an embedding model handles poorly, such as product codes and part numbers.

```php
$hits = $nomic->withFilters(['collection' => 'manuals'])
    ->withTopK(20)
    ->keywordSearch('What is the maximum temperature of the XR-200 controller?', 'english');
```

## Matching

The query is parsed with `plainto_tsquery('<language>', :query)`, and its AND operators, as well as the phrase operators PostgreSQL inserts for hyphenated words such as `XR-200`, are replaced by OR. A row matches when it shares at least one lexeme with the query, so a natural-language question finds the rows that contain some of its words; with AND semantics a question almost never matches.

The query text is a bound parameter and is never parsed as `tsquery` syntax, so `&`, `!` or `:*` in user input are plain text. A query without lexemes (empty, or only stop words) returns no rows.

The match uses exactly the expression of the language's GIN index, `to_tsvector('<language>'::regconfig, coalesce(content, ''))`, so the index qualifies ([schema-and-indexes.md](schema-and-indexes.md#full-text-indexes)). `keywordSearchSql($language)` returns the statement, for example for `EXPLAIN`.

## Ranking and scope

Rows are ranked by `ts_rank_cd` descending, ties by `id` ascending. The `score` of a returned document is the `ts_rank_cd` value; it is not comparable with the scores of `search()`. The result is limited to the store's `topK` (set with `withTopK()`), restricted by the scope of `withFilters()` and by the scoped model, and each document carries the model in its metadata like `search()` hits.

## Languages

The language must be in `PgVectorStore::KEYWORD_LANGUAGES` (`german`, `english`); any other value throws an `InvalidArgumentException` (`PgVectorStore::assertValidKeywordLanguage()`). Stemming and stop words follow the PostgreSQL text search configuration of the language: `english` lowercases and stems every word, so `Controllers` matches `controller`, `warehouses` matches `warehouse` and `s181` matches `S181`, and `XR 200` matches `XR-200` because the hyphenated word is indexed as a whole and as its parts. Cross-language matches, a question in one language against text in another, are not handled.

See also: [scoping-and-api.md](scoping-and-api.md) · [filters.md](filters.md) · [schema-and-indexes.md](schema-and-indexes.md)
