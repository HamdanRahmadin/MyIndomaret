<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Attributes\Fillable;

#[Fillable([
    'cashier_session_id',
    'user_id',
    'invoice_number',
    'subtotal',
    'diskon',
    'total_bayar',
    'nominal_bayar',
    'kembalian',
    'metode_pembayaran'
])]
class Transaction extends Model
{
    public function cashierSession(): BelongsTo
    {
        return $this->belongsTo(CashierSession::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(TransactionItem::class);
    }

    public function returns(): HasMany
    {
        return $this->hasMany(ReturnPenjualan::class);
    }
}
