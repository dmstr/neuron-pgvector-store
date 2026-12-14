<?php

// file generated with AI assistance: Claude Code - 2026-12-14 22:35:17 UTC

declare(strict_types=1);

namespace Dmstr\NeuronPgvectorStore\Tests\Unit;

use Dmstr\NeuronPgvectorStore\PgVectorStore;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Database-free checks of the values the store writes into SQL as
 * literals. Validation runs before any statement, so the in-memory SQLite
 * connection is never queried.
 */
final class PgVectorStoreValidationTest extends TestCase
{
    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidModels(): iterable
    {
        yield 'trailing newline' => ["nomic-embed-text\n"];
        yield 'inner newline' => ["nomic\nembed"];
        yield 'quote' => ["x' OR '1'='1"];
    }

    #[DataProvider('invalidModels')]
    public function testInvalidModelIsRejected(string $model): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->store()->forModel($model, 768);
    }

    public function testValidModelIsAccepted(): void
    {
        self::assertSame('library/nomic-embed-text:v1.5', $this->store()->forModel('library/nomic-embed-text:v1.5', 768)->getModel());
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidIndexMethods(): iterable
    {
        yield 'trailing newline' => ["hnsw\n"];
        yield 'upper case' => ['HNSW'];
        yield 'empty' => [''];
    }

    #[DataProvider('invalidIndexMethods')]
    public function testInvalidIndexMethodIsRejected(string $indexMethod): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->store()->setupTable($indexMethod);
    }

    private function store(): PgVectorStore
    {
        return new PgVectorStore(new \PDO('sqlite::memory:'));
    }
}
