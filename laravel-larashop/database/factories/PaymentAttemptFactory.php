<?php

namespace Database\Factories;

use App\Enums\PaymentAttemptStatus;
use App\Models\Order;
use App\Models\PaymentAttempt;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Pesanan wajib diisi pemanggil, misalnya lewat placeOrder() di tes. Jumlahnya mengikuti total pesanan.
 *
 * @extends Factory<PaymentAttempt>
 */
class PaymentAttemptFactory extends Factory
{
    public function definition(): array
    {
        $reference = 'INV-UJI-'.fake()->unique()->bothify('??????####');

        return [
            'reference' => $reference,
            'amount' => fn (array $attributes) => Order::findOrFail($attributes['order_id'])->total,
            'redirect_url' => "https://app.sandbox.midtrans.com/snap/v4/redirection/{$reference}",
            'expires_at' => now()->addDay(),
        ];
    }

    public function pending(string $method = 'Virtual Account BCA'): static
    {
        return $this->state(['status' => PaymentAttemptStatus::Pending, 'gateway_status' => 'pending', 'method' => $method]);
    }
}
