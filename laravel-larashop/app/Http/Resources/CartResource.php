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
                // Baris keranjang tamu tidak tersimpan, jadi memakai ID produk.
                'id' => $item->id ?? $item->product_id,
                'product_id' => $item->product_id,
                'quantity' => $item->quantity,
                'subtotal' => ($item->product?->price ?? 0) * $item->quantity,
                'issue' => $item->issue(),
                'product' => $item->product ? new ProductResource($item->product) : null,
            ]),
            'total_quantity' => $this->items->sum('quantity'),
            'subtotal' => $this->subtotal(),
        ];
    }
}
