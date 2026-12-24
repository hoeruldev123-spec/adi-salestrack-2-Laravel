<?php

namespace App\Support;

final class Csv
{
    /**
     * @param  array<int, string>  $header
     * @param  array<int, array<int, mixed>>  $rows
     */
    public static function build(array $header, array $rows): string
    {
        $stream = fopen('php://temp', 'r+');
        fputcsv($stream, $header, ',', '"', '');

        foreach ($rows as $row) {
            fputcsv($stream, array_map(self::safe(...), $row), ',', '"', '');
        }

        rewind($stream);
        $content = (string) stream_get_contents($stream);
        fclose($stream);

        return $content;
    }

    /** Teks yang diawali karakter rumus tidak boleh dijalankan oleh Excel. */
    private static function safe(mixed $value): mixed
    {
        return is_string($value) && preg_match('/^[=+\-@\t\r]/', $value) ? "'".$value : $value;
    }
}
