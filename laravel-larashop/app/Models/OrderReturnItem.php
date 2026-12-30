<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['order_return_id', 'order_item_id', 'quantity', 'refund_amount', 'restocked_quantity'])]
class OrderReturnItem extends Model
{
    protected function casts(): array
    {
        return ['quantity' => 'integer', 'refund_amount' => 'integer', 'restocked_quantity' => 'integer'];
    }

    public function orderReturn(): BelongsTo
    {
        return $this->belongsTo(OrderReturn::class);
    }

    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class);
    }
}
