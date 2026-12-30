<?php

namespace Database\Seeders;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Review;
use App\Models\Role;
use App\Models\User;
use App\Services\ShippingService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

/**
 * Penjualan contoh 90 hari terakhir. Sengaja tidak lewat OrderService, karena checkout mengirim email dan menjadwalkan pembatalan.
 */
class OrderSeeder extends Seeder
{
    private const COUNTS = ['completed' => 95, 'cancelled' => 12, 'shipped' => 12, 'processing' => 12, 'paid' => 9, 'pending' => 10];

    private const TEST_COUNTS = ['completed' => 14, 'cancelled' => 2, 'shipped' => 2, 'processing' => 2, 'paid' => 1, 'pending' => 3];

    private const BANKS = ['BCA', 'BNI', 'BRI', 'Mandiri', 'BSI'];

    /**
     * Ulasan contoh per kategori: [rating, komentar].
     */
    private const COMMENTS = [
        'Elektronik' => [[5, 'Berfungsi baik sejak pertama dipakai. Kemasannya aman.'], [5, 'Sesuai keterangan dan mudah dipasang.'], [4, 'Kualitasnya bagus untuk harga segini.'], [4, 'Bagus, hanya buku petunjuknya kurang lengkap.'], [3, 'Fungsinya sesuai, tetapi kotaknya sedikit penyok.']],
        'Fashion Pria' => [[5, 'Ukurannya pas dan jahitannya rapi.'], [5, 'Nyaman dipakai seharian.'], [4, 'Bahannya enak, warnanya sedikit lebih gelap dari foto.'], [4, 'Modelnya bagus, pengiriman cepat.'], [3, 'Cukup bagus, tetapi ukurannya agak kecil.']],
        'Fashion Wanita' => [[5, 'Cantik dan nyaman dipakai.'], [5, 'Bahannya halus, jahitannya rapi.'], [4, 'Sesuai foto. Mungkin beli lagi warna lain.'], [4, 'Bagus, pengemasannya rapi.'], [3, 'Modelnya bagus, tetapi ukurannya sedikit longgar.']],
        'Rumah Tangga' => [[5, 'Sangat membantu di rumah. Kualitasnya bagus.'], [5, 'Kokoh dan mudah dibersihkan.'], [4, 'Sesuai keterangan, ukurannya pas.'], [4, 'Bagus untuk pemakaian harian.'], [3, 'Lumayan, tetapi pengirimannya agak lama.']],
        'Olahraga' => [[5, 'Nyaman dipakai latihan di rumah.'], [5, 'Kuat dan bahannya tidak mudah rusak.'], [4, 'Bagus untuk pemula.'], [4, 'Sesuai harapan, pengiriman cepat.'], [3, 'Cukup baik, ada sedikit bau karet saat baru dibuka.']],
        'Buku' => [[5, 'Bahasanya mudah dipahami.'], [5, 'Isinya bermanfaat dan cetakannya bagus.'], [4, 'Kertasnya bagus, isinya menarik.'], [4, 'Cocok untuk hadiah.'], [3, 'Isinya bagus, tetapi sampulnya sedikit terlipat.']],
        'Spare Part Motor' => [[5, 'Pas di motor saya dan mudah dipasang.'], [5, 'Motor terasa lebih enak setelah diganti.'], [4, 'Kualitasnya bagus, sesuai keterangan.'], [4, 'Pemasangan lancar di bengkel.'], [3, 'Berfungsi baik, tetapi tidak ada panduan pemasangan.']],
        'Spare Part Mobil' => [[5, 'Pas di mobil saya, pemasangan lancar.'], [5, 'Kualitasnya bagus dan kemasannya aman.'], [4, 'Sesuai keterangan. Mekanik juga bilang bagus.'], [4, 'Harga dan kualitasnya seimbang.'], [3, 'Berfungsi baik, tetapi pengirimannya agak lama.']],
    ];

    /** @var list<int> */
    private array $weightedIds = [];

    protected int $number = 0;

    public function run(): void
    {
        $customers = User::whereRelation('role', 'slug', Role::CUSTOMER)->with('addresses')->get();
        $adminId = User::whereRelation('role', 'slug', Role::ADMIN)->value('id');
        $products = $this->loadProducts();

        // Setiap produk muncul minimal sekali di pesanan selesai.
        $uncovered = fake()->shuffleArray($products->keys()->all());

        foreach (app()->runningUnitTests() ? self::TEST_COUNTS : self::COUNTS as $status => $count) {
            foreach (range(1, $count) as $index) {
                $first = $status === 'completed' ? array_pop($uncovered) : null;

                $this->createOrder(OrderStatus::from($status), $index, fake()->randomElement($customers->all()), $products, $first, $adminId);
            }
        }
    }

    /**
     * Semua produk, sekaligus mengisi peluang terjualnya masing-masing.
     */
    protected function loadProducts(): Collection
    {
        $products = Product::with(['category', 'variants'])->get()->keyBy('id');
        $weights = array_column(CatalogSeeder::rows(), 'bobot_jual', 'sku');

        foreach ($products as $product) {
            array_push($this->weightedIds, ...array_fill(0, (int) ($weights[$product->sku] ?? 1), $product->id));
        }

        return $products;
    }

    protected function createOrder(OrderStatus $status, int $index, User $customer, Collection $products, ?int $firstProductId, int $adminId): Order
    {
        $address = $customer->addresses->first();
        $times = $this->timeline($status);
        $lines = $this->lines($products, $firstProductId);
        $grams = array_sum(array_map(fn (array $line) => $line['weight'] * $line['quantity'], $lines));
        $shipping = fake()->randomElement(app(ShippingService::class)->quotes($address, $grams)->all());
        $subtotal = array_sum(array_column($lines, 'subtotal'));
        $isPaid = isset($times['paid']);

        // Dari pesanan yang menunggu: tiga buktinya belum diperiksa, dua ditolak, sisanya belum bayar.
        $proof = $status !== OrderStatus::Pending ? null : match (true) {
            $index <= 3 => 'pending',
            $index <= 5 => 'rejected',
            default => null,
        };
        $uploadedAt = $times['created']->copy()->addHour();
        $rejectedAt = $times['created']->copy()->addHours(2);
        $deadline = ($proof === 'rejected' ? $rejectedAt : $times['created'])->copy()->addMinutes(config('shop.payment_deadline_minutes'));

        $order = $this->saveAt(new Order([
            'invoice_number' => 'INV-'.$times['created']->format('Ymd').'-'.strtoupper(substr(md5('contoh-'.++$this->number), 0, 6)),
            'user_id' => $customer->id,
            'courier_id' => $shipping['courier_id'],
            'courier_name' => $shipping['name'],
            'recipient_name' => $address->recipient_name,
            'phone' => $address->phone,
            'shipping_address' => $address->full_text,
            'subtotal' => $subtotal,
            'shipping_cost' => $shipping['cost'],
            'shipping_estimate' => $shipping['estimate'],
            'total' => $subtotal + $shipping['cost'],
            'status' => $status,
            'paid_at' => $times['paid'] ?? null,
            'payment_due_at' => $deadline,
        ]), $times['created'], end($times));

        OrderItem::insert(array_map(fn (array $line) => [
            ...$line, 'variant_options' => $line['variant_options'] ? json_encode($line['variant_options']) : null,
            'order_id' => $order->id, 'created_at' => $times['created'], 'updated_at' => $times['created'],
        ], $lines));

        $hasBank = $isPaid || $proof;
        $this->saveAt(new Payment([
            'order_id' => $order->id,
            'amount' => $order->total,
            'bank_name' => $hasBank ? fake()->randomElement(self::BANKS) : null,
            'account_name' => $hasBank ? $customer->name : null,
            'proof' => $proof ? $this->sampleProof($index) : null,
            'proof_uploaded_at' => $proof ? $uploadedAt : null,
            'status' => $isPaid ? 'verified' : ($proof ?? 'pending'),
            'rejection_reason' => $proof === 'rejected' ? 'Nominal transfer tidak terbaca' : null,
            'verified_by' => $isPaid || $proof === 'rejected' ? $adminId : null,
            'verified_at' => $times['paid'] ?? ($proof === 'rejected' ? $rejectedAt : null),
        ]), $times['created'], $times['paid'] ?? $times['created']);

        $this->saveAt($order->shipment()->make([
            'tracking_number' => isset($times['shipped']) ? 'CONTOH'.fake()->numerify('#########') : null,
            'shipped_at' => $times['shipped'] ?? null,
            'delivered_at' => $times['completed'] ?? null,
        ]), $times['created'], $times['completed'] ?? $times['shipped'] ?? $times['created']);

        $histories = [[OrderStatus::Pending, $customer->id, 'Pesanan dibuat', $times['created']]];
        if ($proof) {
            $histories[] = [OrderStatus::Pending, $customer->id, 'Bukti pembayaran diunggah, menunggu verifikasi admin', $uploadedAt];
        }
        if ($proof === 'rejected') {
            $histories[] = [OrderStatus::Pending, $adminId, 'Bukti pembayaran ditolak: Nominal transfer tidak terbaca', $rejectedAt];
        }
        foreach (['paid' => 'Pembayaran diverifikasi', 'processing' => null, 'shipped' => null, 'completed' => null] as $step => $note) {
            if (isset($times[$step])) {
                $historyStatus = OrderStatus::from($step);
                $histories[] = [$historyStatus, $step === 'completed' ? $customer->id : $adminId, $note ?? 'Status diubah menjadi '.$historyStatus->label(), $times[$step]];
            }
        }
        if ($status === OrderStatus::Cancelled) {
            $histories[] = [$status, null, 'Dibatalkan otomatis: melewati batas waktu pembayaran', $times['cancelled']];
        }
        OrderStatusHistory::insert(array_map(fn (array $history) => [
            'order_id' => $order->id, 'status' => $history[0]->value, 'user_id' => $history[1], 'note' => $history[2],
            'created_at' => $history[3], 'updated_at' => $history[3],
        ], $histories));

        if ($status === OrderStatus::Completed) {
            $this->reviews($customer, $lines, $products, $times['completed']);
        }

        return $order;
    }

    /**
     * Waktu tiap tahap, selalu berurutan dan tidak pernah di masa depan.
     *
     * @return array<string, Carbon>
     */
    protected function timeline(OrderStatus $status): array
    {
        [$min, $max] = match ($status) {
            OrderStatus::Completed => [8 * 24, 90 * 24],
            OrderStatus::Cancelled => [2 * 24, 90 * 24],
            OrderStatus::Shipped => [70, 6 * 24],
            OrderStatus::Processing => [30, 60],
            OrderStatus::Paid => [12, 23],
            OrderStatus::Pending => [3, 20],
        };

        $created = now()->startOfMinute()->subMinutes(fake()->numberBetween($min * 60, $max * 60));
        $after = fn (Carbon $time, int $from, int $to) => $time->copy()->addMinutes(fake()->numberBetween($from * 60, $to * 60));
        $times = ['created' => $created];

        if ($status === OrderStatus::Pending) {
            return $times;
        }
        if ($status === OrderStatus::Cancelled) {
            return $times + ['cancelled' => $created->copy()->addMinutes(config('shop.payment_deadline_minutes'))];
        }

        $times['paid'] = $after($created, 1, 9);
        if ($status === OrderStatus::Paid) {
            return $times;
        }

        $times['processing'] = $after($times['paid'], 2, 14);
        if ($status === OrderStatus::Processing) {
            return $times;
        }

        $times['shipped'] = $after($times['processing'], 6, 30);
        if ($status === OrderStatus::Shipped) {
            return $times;
        }

        return $times + ['completed' => $after($times['shipped'], 36, 96)];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function lines(Collection $products, ?int $firstProductId): array
    {
        $ids = $firstProductId ? [$firstProductId] : [];
        $size = fake()->randomElement([1, 1, 2, 2, 3]);

        while (count($ids) < $size) {
            $ids = array_values(array_unique([...$ids, fake()->randomElement($this->weightedIds)]));
        }

        return array_map(function (int $id) use ($products) {
            $product = $products[$id];
            $variant = $product->hasVariants() ? fake()->randomElement($product->variants->all()) : null;
            $price = ($variant ?? $product)->price;
            $quantity = $price >= 300000 ? 1 : fake()->randomElement([1, 1, 1, 2, 2, 3]);

            return [
                'product_id' => $id,
                'variant_id' => $variant?->id,
                'product_name' => $product->name,
                'sku' => ($variant ?? $product)->sku,
                'variant_options' => $variant?->options,
                'price' => $price,
                'weight' => ($variant ?? $product)->weight,
                'quantity' => $quantity,
                'subtotal' => $price * $quantity,
            ];
        }, $ids);
    }

    /**
     * Sekitar setengah pembelian diulas, paling banyak satu ulasan per produk dan pelanggan.
     */
    protected function reviews(User $customer, array $lines, Collection $products, Carbon $completedAt): void
    {
        foreach ($lines as $line) {
            if (fake()->boolean(45) || Review::where(['user_id' => $customer->id, 'product_id' => $line['product_id']])->exists()) {
                continue;
            }

            [$rating, $comment] = fake()->randomElement(self::COMMENTS[$products[$line['product_id']]->category->name]);
            $reviewedAt = $completedAt->copy()->addMinutes(fake()->numberBetween(60, 60 * 48))->min(now());

            $this->saveAt(new Review([
                'user_id' => $customer->id,
                'product_id' => $line['product_id'],
                'rating' => $rating,
                'comment' => $comment,
                'is_approved' => fake()->boolean(92),
            ]), $reviewedAt, $reviewedAt);
        }
    }

    private function sampleProof(int $index): string
    {
        $path = "payments/contoh-bukti-{$index}.png";

        if (! app()->runningUnitTests()) {
            Storage::disk(Payment::PROOF_DISK)->put($path, file_get_contents(database_path('seeders/assets/contoh-bukti.png')));
        }

        return $path;
    }

    /**
     * @template T of \Illuminate\Database\Eloquent\Model
     *
     * @param  T  $model
     * @return T
     */
    protected function saveAt($model, Carbon $createdAt, Carbon $updatedAt)
    {
        $model->forceFill(['created_at' => $createdAt, 'updated_at' => $updatedAt])->save();

        return $model;
    }
}
