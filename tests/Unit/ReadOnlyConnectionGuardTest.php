<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Support\Database\ReadOnlyConnectionGuard;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ReadOnlyConnectionGuardTest extends TestCase
{
    #[DataProvider('readStatements')]
    public function test_it_allows_read_statements(string $query): void
    {
        $this->assertTrue(ReadOnlyConnectionGuard::isReadOnlyStatement($query));
    }

    #[DataProvider('writeStatements')]
    public function test_it_blocks_write_statements(string $query): void
    {
        $this->assertFalse(ReadOnlyConnectionGuard::isReadOnlyStatement($query));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function readStatements(): iterable
    {
        yield 'select' => ['select * from wp_posts'];
        yield 'uppercase select' => ['SELECT ID FROM wp_posts'];
        yield 'leading whitespace' => ["\n  select 1"];
        yield 'wrapped in parentheses' => ['(select 1) union (select 2)'];
        yield 'show tables' => ['SHOW TABLES'];
        yield 'describe' => ['DESCRIBE wp_options'];
        yield 'explain' => ['EXPLAIN select * from wp_posts'];
        yield 'set names' => ["set names 'utf8mb4'"];
        yield 'line comment prefix' => ["-- import probe\nselect 1"];
        yield 'block comment prefix' => ['/* probe */ select 1'];
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function writeStatements(): iterable
    {
        yield 'insert' => ['insert into wp_posts (ID) values (1)'];
        yield 'update' => ['UPDATE wp_options SET option_value = "x"'];
        yield 'delete' => ['delete from wp_posts'];
        yield 'truncate' => ['TRUNCATE TABLE wp_posts'];
        yield 'drop' => ['DROP TABLE wp_posts'];
        yield 'create' => ['CREATE TABLE probe (id int)'];
        yield 'alter' => ['ALTER TABLE wp_posts ADD COLUMN x int'];
        yield 'replace' => ['REPLACE INTO wp_options VALUES (1)'];
        yield 'grant' => ['GRANT ALL ON *.* TO x'];
        yield 'comment hiding a write' => ['/* probe */ delete from wp_posts'];
        yield 'select into outfile is still a write' => ["select * into outfile '/tmp/x' from wp_posts"];
    }
}
