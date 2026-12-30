<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['order_id', 'product_id', 'variant_id', 'product_name', 'sku', 'variant_options', 'price', 'weight', 'quantity', 'subtotal'])]
class OrderItem extends Model
{
    protected function casts(): array
    {
        return ['variant_options' => 'array', 'price' => 'integer', 'weight' => 'integer', 'quantity' => 'integer', 'subtotal' => 'integer'];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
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
     * Dari salinan saat checkout, jadi tidak ikut berubah ketika varian diedit atau dihapus.
     */
    protected function variantLabel(): Attribute
    {
        return Attribute::get(fn () => ProductVariant::labelOf($this->variant_options));
    }

    protected function thumbnailUrl(): Attribute
    {
        return Attribute::get(fn () => $this->variant?->image?->url ?? $this->product?->thumbnail_url);
    }
}
