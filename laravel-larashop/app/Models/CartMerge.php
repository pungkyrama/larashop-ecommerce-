<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Catatan penggabungan keranjang tamu. Pengiriman ulang dengan merge_id yang sama tidak digabung dua kali.
 */
#[Fillable(['merge_id', 'conflicts'])]
class CartMerge extends Model
{
    protected function casts(): array
    {
        return ['conflicts' => 'array'];
    }
}
