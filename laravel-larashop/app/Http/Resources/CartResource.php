<?php

namespace App\Http\Resources;

use App\Models\CartItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CartResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'items' => $this->items->map(fn (CartItem $item) => [
                // Baris keranjang tamu tidak tersimpan, jadi memakai ID produk dan variannya.
                'id' => $item->id ?? ($item->variant_id ? CartItem::lineKey($item->product_id, $item->variant_id) : $item->product_id),
                'product_id' => $item->product_id,
                'variant_id' => $item->variant_id,
                'variant_label' => $item->variant?->label,
                'thumbnail_url' => $item->thumbnailUrl(),
                'price' => $item->unitPrice(),
                'stock' => $item->available(),
                'quantity' => $item->quantity,
                'subtotal' => $item->unitPrice() * $item->quantity,
                'issue' => $item->issue(),
                'product' => $item->product ? new ProductResource($item->product) : null,
            ]),
            'total_quantity' => $this->items->sum('quantity'),
            'subtotal' => $this->subtotal(),
        ];
    }
}
