<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['cart_id', 'product_id', 'variant_id', 'quantity'])]
class CartItem extends Model
{
    protected function casts(): array
    {
        return ['product_id' => 'integer', 'variant_id' => 'integer', 'quantity' => 'integer'];
    }

    public function cart(): BelongsTo
    {
        return $this->belongsTo(Cart::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function variant(): BelongsTo
    {
        return $this->belongsTo(ProductVariant::class);
    }

    /**
     * Pembeda baris. Satu produk boleh ada di dua baris asalkan variannya berbeda.
     */
    public static function lineKey(int $productId, ?int $variantId): string
    {
        return $variantId ? "{$productId}-{$variantId}" : (string) $productId;
    }

    /**
     * Nama untuk pesan dan daftar, misalnya "Kaus Polos (Ukuran M, Warna Putih)".
     */
    public function name(): ?string
    {
        return $this->variant ? "{$this->product?->name} ({$this->variant->label})" : $this->product?->name;
    }

    public function unitPrice(): int
    {
        return $this->variant->price ?? $this->product->price ?? 0;
    }

    /**
     * Berat kirim satu unit dalam gram.
     */
    public function unitWeight(): int
    {
        return $this->variant->weight ?? $this->product->weight ?? 0;
    }

    public function available(): int
    {
        return $this->variant->stock ?? $this->product->stock ?? 0;
    }

    public function thumbnailUrl(): ?string
    {
        return $this->variant?->image?->url ?? $this->product?->thumbnail_url;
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
            // Baris lama bisa belum punya varian, dan varian kiriman browser bisa milik produk lain.
            $this->product->hasVariants() && ! $this->variant_id => ['code' => 'variant', 'message' => 'Pilih varian barang ini dulu.'],
            $this->variant_id && $this->variant?->product_id !== $this->product->id => ['code' => 'variant', 'message' => 'Varian ini sudah tidak ada. Pilih varian lain.'],
            $this->variant?->is_active === false => ['code' => 'variant', 'message' => 'Varian ini sedang tidak dijual. Pilih varian lain.'],
            $this->available() === 0 => ['code' => 'stock', 'message' => 'Stok barang ini habis.'],
            $this->quantity > $this->available() => ['code' => 'stock', 'message' => "Stok hanya tersisa {$this->available()}."],
            default => null,
        };
    }
}
