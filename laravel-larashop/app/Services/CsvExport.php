<?php

namespace App\Services;

use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Berkas CSV untuk Excel berbahasa Indonesia: UTF-8 dengan BOM dan pemisah titik koma. Angka ditulis apa adanya supaya bisa dijumlahkan.
 */
class CsvExport
{
    /**
     * Baris ditulis satu per satu, jadi laporan panjang tidak memenuhi memori.
     *
     * @param  list<string>  $header
     * @param  iterable<list<int|string|null>>  $rows
     */
    public static function download(string $filename, array $header, iterable $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($header, $rows) {
            $output = fopen('php://output', 'w');
            fwrite($output, "\xEF\xBB\xBF");
            self::write($output, $header);

            foreach ($rows as $row) {
                self::write($output, array_map(self::cell(...), $row));
            }

            fclose($output);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'private, no-store']);
    }

    /**
     * @param  resource  $output
     * @param  list<int|string>  $row
     */
    private static function write($output, array $row): void
    {
        fputcsv($output, $row, separator: ';', escape: '', eol: "\r\n");
    }

    /**
     * Teks yang akan dibaca Excel sebagai rumus diberi tanda petik di depan, karena nama dan SKU diketik orang.
     */
    private static function cell(int|string|null $value): int|string
    {
        return is_string($value) && preg_match('/^(\s*[=+\-@＝＋－＠]|[\t\r\n])/u', $value) ? "'{$value}" : ($value ?? '');
    }
}
