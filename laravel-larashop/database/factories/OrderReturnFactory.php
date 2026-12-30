<?php

namespace Database\Factories;

use App\Enums\ReturnReason;
use App\Models\Order;
use App\Models\OrderReturn;
use App\Services\ReturnService;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Pesanan wajib diisi pemanggil. Tanpa barang, satu unit dari barang pertama yang diretur.
 *
 * @extends Factory<OrderReturn>
 */
class OrderReturnFactory extends Factory
{
    public function definition(): array
    {
        return [
            'number' => 'RTR-UJI-'.fake()->unique()->bothify('??????####'),
            'reason' => ReturnReason::Damaged,
            'description' => 'Ada retakan di bagian samping.',
            'photos' => ['returns/uji.jpg'],
            'bank_name' => 'BCA',
            'account_number' => '1234567890',
            'account_name' => 'Pembeli Uji',
            'refund_amount' => fn (array $attributes) => $this->firstUnit($attributes['order_id'])['refund_amount'],
        ];
    }

    public function configure(): static
    {
        return $this->afterCreating(function (OrderReturn $return) {
            $order = Order::with('items')->findOrFail($return->order_id);
            $return->items()->create(['order_item_id' => $order->items->first()->id, 'quantity' => 1, 'refund_amount' => $return->refund_amount]);
        });
    }

    /**
     * @return array{refund_amount:int}
     */
    private function firstUnit(int $orderId): array
    {
        $order = Order::with('items')->findOrFail($orderId);

        return ['refund_amount' => app(ReturnService::class)->refundOptions($order)[$order->items->first()->id][0]];
    }
}
