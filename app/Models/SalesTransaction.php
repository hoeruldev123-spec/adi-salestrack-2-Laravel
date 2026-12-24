<?php

namespace App\Models;

use App\Enums\TransactionStatus;
use App\Enums\ValidationStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'opportunity_id', 'company_id', 'user_id', 'transaction_date',
    'transaction_number', 'total_amount', 'status', 'validation_status',
    'validation_note', 'validated_by', 'validated_at', 'import_id',
])]
class SalesTransaction extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'transaction_date' => 'date',
            'total_amount' => 'decimal:2',
            'validated_at' => 'datetime',
        ];
    }

    /**
     * Transaksi yang dihitung sebagai pendapatan (dashboard, target, laporan,
     * forecast, dan MAPE): sudah dibayar dan sudah divalidasi Manager Sales.
     */
    public function scopeCounted(Builder $query): Builder
    {
        return $query
            ->where('sales_transactions.status', TransactionStatus::PAID->value)
            ->where('sales_transactions.validation_status', ValidationStatus::VALIDATED->value);
    }

    public function isValidated(): bool
    {
        return $this->validation_status === ValidationStatus::VALIDATED->value;
    }

    public function validator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'validated_by');
    }

    public function import(): BelongsTo
    {
        return $this->belongsTo(SalesImport::class, 'import_id');
    }

    public function opportunity(): BelongsTo
    {
        return $this->belongsTo(Opportunity::class);
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(SalesTransactionItem::class);
    }
}
