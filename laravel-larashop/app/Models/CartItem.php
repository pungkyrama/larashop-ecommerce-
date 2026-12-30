<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['cart_id', 'product_id', 'quantity'])]
class CartItem extends Model
{
    protected function casts(): array
    {
        return ['quantity' => 'integer'];
    }

    public function cart(): BelongsTo
    {
        return $this->belongsTo(Cart::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Masalah yang harus diselesaikan pembeli sebelum checkout, atau null jika barang siap dipesan.
     *
     * @return array{code:string, message:string}|null
     */
    public function issue(): ?array
    {
        return match (true) {
            ! $this->product => ['code' => 'missing', 'message' => 'Barang ini sudah tidak ada di toko.'],
            ! $this->product->is_active => ['code' => 'inactive', 'message' => 'Barang ini sedang tidak dijual.'],
            $this->product->stock === 0 => ['code' => 'stock', 'message' => 'Stok barang ini habis.'],
            $this->quantity > $this->product->stock => ['code' => 'stock', 'message' => "Stok hanya tersisa {$this->product->stock}."],
            default => null,
        };
    }
}
