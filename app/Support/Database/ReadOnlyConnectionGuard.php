<?php

declare(strict_types=1);

namespace App\Support\Database;

use Illuminate\Database\Connection;

/**
 * Eski WordPress veritabanlarina yazilmasini engeller.
 *
 * MySQL tarafinda kullaniciya yalnizca SELECT verilmis olsa bile bu katman
 * ikinci bir bariyer olarak durur ve yanlis yapilandirilmis bir ortamda
 * kaynak veritabanlarinin degistirilmesini imkansiz kilar.
 */
class ReadOnlyConnectionGuard
{
    /**
     * Salt okunur baglantilarda izin verilen ifadeler.
     *
     * @var list<string>
     */
    private const ALLOWED_STATEMENTS = [
        'select',
        'show',
        'describe',
        'desc',
        'explain',
        'set names',
        'set session',
        'set character_set',
        'use ',
    ];

    /**
     * SELECT ile baslasa da diske yazan ifadeler.
     *
     * @var list<string>
     */
    private const DENIED_FRAGMENTS = [
        'into outfile',
        'into dumpfile',
    ];

    public static function protect(Connection $connection): void
    {
        $name = (string) $connection->getName();

        $connection->beforeExecuting(static function (string $query) use ($name): void {
            if (! self::isReadOnlyStatement($query)) {
                throw ReadOnlyConnectionViolation::for($name, $query);
            }
        });
    }

    public static function isReadOnlyStatement(string $query): bool
    {
        $normalized = ltrim($query, " \t\n\r\0\x0B(");
        $normalized = strtolower(preg_replace('/^(\/\*.*?\*\/|--[^\n]*\n)+/s', '', $normalized) ?? '');
        $normalized = ltrim($normalized, " \t\n\r\0\x0B(");

        foreach (self::DENIED_FRAGMENTS as $denied) {
            if (str_contains($normalized, $denied)) {
                return false;
            }
        }

        foreach (self::ALLOWED_STATEMENTS as $allowed) {
            if (str_starts_with($normalized, $allowed)) {
                return true;
            }
        }

        return false;
    }
}
