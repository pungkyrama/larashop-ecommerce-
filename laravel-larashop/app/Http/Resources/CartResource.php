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
                'id' => $item->id,
                'quantity' => $item->quantity,
                'subtotal' => $item->product->price * $item->quantity,
                'product' => new ProductResource($item->product),
            ]),
            'total_quantity' => $this->items->sum('quantity'),
            'subtotal' => $this->subtotal(),
        ];
    }
}
