<?php

namespace App\Http\Resources;

use App\Enums\OrderStatus;
use App\Enums\ReturnReason;
use App\Enums\ReturnStatus;
use App\Models\OrderReturn;
use App\Services\ReturnService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $user = $request->user();

        return [
            'id' => $this->id,
            'invoice_number' => $this->invoice_number,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'subtotal' => $this->subtotal,
            'discount' => $this->discount,
            'shipping_cost' => $this->shipping_cost,
            'total' => $this->total,
            'recipient_name' => $this->recipient_name,
            'phone' => $this->phone,
            'shipping_address' => $this->shipping_address,
            'notes' => $this->notes,
            'items_count' => $this->whenCounted('items'),
            'created_at' => $this->created_at,
            'paid_at' => $this->paid_at,
            'payment_deadline' => $this->when(
                $this->status === OrderStatus::Pending,
                fn () => $this->payment?->isWaitingForReview() ? null : $this->paymentDeadline()
            ),
            'bank_accounts' => $this->when($this->status === OrderStatus::Pending, config('shop.bank_accounts')),
            'courier_name' => $this->courier_name,
            'shipping_estimate' => $this->shipping_estimate,
            'coupon_code' => $this->whenLoaded('coupon', fn () => $this->coupon?->code),
            'items' => $this->whenLoaded('items', fn () => $this->items->map(fn ($item) => [
                'id' => $item->id,
                'product_name' => $item->product_name,
                'product_slug' => $item->product?->slug,
                'variant_label' => $item->variant_label,
                'sku' => $item->sku,
                'thumbnail_url' => $item->thumbnail_url,
                'price' => $item->price,
                'quantity' => $item->quantity,
                'subtotal' => $item->subtotal,
            ])),
            'payment' => $this->whenLoaded('payment', fn () => [
                'status' => $this->payment->status,
                'bank_name' => $this->payment->bank_name,
                'account_name' => $this->payment->account_name,
                'has_proof' => filled($this->payment->proof),
                'rejection_reason' => $this->payment->rejection_reason,
            ]),
            'online_payment' => $this->whenLoaded('latestPaymentAttempt', fn () => $this->latestPaymentAttempt ? [
                'status' => $this->latestPaymentAttempt->status->value,
                'method' => $this->latestPaymentAttempt->method,
                'notice' => $this->latestPaymentAttempt->hasOpenIssue() ? $this->latestPaymentAttempt->issue->customerNotice() : null,
            ] : null),
            'shipment' => $this->whenLoaded('shipment', fn () => $this->shipment?->only(['tracking_number', 'shipped_at', 'delivered_at'])),
            'histories' => $this->whenLoaded('histories', fn () => $this->histories->map(fn ($history) => [
                'status' => $history->status->value,
                'status_label' => $history->status->label(),
                'note' => $history->note,
                'created_at' => $history->created_at,
            ])),
            // Isian formulir retur. Tidak dikirim jika batas waktunya lewat atau semua barang sudah diretur.
            'return_form' => $this->when(
                $this->relationLoaded('returns') && $user?->can('requestReturn', $this->resource) && $this->refundOptions() !== [],
                fn () => [
                    'deadline' => $this->returnDeadline(),
                    // Objek, karena Laravel menomori ulang array yang kuncinya angka.
                    'refund_options' => (object) $this->refundOptions(),
                    'shipping_refundable' => ! $this->hasShippingRefund(),
                    'reasons' => array_map(fn (ReturnReason $reason) => [
                        'value' => $reason->value,
                        'label' => $reason->label(),
                        'store_fault' => $reason->isStoreFault(),
                    ], ReturnReason::cases()),
                ]
            ),
            'returns' => $this->whenLoaded('returns', fn () => $this->returns->map(fn (OrderReturn $return) => [
                'id' => $return->id,
                'number' => $return->number,
                'status' => $return->status->value,
                'status_label' => $return->status->label(),
                'status_note' => $return->status->customerNote(),
                'staff_note' => $return->staff_note,
                'reason_label' => $return->reason->label(),
                'send_to' => $return->status === ReturnStatus::Approved ? config('shop.return_address') : null,
                'refund_amount' => $return->isActive() ? $return->refund_amount : null,
                'shipping_refund' => $return->isActive() ? $return->shipping_refund : 0,
                'refund_reference' => $return->refund_reference,
                'created_at' => $return->created_at,
                'items' => $return->items->map(fn ($item) => [
                    'id' => $item->id,
                    'product_name' => $item->orderItem->product_name,
                    'variant_label' => $item->orderItem->variant_label,
                    'quantity' => $item->quantity,
                ]),
                'can_cancel' => $return->status === ReturnStatus::Requested && $user?->id === $this->user_id,
            ])),
            'can' => $this->when($user !== null, fn () => [
                'pay' => $user->can('pay', $this->resource),
                'pay_online' => $user->can('payOnline', $this->resource),
                'cancel' => $user->can('cancel', $this->resource),
                'complete' => $user->can('complete', $this->resource),
            ]),
        ];
    }

    /**
     * @return array<int, list<int>>
     */
    private function refundOptions(): array
    {
        return app(ReturnService::class)->refundOptions($this->resource);
    }
}
