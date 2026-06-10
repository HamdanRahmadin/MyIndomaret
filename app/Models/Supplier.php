<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Attributes\Fillable;

#[Fillable(['name', 'kontak_person', 'telepon', 'alamat'])]
class Supplier extends Model
{
    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }
}
