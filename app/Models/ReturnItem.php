<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Attributes\Fillable;

#[Fillable([
    'return_id',
    'product_id',
    'quantity',
    'kondisi_barang'
])]
class ReturnItem extends Model
{
    public function returnPenjualan(): BelongsTo
    {
        return $this->belongsTo(ReturnPenjualan::class, 'return_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
