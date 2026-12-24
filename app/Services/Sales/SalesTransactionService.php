<?php

namespace App\Services\Sales;

use App\Enums\TransactionStatus;
use App\Enums\ValidationStatus;
use App\Models\Opportunity;
use App\Models\OpportunityLog;
use App\Models\Product;
use App\Models\SalesTransaction;
use App\Models\SalesTransactionItem;
use App\Models\User;
use App\Services\ActivityLogService;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class SalesTransactionService
{
    private const MODULE = 'Transaksi Penjualan';

    public function __construct(private readonly ActivityLogService $activityLog) {}

    public function paginate(array $filters, ?User $authUser = null): LengthAwarePaginator
    {
        $userId = $filters['user_id'] ?? $filters['sales_id'] ?? null;
        $year = $filters['year'] ?? null;
        $principalId = $filters['principal_id'] ?? null;
        $search = $filters['search'] ?? null;

        return SalesTransaction::query()
            ->with(['opportunity.principal', 'company', 'user', 'validator', 'items.product'])
            ->withCount('items')
            ->when($authUser && ! $this->canViewAll($authUser), fn ($query) => $query->where('user_id', $authUser->id))
            ->when($filters['company_id'] ?? null, fn ($query, $id) => $query->where('company_id', $id))
            ->when($userId, fn ($query) => $query->where('user_id', $userId))
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filters['validation_status'] ?? null, fn ($query, $status) => $query->where('validation_status', $status))
            ->when($year && $year !== 'ALL', fn ($query) => $query->whereYear('transaction_date', $year))
            ->when($filters['from'] ?? null, fn ($query, $date) => $query->whereDate('transaction_date', '>=', $date))
            ->when($filters['to'] ?? null, fn ($query, $date) => $query->whereDate('transaction_date', '<=', $date))
            ->when($principalId, function ($query) use ($principalId) {
                $query->where(function ($q) use ($principalId) {
                    $q->whereHas('opportunity', fn ($sub) => $sub->where('principal_id', $principalId))
                        ->orWhereHas('items.product', fn ($sub) => $sub->where('principal_id', $principalId));
                });
            })
            ->when($search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('transaction_number', 'like', "%{$search}%")
                        ->orWhereHas('company', fn ($sub) => $sub->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('opportunity', fn ($sub) => $sub->where('title', 'like', "%{$search}%")->orWhere('project_name', 'like', "%{$search}%"));
                });
            })
            ->orderByDesc('transaction_date')
            ->paginate($filters['per_page'] ?? 15);
    }

    public function create(array $data, User $user): SalesTransaction
    {
        $items = $data['items'] ?? [];
        unset($data['items']);

        $data['user_id'] = $user->id;
        $data['transaction_number'] = $this->generateTransactionNumber();
        $data['total_amount'] = $this->calculateTotal($items);
        $data['status'] = $data['status'] ?? TransactionStatus::PAID->value;
        $data['validation_status'] = ValidationStatus::PENDING->value;

        return DB::transaction(function () use ($data, $items, $user) {
            $transaction = SalesTransaction::create($data);
            $this->syncItems($transaction, $items);
            $this->activityLog->record('CREATE', self::MODULE, "Menambah transaksi {$transaction->transaction_number}", $transaction, $user);

            return $this->fresh($transaction);
        });
    }

    /**
     * Mengubah transaksi yang belum divalidasi. Transaksi yang pernah ditolak
     * kembali masuk antrean validasi.
     */
    public function update(SalesTransaction $transaction, array $data, User $user): SalesTransaction
    {
        $items = $data['items'] ?? null;
        unset($data['items']);

        if ($items !== null) {
            $data['total_amount'] = $this->calculateTotal($items);
        }

        $data += [
            'validation_status' => ValidationStatus::PENDING->value,
            'validation_note' => null,
            'validated_by' => null,
            'validated_at' => null,
        ];

        return DB::transaction(function () use ($transaction, $data, $items, $user) {
            $transaction->update($data);

            if ($items !== null) {
                $this->syncItems($transaction, $items);
            }

            $this->activityLog->record('UPDATE', self::MODULE, "Mengubah transaksi {$transaction->transaction_number}", $transaction, $user);

            return $this->fresh($transaction);
        });
    }

    public function destroy(SalesTransaction $transaction, User $user): void
    {
        $transaction->delete();
        $this->activityLog->record('DELETE', self::MODULE, "Menghapus transaksi {$transaction->transaction_number}", $transaction, $user);
    }

    /**
     * Menyetujui atau menolak beberapa transaksi sekaligus.
     *
     * Hanya transaksi yang menunggu validasi yang diproses. Pengecualian:
     * transaksi tervalidasi yang belum dibayar boleh dikembalikan (ditolak),
     * supaya Sales dapat memperbarui status pembayarannya.
     *
     * @param  array<int, int>  $ids
     * @return array{processed: int, skipped: int}
     */
    public function validateMany(array $ids, ValidationStatus $decision, ?string $reason, User $user): array
    {
        return DB::transaction(function () use ($ids, $decision, $reason, $user) {
            $transactions = SalesTransaction::query()
                ->whereIn('id', $ids)
                ->where(function ($query) use ($decision) {
                    $query->where('validation_status', ValidationStatus::PENDING->value);

                    if ($decision === ValidationStatus::REJECTED) {
                        $query->orWhere(fn ($sub) => $sub
                            ->where('validation_status', ValidationStatus::VALIDATED->value)
                            ->where('status', TransactionStatus::UNPAID->value));
                    }
                })
                ->lockForUpdate()
                ->get();

            foreach ($transactions as $transaction) {
                $transaction->update([
                    'validation_status' => $decision->value,
                    'validation_note' => $decision === ValidationStatus::REJECTED ? $reason : null,
                    'validated_by' => $user->id,
                    'validated_at' => now(),
                ]);

                if ($decision === ValidationStatus::VALIDATED
                    && $transaction->status === TransactionStatus::PAID->value
                    && $transaction->opportunity_id) {
                    $this->markOpportunityWon($transaction->opportunity_id, $user);
                }

                $this->activityLog->record(
                    $decision === ValidationStatus::VALIDATED ? 'VALIDATE' : 'REJECT',
                    'Validasi Transaksi',
                    $decision === ValidationStatus::VALIDATED
                        ? "Menyetujui transaksi {$transaction->transaction_number}"
                        : "Menolak transaksi {$transaction->transaction_number}: {$reason}",
                    $transaction,
                    $user,
                );
            }

            return [
                'processed' => $transactions->count(),
                'skipped' => count(array_unique($ids)) - $transactions->count(),
            ];
        });
    }

    private function fresh(SalesTransaction $transaction): SalesTransaction
    {
        return $transaction->fresh(['opportunity', 'company', 'user', 'validator', 'items.product']);
    }

    private function syncItems(SalesTransaction $transaction, array $items): void
    {
        $transaction->items()->delete();

        foreach ($items as $item) {
            $product = Product::findOrFail($item['product_id']);
            $quantity = $item['quantity'] ?? 1;
            $unitPrice = $item['unit_price'] ?? $product->price;

            SalesTransactionItem::create([
                'sales_transaction_id' => $transaction->id,
                'product_id' => $product->id,
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'subtotal' => $unitPrice * $quantity,
            ]);
        }
    }

    private function calculateTotal(array $items): float
    {
        $total = 0;

        foreach ($items as $item) {
            $product = Product::findOrFail($item['product_id']);
            $quantity = $item['quantity'] ?? 1;
            $unitPrice = $item['unit_price'] ?? $product->price;
            $total += $unitPrice * $quantity;
        }

        return $total;
    }

    private function markOpportunityWon(int $opportunityId, User $user): void
    {
        $opportunity = Opportunity::find($opportunityId);

        if ($opportunity && $opportunity->status !== 'WON') {
            $previousStatus = $opportunity->status;
            $opportunity->update([
                'status' => 'WON',
                'stage' => 'CLOSING',
                'probability' => 100,
            ]);

            OpportunityLog::create([
                'opportunity_id' => $opportunity->id,
                'user_id' => $user->id,
                'field_name' => 'status',
                'old_value' => $previousStatus,
                'new_value' => 'WON',
                'description' => 'Marked as won via validated sales transaction',
            ]);
        }
    }

    private function generateTransactionNumber(): string
    {
        return 'STX-'.date('Ymd').'-'.strtoupper(uniqid());
    }

    private function canViewAll(User $user): bool
    {
        return in_array($user->role?->name, ['ADMIN', 'SALES_MANAGER'], true);
    }
}
