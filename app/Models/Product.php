<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Attributes\Fillable;

#[Fillable([
    'category_id',
    'supplier_id',
    'barcode',
    'sku',
    'name',
    'description',
    'harga_beli',
    'harga_jual',
    'stok',
    'stok_minimum'
])]
class Product extends Model
{
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function stockMutationLogs(): HasMany
    {
        return $this->hasMany(StockMutationLog::class);
    }

    public function isStockLow(): bool
    {
        return $this->stok <= $this->stok_minimum;
    }
}
