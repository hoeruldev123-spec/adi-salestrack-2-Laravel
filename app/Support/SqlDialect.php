<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Ekspresi SQL yang berbeda antar database. Aplikasi berjalan di MySQL,
 * sedangkan pengujian otomatis memakai SQLite in-memory, jadi fungsi
 * khusus MySQL seperti DATE_FORMAT() harus dibuat portabel.
 */
class SqlDialect
{
    /**
     * Ekspresi "YYYY-MM" untuk kolom tanggal.
     */
    public static function yearMonth(string $column, ?string $connection = null): string
    {
        return match (DB::connection($connection)->getDriverName()) {
            'sqlite' => "strftime('%Y-%m', {$column})",
            'pgsql' => "to_char({$column}, 'YYYY-MM')",
            default => "DATE_FORMAT({$column}, '%Y-%m')",
        };
    }
}
