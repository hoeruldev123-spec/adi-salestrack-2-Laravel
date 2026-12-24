<?php

namespace App\Services\Sales;

use App\Enums\Role;
use App\Enums\TransactionStatus;
use App\Enums\ValidationStatus;
use App\Models\Company;
use App\Models\Product;
use App\Models\SalesImport;
use App\Models\SalesTransaction;
use App\Models\User;
use App\Services\ActivityLogService;
use App\Services\SystemSettingService;
use DateTimeImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Impor transaksi historis dari CSV. Satu baris adalah satu item; baris dengan
 * nomor referensi yang sama digabung menjadi satu transaksi. Hasil impor
 * berstatus Menunggu Validasi sampai disetujui Manager Sales.
 */
class SalesImportService
{
    public const COLUMNS = [
        'nomor_referensi', 'tanggal', 'pelanggan', 'email_sales',
        'sku_produk', 'jumlah', 'harga_satuan', 'status',
    ];

    private const STATUSES = [
        'PAID' => TransactionStatus::PAID,
        'LUNAS' => TransactionStatus::PAID,
        'UNPAID' => TransactionStatus::UNPAID,
        'BELUM LUNAS' => TransactionStatus::UNPAID,
    ];

    /** Kolom yang harus sama pada semua baris dengan nomor referensi yang sama. */
    private const HEADER_FIELDS = ['date', 'company_id', 'user_id', 'status'];

    public function __construct(
        private readonly SystemSettingService $settings,
        private readonly ActivityLogService $activityLog,
    ) {}

    public function preview(UploadedFile $file): array
    {
        [$valid, $invalid] = $this->check($this->read($file));

        return [
            'file_name' => $file->getClientOriginalName(),
            'total_rows' => $valid->count() + $invalid->count(),
            'valid_rows' => $valid->count(),
            'invalid_rows' => $invalid->count(),
            'transaction_count' => $valid->groupBy('reference')->count(),
            'total_amount' => (float) $valid->sum('subtotal'),
            'rows' => $valid->take(100)->map(fn (array $row) => [
                'line' => $row['line'],
                'nomor_referensi' => $row['reference'],
                'tanggal' => $row['date'],
                'pelanggan' => $row['company_name'],
                'sales' => $row['user_name'],
                'produk' => $row['product_name'],
                'jumlah' => $row['quantity'],
                'harga_satuan' => $row['unit_price'],
                'subtotal' => $row['subtotal'],
                'status' => $row['status'],
            ])->values(),
            'errors' => $invalid->take(200)->values(),
        ];
    }

    public function import(UploadedFile $file, User $user): SalesImport
    {
        [$valid, $invalid] = $this->check($this->read($file));

        if ($valid->isEmpty()) {
            throw ValidationException::withMessages(['file' => 'Tidak ada baris valid yang dapat diimpor.']);
        }

        return DB::transaction(function () use ($file, $user, $valid, $invalid) {
            $import = SalesImport::create([
                'user_id' => $user->id,
                'file_name' => mb_strimwidth($file->getClientOriginalName(), 0, 250),
                'total_rows' => $valid->count() + $invalid->count(),
                'success_rows' => $valid->count(),
                'failed_rows' => $invalid->count(),
                'status' => $invalid->isEmpty() ? 'COMPLETED' : 'PARTIAL',
            ]);

            foreach ($valid->groupBy('reference') as $reference => $rows) {
                $first = $rows->first();
                $transaction = SalesTransaction::create([
                    'transaction_number' => (string) $reference,
                    'company_id' => $first['company_id'],
                    'user_id' => $first['user_id'],
                    'transaction_date' => $first['date'],
                    'total_amount' => $rows->sum('subtotal'),
                    'status' => $first['status'],
                    'validation_status' => ValidationStatus::PENDING->value,
                    'import_id' => $import->id,
                ]);

                $transaction->items()->createMany($rows->map(fn (array $row) => [
                    'product_id' => $row['product_id'],
                    'quantity' => $row['quantity'],
                    'unit_price' => $row['unit_price'],
                    'subtotal' => $row['subtotal'],
                ])->all());
            }

            $this->activityLog->record(
                'IMPORT',
                'Impor Data Historis',
                "Mengimpor {$import->file_name}: {$import->success_rows} baris berhasil, {$import->failed_rows} gagal",
                $import,
                $user,
            );

            return $import;
        });
    }

    /**
     * @return array<int, array<string, string>> dikunci nomor baris pada file
     */
    private function read(UploadedFile $file): array
    {
        $content = (string) file_get_contents($file->getRealPath());
        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content);

        if (! mb_check_encoding($content, 'UTF-8')) {
            $content = mb_convert_encoding($content, 'UTF-8', 'Windows-1252');
        }

        // Excel berbahasa Indonesia menyimpan CSV dengan pemisah titik koma.
        $headerLine = strtok($content, "\r\n") ?: '';
        $delimiter = substr_count($headerLine, ';') > substr_count($headerLine, ',') ? ';' : ',';

        $stream = fopen('php://temp', 'r+');
        fwrite($stream, str_replace(["\r\n", "\r"], "\n", $content));
        rewind($stream);

        $header = array_map(
            fn ($column) => mb_strtolower(trim((string) $column)),
            fgetcsv($stream, null, $delimiter, '"', '') ?: []
        );
        $missing = array_diff(self::COLUMNS, $header);

        if ($missing !== []) {
            throw ValidationException::withMessages([
                'file' => 'Format file tidak sesuai. Kolom yang belum ada: '.implode(', ', $missing).'.',
            ]);
        }

        $rows = [];
        $line = 1;
        while (($cells = fgetcsv($stream, null, $delimiter, '"', '')) !== false) {
            $line++;

            if (trim(implode('', $cells)) === '') {
                continue;
            }

            $cells = array_slice(array_pad($cells, count($header), ''), 0, count($header));
            $rows[$line] = array_map(fn ($cell) => trim((string) $cell), array_combine($header, $cells));
        }
        fclose($stream);

        if ($rows === []) {
            throw ValidationException::withMessages(['file' => 'File tidak berisi data.']);
        }

        $max = (int) $this->settings->get('import_max_rows');
        if (count($rows) > $max) {
            throw ValidationException::withMessages(['file' => "File berisi lebih dari {$max} baris. Bagi menjadi beberapa file."]);
        }

        return $rows;
    }

    /**
     * Memeriksa tiap baris terhadap data master. Bila satu baris bermasalah,
     * seluruh baris dengan nomor referensi yang sama ikut ditolak, supaya
     * tidak ada transaksi yang tersimpan sebagian.
     *
     * @return array{0: Collection, 1: Collection}
     */
    private function check(array $rows): array
    {
        $companies = Company::query()->get(['id', 'name', 'normalized_name'])->keyBy('normalized_name');
        $sales = User::query()
            ->whereHas('role', fn ($query) => $query->where('name', Role::SALES->value))
            ->get(['id', 'name', 'email'])
            ->keyBy(fn (User $user) => mb_strtolower($user->email));
        $products = Product::query()->whereNotNull('sku')->get(['id', 'name', 'sku'])
            ->groupBy(fn (Product $product) => mb_strtolower($product->sku));
        $existing = SalesTransaction::query()
            ->whereIn('transaction_number', array_unique(array_column($rows, 'nomor_referensi')))
            ->pluck('transaction_number')
            ->map(fn ($number) => mb_strtolower($number))
            ->flip();

        $parsed = collect();
        $errors = collect();

        foreach ($rows as $line => $row) {
            [$data, $messages] = $this->parseRow($row, $companies, $sales, $products, $existing);
            $parsed->put($line, $data + ['line' => $line]);
            $errors->put($line, $messages);
        }

        foreach ($parsed->filter(fn ($row) => $row['reference'] !== '')->groupBy('reference') as $group) {
            $lines = $group->pluck('line');
            $consistent = $group->unique(
                fn ($row) => implode('|', array_map(fn ($field) => (string) $row[$field], self::HEADER_FIELDS))
            )->count() === 1;
            $failed = $lines->filter(fn ($line) => $errors[$line] !== []);

            foreach ($lines as $line) {
                if ($failed->isNotEmpty() && $errors[$line] === []) {
                    $errors[$line] = ['Baris lain dengan nomor referensi yang sama bermasalah (baris '.$failed->implode(', ').')'];
                } elseif ($failed->isEmpty() && ! $consistent) {
                    $errors[$line] = ['Tanggal, pelanggan, sales, atau status berbeda dengan baris lain bernomor referensi sama'];
                }
            }
        }

        return [
            $parsed->filter(fn ($row) => $errors[$row['line']] === [])->values(),
            $parsed->filter(fn ($row) => $errors[$row['line']] !== [])->map(fn ($row) => [
                'line' => $row['line'],
                'nomor_referensi' => $row['reference'],
                'messages' => $errors[$row['line']],
            ])->values(),
        ];
    }

    /** @return array{0: array<string, mixed>, 1: array<int, string>} */
    private function parseRow(array $row, Collection $companies, Collection $sales, Collection $products, Collection $existing): array
    {
        $errors = [];

        $reference = $row['nomor_referensi'];
        if ($reference === '') {
            $errors[] = 'Nomor referensi kosong';
        } elseif (mb_strlen($reference) > 100) {
            $errors[] = 'Nomor referensi terlalu panjang';
        } elseif ($existing->has(mb_strtolower($reference))) {
            $errors[] = 'Nomor referensi sudah terdaftar';
        }

        $date = $this->parseDate($row['tanggal']);
        if ($date === null) {
            $errors[] = 'Tanggal tidak valid (gunakan YYYY-MM-DD atau DD/MM/YYYY)';
        } elseif ($date > now()->toDateString()) {
            $errors[] = 'Tanggal melewati hari ini';
        }

        $company = $row['pelanggan'] !== '' ? $companies->get(Company::normalizeName($row['pelanggan'])) : null;
        if (! $company) {
            $errors[] = "Pelanggan \"{$row['pelanggan']}\" belum terdaftar";
        }

        $user = $sales->get(mb_strtolower($row['email_sales']));
        if (! $user) {
            $errors[] = "Sales dengan email \"{$row['email_sales']}\" tidak ditemukan";
        }

        $matches = $products->get(mb_strtolower($row['sku_produk']), collect());
        if ($matches->count() !== 1) {
            $errors[] = $matches->isEmpty()
                ? "Produk dengan SKU \"{$row['sku_produk']}\" tidak ditemukan"
                : "SKU \"{$row['sku_produk']}\" dipakai lebih dari satu produk";
        }
        $product = $matches->first();

        $quantity = ctype_digit($row['jumlah']) ? (int) $row['jumlah'] : 0;
        if ($quantity < 1 || $quantity > 1_000_000) {
            $errors[] = 'Jumlah harus bilangan bulat minimal 1';
        }

        $price = $this->parsePrice($row['harga_satuan']);
        if ($price === null || $price <= 0) {
            $errors[] = 'Harga satuan harus berupa angka lebih dari 0';
        }

        $status = self::STATUSES[mb_strtoupper($row['status'])] ?? null;
        if ($status === null) {
            $errors[] = 'Status harus PAID atau UNPAID';
        }

        return [[
            'reference' => $reference,
            'date' => $date,
            'company_id' => $company?->id,
            'company_name' => $company?->name,
            'user_id' => $user?->id,
            'user_name' => $user?->name,
            'product_id' => $product?->id,
            'product_name' => $product?->name,
            'quantity' => $quantity,
            'unit_price' => $price,
            'subtotal' => $quantity * (float) $price,
            'status' => $status?->value,
        ], $errors];
    }

    private function parseDate(string $value): ?string
    {
        foreach (['Y-m-d', 'd/m/Y', 'd-m-Y'] as $format) {
            $date = DateTimeImmutable::createFromFormat('!'.$format, $value);
            $problems = DateTimeImmutable::getLastErrors();

            if ($date && (! $problems || $problems['warning_count'] + $problems['error_count'] === 0)) {
                return $date->format('Y-m-d');
            }
        }

        return null;
    }

    /** Menerima 15000000, 15000000.50, dan format Indonesia 15.000.000,50. */
    private function parsePrice(string $value): ?float
    {
        $value = trim((string) preg_replace('/^Rp\.?\s*/i', '', $value));

        if (preg_match('/^\d{1,3}(\.\d{3})+(,\d{1,2})?$/', $value) || preg_match('/^\d+,\d{1,2}$/', $value)) {
            $value = str_replace(['.', ','], ['', '.'], $value);
        }

        return preg_match('/^\d{1,15}(\.\d{1,2})?$/', $value) ? (float) $value : null;
    }
}
