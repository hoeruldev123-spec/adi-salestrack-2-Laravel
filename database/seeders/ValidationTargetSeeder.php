<?php

namespace Database\Seeders;

use App\Enums\OpportunityStatus;
use App\Enums\Role as RoleEnum;
use App\Enums\TransactionStatus;
use App\Enums\ValidationStatus;
use App\Models\Opportunity;
use App\Models\SalesTarget;
use App\Models\SalesTransaction;
use App\Models\SalesTransactionItem;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Data dummy untuk halaman Target Penjualan dan Validasi Transaksi.
 *
 * Aman dijalankan pada database yang sudah berisi data: tidak menghapus apa pun,
 * dan target atau transaksi yang sudah ada dilewati. Semua transaksi di sini belum
 * dibayar (UNPAID), sehingga total pendapatan, forecast, dan MAPE tidak berubah,
 * termasuk setelah transaksinya disetujui.
 *
 * Jalankan: php artisan db:seed --class=ValidationTargetSeeder
 */
class ValidationTargetSeeder extends Seeder
{
    /** Tahun pada kolom TARGETS, berurutan. */
    private const TARGET_YEARS = [2020, 2021, 2022, 2023, 2024, 2025];

    /** Target tahunan per Sales (juta rupiah), ditetapkan mendekati realisasi tahun tersebut. */
    private const TARGETS = [
        'Ahmad Fauzan' => [700, 1_200, 450, 650, 1_200, 2_500],
        'Lina Marlina' => [1_800, 2_600, 1_200, 5_500, 3_000, 1_500],
        'Siti Rahmawati' => [500, 1_400, 2_900, 1_500, 3_000, 1_000],
        'Nina Oktaviani' => [800, 200, 1_100, 550, 450, 750],
        'Rizky Pratama' => [1_600, 800, 700, 600, 500, 750],
        'Agus Setiawan' => [150, 1_100, 2_500, 950, 1_300, 500],
        'Dewi Lestari' => [100, 300, 250, 300, 350, 350],
        'Fajar Nugroho' => [250, 400, 300, 550, 350, 250],
        'Azelia Nurul Fitria' => [650, 100, 200, 250, 250, 200],
        'Yusuf Hidayat' => [150, 400, 700, 650, 1_700, 150],
    ];

    /** Transaksi dari opportunity yang masih open. Item mengikuti opportunity-nya. */
    private const TRANSACTIONS = [
        ['number' => 'TRX-2025-0139', 'sales' => 'Nina Oktaviani', 'project' => 'Data Integration & ETL Modernization', 'date' => '2025-09-10',
            'rejected' => 'Dokumen PO dari klien belum dilampirkan. Ajukan kembali setelah PO diterima.'],
        ['number' => 'TRX-2025-0140', 'sales' => 'Azelia Nurul Fitria', 'project' => 'Sales Analytics Rollout', 'date' => '2025-09-12', 'service_quantity' => 2,
            'rejected' => 'Jumlah jasa implementasi tidak sesuai penawaran, seharusnya 1 paket.'],
        ['number' => 'TRX-2025-0141', 'sales' => 'Dewi Lestari', 'project' => 'Executive Dashboard Renewal', 'date' => '2025-09-15'],
        ['number' => 'TRX-2025-0142', 'sales' => 'Ahmad Fauzan', 'project' => 'Real-time Event Streaming Platform', 'date' => '2025-09-18'],
        ['number' => 'TRX-2025-0143', 'sales' => 'Ahmad Fauzan', 'project' => 'In-Memory Cache Cluster', 'date' => '2025-09-22'],
        ['number' => 'TRX-2025-0144', 'sales' => 'Siti Rahmawati', 'project' => 'Data Cloud Platform Expansion', 'date' => '2025-09-24'],
        ['number' => 'TRX-2025-0145', 'sales' => 'Fajar Nugroho', 'project' => 'Cloud Server Expansion', 'date' => '2025-09-26'],
    ];

    private const REJECTED_AT = '2025-09-16 10:00:00';

    public function run(): void
    {
        $manager = User::query()
            ->whereHas('role', fn ($query) => $query->where('name', RoleEnum::SALES_MANAGER->value))
            ->orderBy('id')
            ->first();
        $sales = User::query()
            ->whereHas('role', fn ($query) => $query->where('name', RoleEnum::SALES->value))
            ->get()
            ->keyBy('name');

        if (! $manager) {
            $this->command?->warn('Dilewati: belum ada akun Manager Sales.');

            return;
        }

        DB::transaction(function () use ($manager, $sales) {
            $targets = $this->seedTargets($manager, $sales);
            $transactions = $this->seedTransactions($manager, $sales);

            $this->command?->info("Data dummy ditambahkan: {$targets} target penjualan dan {$transactions} transaksi.");
        });
    }

    private function seedTargets(User $manager, $sales): int
    {
        $created = 0;

        foreach (self::TARGETS as $name => $amounts) {
            if (! $user = $sales->get($name)) {
                $this->command?->warn("Target dilewati: Sales {$name} tidak ditemukan.");

                continue;
            }

            foreach (array_combine(self::TARGET_YEARS, $amounts) as $year => $amount) {
                $target = SalesTarget::firstOrCreate(
                    ['user_id' => $user->id, 'year' => $year],
                    ['target_amount' => $amount * 1_000_000, 'created_by' => $manager->id],
                );
                $created += (int) $target->wasRecentlyCreated;
            }
        }

        return $created;
    }

    private function seedTransactions(User $manager, $sales): int
    {
        $created = 0;

        foreach (self::TRANSACTIONS as $data) {
            if (SalesTransaction::where('transaction_number', $data['number'])->exists()) {
                continue;
            }

            $opportunity = Opportunity::query()
                ->with('items.product')
                ->where('user_id', $sales->get($data['sales'])?->id)
                ->where('project_name', $data['project'])
                ->where('status', OpportunityStatus::OPEN->value)
                ->first();

            if (! $opportunity || $opportunity->items->isEmpty()) {
                $this->command?->warn("Transaksi {$data['number']} dilewati: opportunity \"{$data['project']}\" yang masih open tidak ditemukan.");

                continue;
            }

            $items = $opportunity->items->map(function ($item) use ($data) {
                $isService = $item->product?->product_type === 'SERVICE';
                $quantity = $isService ? ($data['service_quantity'] ?? $item->quantity) : $item->quantity;

                return [
                    'product_id' => $item->product_id,
                    'quantity' => $quantity,
                    'unit_price' => $item->unit_price,
                    'subtotal' => $quantity * $item->unit_price,
                ];
            });

            $rejected = $data['rejected'] ?? null;
            $date = Carbon::parse($data['date'])->setTime(9, 0);

            $transaction = new SalesTransaction([
                'transaction_number' => $data['number'],
                'opportunity_id' => $opportunity->id,
                'company_id' => $opportunity->company_id,
                'user_id' => $opportunity->user_id,
                'transaction_date' => $data['date'],
                'total_amount' => $items->sum('subtotal'),
                'status' => TransactionStatus::UNPAID->value,
                'validation_status' => $rejected ? ValidationStatus::REJECTED->value : ValidationStatus::PENDING->value,
                'validation_note' => $rejected,
                'validated_by' => $rejected ? $manager->id : null,
                'validated_at' => $rejected ? self::REJECTED_AT : null,
            ]);
            $transaction->created_at = $date;
            $transaction->updated_at = $rejected ? Carbon::parse(self::REJECTED_AT) : $date;
            $transaction->save();

            foreach ($items as $item) {
                SalesTransactionItem::create($item + ['sales_transaction_id' => $transaction->id]);
            }

            $created++;
        }

        return $created;
    }
}
