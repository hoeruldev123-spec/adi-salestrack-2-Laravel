<?php

namespace App\Models;

use App\Support\LogsUserActivity;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'year', 'target_amount', 'created_by'])]
class SalesTarget extends Model
{
    use LogsUserActivity;

    protected string $activityModule = 'Target Penjualan';

    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'target_amount' => 'decimal:2',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function activityLabel(): string
    {
        return "target {$this->user?->name} tahun {$this->year}";
    }
}
