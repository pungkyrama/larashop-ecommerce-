<?php

namespace Database\Seeders;

use App\Enums\OrderStatus;
use App\Models\Courier;
use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class OrderSeeder extends Seeder
{
    /**
     * Urutan perjalanan status pesanan normal.
     */
    private const FLOW = [
        OrderStatus::Pending,
        OrderStatus::Paid,
        OrderStatus::Processing,
        OrderStatus::Shipped,
        OrderStatus::Completed,
    ];

    public function run(): void
    {
        $customers = User::whereRelation('role', 'slug', Role::CUSTOMER)->with('addresses')->get();
        $admin = User::whereRelation('role', 'slug', Role::ADMIN)->first();
        $products = Product::all();
        $couriers = Courier::all();

        $statusPool = ['completed', 'completed', 'completed', 'shipped', 'processing', 'paid', 'pending', 'cancelled'];

        foreach (range(1, 40) as $i) {
            $customer = $customers->random();
            $address = $customer->addresses->first();
            $courier = $couriers->random();
            $status = OrderStatus::from($statusPool[array_rand($statusPool)]);
            $createdAt = now()->subDays(rand(0, 13))->subHours(rand(0, 12));

            $lines = $products->random(rand(1, 3))->map(function (Product $product) {
                $qty = rand(1, 3);

                return [
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'price' => $product->price,
                    'quantity' => $qty,
                    'subtotal' => $product->price * $qty,
                ];
            });

            $subtotal = $lines->sum('subtotal');

            $order = new Order([
                'invoice_number' => Order::generateInvoiceNumber(),
                'user_id' => $customer->id,
                'courier_id' => $courier->id,
                'recipient_name' => $address->recipient_name,
                'phone' => $address->phone,
                'shipping_address' => $address->full_text,
                'subtotal' => $subtotal,
                'shipping_cost' => $courier->cost,
                'total' => $subtotal + $courier->cost,
                'status' => $status,
                'paid_at' => in_array($status, [OrderStatus::Pending, OrderStatus::Cancelled]) ? null : $createdAt->copy()->addHours(2),
            ]);
            $order->created_at = $createdAt;
            $order->save();

            $order->items()->createMany($lines->all());

            $isPaid = $order->paid_at !== null;
            $order->payment()->create([
                'amount' => $order->total,
                'bank_name' => $isPaid ? 'BCA' : null,
                'account_name' => $isPaid ? $customer->name : null,
                'status' => $isPaid ? 'verified' : 'pending',
                'verified_by' => $isPaid ? $admin->id : null,
                'verified_at' => $order->paid_at,
            ]);

            $isShipped = in_array($status, [OrderStatus::Shipped, OrderStatus::Completed]);
            $order->shipment()->create([
                'tracking_number' => $isShipped ? 'RESI'.rand(100000000, 999999999) : null,
                'shipped_at' => $isShipped ? $createdAt->copy()->addDay() : null,
                'delivered_at' => $status === OrderStatus::Completed ? $createdAt->copy()->addDays(3) : null,
            ]);

            $path = $status === OrderStatus::Cancelled
                ? [OrderStatus::Pending, OrderStatus::Cancelled]
                : array_slice(self::FLOW, 0, array_search($status, self::FLOW, true) + 1);

            foreach ($path as $step => $historyStatus) {
                $order->histories()->create([
                    'status' => $historyStatus,
                    'user_id' => $step === 0 ? $customer->id : $admin->id,
                    'note' => $step === 0 ? 'Pesanan dibuat' : 'Status diubah menjadi '.$historyStatus->label(),
                ]);
            }

            if ($status === OrderStatus::Completed) {
                foreach ($lines as $line) {
                    $alreadyReviewed = Review::where('user_id', $customer->id)
                        ->where('product_id', $line['product_id'])
                        ->exists();

                    if (! $alreadyReviewed) {
                        Review::factory()->create([
                            'user_id' => $customer->id,
                            'product_id' => $line['product_id'],
                        ]);
                    }
                }
            }
        }
    }
}
