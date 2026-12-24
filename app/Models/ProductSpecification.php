<?php

namespace App\Models;

use App\Support\LogsUserActivity;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['product_id', 'specification_name', 'specification_value', 'unit'])]
class ProductSpecification extends Model
{
    use HasFactory, LogsUserActivity;

    protected string $activityModule = 'Spesifikasi Produk';

    public function activityLabel(): string
    {
        return trim($this->specification_name.' '.$this->product?->name);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
