<?php

namespace Database\Seeders;

use App\Enums\OrderStatus;
use App\Enums\ReturnReason;
use App\Enums\ReturnStatus;
use App\Models\Order;
use App\Models\OrderReturn;
use App\Models\Role;
use App\Models\User;
use App\Services\ReturnService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/**
 * Retur contoh, satu untuk setiap keadaan. Barangnya tidak ada yang layak jual, jadi stok contoh tidak berubah.
 */
class ReturnSeeder extends Seeder
{
    /**
     * @var list<array{0:ReturnStatus, 1:ReturnReason, 2:string}>
     */
    private const SAMPLES = [
        [ReturnStatus::Requested, ReturnReason::Damaged, 'Barang sampai dalam keadaan rusak. Kotaknya juga penyok.'],
        [ReturnStatus::Approved, ReturnReason::WrongItem, 'Barang yang saya terima berbeda dari yang saya pesan.'],
        [ReturnStatus::Received, ReturnReason::Damaged, 'Tidak berfungsi sejak pertama dibuka.'],
        [ReturnStatus::Refunded, ReturnReason::Incomplete, 'Ada bagian yang tidak ada di dalam kotak.'],
        [ReturnStatus::Rejected, ReturnReason::ChangedMind, 'Ternyata saya sudah punya barang yang sama.'],
    ];

    public function run(ReturnService $returns): void
    {
        $adminId = User::whereRelation('role', 'slug', Role::ADMIN)->value('id');
        $orders = Order::where('orders.status', OrderStatus::Completed)
            ->join('shipments', 'shipments.order_id', '=', 'orders.id')
            ->orderByDesc('shipments.delivered_at')
            ->select('orders.*')
            ->with(['items.product', 'shipment', 'payment'])
            ->take(count(self::SAMPLES))
            ->get();

        foreach ($orders as $index => $order) {
            $this->createReturn($order, $index, $adminId, $returns, $index + 1);
        }
    }

    /**
     * @param  int  $sample  urutan di SAMPLES
     * @param  int|string  $photo  pembeda nama berkas fotonya
     */
    public function createReturn(Order $order, int $sample, int $adminId, ReturnService $returns, int|string $photo): OrderReturn
    {
        [$status, $reason, $description] = self::SAMPLES[$sample];
        $item = $order->items->first();
        $goods = $returns->refundOptions($order)[$item->id][0];
        $isApproved = in_array($status, [ReturnStatus::Approved, ReturnStatus::Received, ReturnStatus::Refunded], true);
        $isReceived = in_array($status, [ReturnStatus::Received, ReturnStatus::Refunded], true);
        $shipping = $isApproved ? $order->shipping_cost : 0;

        // Waktunya berurutan setelah pesanan selesai dan tidak pernah di masa depan.
        $at = fn (int $hours) => $order->shipment->delivered_at->copy()->addHours($hours)->min(now());

        $return = new OrderReturn([
            'order_id' => $order->id,
            'number' => 'RTR-'.$at(5)->format('Ymd').'-'.strtoupper(substr(md5("contoh-retur-{$photo}"), 0, 6)),
            'status' => $status,
            'reason' => $reason,
            'description' => $description,
            'photos' => [$this->samplePhoto($photo, $item->product?->thumbnail)],
            'bank_name' => $order->payment->bank_name,
            'account_number' => '0000000000',
            'account_name' => $order->payment->account_name,
            'refund_amount' => $goods + $shipping,
            'shipping_refund' => $shipping,
            'staff_note' => $status === ReturnStatus::Rejected ? 'Barang sudah dipakai, jadi tidak bisa dikembalikan.' : null,
            'reviewed_by' => $status === ReturnStatus::Requested ? null : $adminId,
            'reviewed_at' => $status === ReturnStatus::Requested ? null : $at(20),
            'received_by' => $isReceived ? $adminId : null,
            'received_at' => $isReceived ? $at(70) : null,
            'refunded_by' => $status === ReturnStatus::Refunded ? $adminId : null,
            'refunded_at' => $status === ReturnStatus::Refunded ? $at(90) : null,
            'refund_reference' => $status === ReturnStatus::Refunded ? 'CONTOH-TRF-001' : null,
        ]);
        $return->forceFill(['created_at' => $at(5), 'updated_at' => $at(90)])->save();
        $return->items()->create([
            'order_item_id' => $item->id,
            'quantity' => 1,
            'refund_amount' => $goods,
            'restocked_quantity' => $isReceived ? 0 : null,
        ]);

        return $return;
    }

    private function samplePhoto(int|string $number, ?string $thumbnail): string
    {
        $path = "returns/contoh-retur-{$number}.webp";

        if (! app()->runningUnitTests() && $thumbnail && Storage::disk('public')->exists($thumbnail)) {
            Storage::disk(OrderReturn::PHOTO_DISK)->put($path, Storage::disk('public')->get($thumbnail));
        }

        return $path;
    }
}
