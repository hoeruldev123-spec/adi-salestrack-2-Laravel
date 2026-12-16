<?php

namespace App\Support;

use App\Exceptions\DataInUseException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Mencegah penghapusan master data yang masih dipakai.
 *
 * Tanpa pengecekan ini, menghapus klien atau principal ikut menghapus
 * opportunity dan transaksinya (foreign key cascade), sedangkan menghapus
 * produk yang dipakai berakhir dengan error server.
 */
class DeletionGuard
{
    /**
     * @param  array<int, array{0: string, 1: string, 2: string}>  $references  [tabel, kolom, nama pemakai]
     */
    public static function ensureUnused(int $id, array $references, string $label): void
    {
        $usedBy = [];

        foreach ($references as [$table, $column, $name]) {
            if (! Schema::hasTable($table) || ! Schema::hasColumn($table, $column)) {
                continue;
            }

            $count = DB::table($table)->where($column, $id)->count();

            if ($count > 0) {
                $usedBy[] = "{$count} {$name}";
            }
        }

        if ($usedBy !== []) {
            throw new DataInUseException(
                "{$label} tidak dapat dihapus karena masih digunakan pada ".implode(', ', $usedBy).'.'
            );
        }
    }
}
