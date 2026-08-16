<?php

declare(strict_types=1);

namespace App\Support\Admin;

use Closure;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Panel CSV dışa aktarım — ürün export ile aynı stream pattern.
 */
final class CsvExporter
{
    /**
     * @param  list<string>  $headers
     * @param  Closure(callable(array<int, scalar|null>): void): void  $writer  receives a row writer
     */
    public static function download(string $filename, array $headers, Closure $writer): StreamedResponse
    {
        return response()->streamDownload(function () use ($headers, $writer): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $headers);

            $writeRow = static function (array $row) use ($out): void {
                fputcsv($out, $row);
            };

            $writer($writeRow);

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
