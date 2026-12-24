<?php

namespace App\Models;

use App\Support\LogsUserActivity;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'description'])]
class ProductCategory extends Model
{
    use HasFactory, LogsUserActivity;

    protected string $activityModule = 'Kategori Produk';

    public function products(): HasMany
    {
        return $this->hasMany(Product::class, 'category_id');
    }
}
