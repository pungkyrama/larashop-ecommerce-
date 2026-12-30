<?php

namespace App\Services;

use App\Enums\ReturnReason;
use App\Enums\ReturnStatus;
use App\Enums\StockReason;
use App\Jobs\SendReturnUpdate;
use App\Models\Order;
use App\Models\OrderReturn;
use App\Models\OrderReturnItem;
use App\Models\Product;
use App\Models\User;
use Closure;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Retur: diajukan pembeli, ditinjau petugas, barang diterima, lalu dana dikembalikan admin lewat transfer manual.
 *
 * Baris pesanan selalu dikunci lebih dulu, supaya jumlah barang dan dana tidak bisa dikembalikan dua kali.
 */
class ReturnService
{
    public function __construct(protected StockService $stock, protected ShopNotifier $notifier) {}

    /**
     * Dana untuk 1, 2, dan seterusnya unit yang masih bisa diretur dari setiap barang. Barang yang sudah habis tidak ada di daftar.
     *
     * Diskon dibagi menurut harga barang. Pembulatannya dihitung dari jumlah kumulatif, jadi semua retur satu pesanan
     * tidak pernah melebihi harga barang yang benar-benar dibayar.
     *
     * @return array<int, list<int>> ID barang pesanan => dana per jumlah unit
     */
    public function refundOptions(Order $order): array
    {
        $order->loadMissing(['items', 'returns.items']);
        $taken = $order->returns->filter->isActive()->flatMap->items->groupBy('order_item_id');
        $options = [];
        $subtotal = 0;
        $discount = 0;

        foreach ($order->items->sortBy('id') as $item) {
            $subtotal += $item->subtotal;
            $share = intdiv($order->discount * $subtotal, max(1, $order->subtotal)) - $discount;
            $discount += $share;
            $returned = $taken->get($item->id, collect());

            for ($units = $returned->sum('quantity') + 1; $units <= $item->quantity; $units++) {
                $options[$item->id][] = intdiv(($item->subtotal - $share) * $units, $item->quantity) - $returned->sum('refund_amount');
            }
        }

        return $options;
    }

    /**
     * @param  array{reason:string, description:string, bank_name:string, account_number:string, account_name:string, items:list<array{id:int, quantity:int}>}  $data
     * @param  list<UploadedFile>  $photos
     */
    public function request(Order $order, array $data, array $photos): OrderReturn
    {
        $disk = Storage::disk(OrderReturn::PHOTO_DISK);
        $paths = array_map(fn (UploadedFile $photo) => $photo->store('returns', OrderReturn::PHOTO_DISK), $photos);

        try {
            return DB::transaction(function () use ($order, $data, $paths) {
                $locked = Order::lockForUpdate()->findOrFail($order->id);

                if (! $locked->acceptsReturn()) {
                    throw ValidationException::withMessages(['items' => 'Retur untuk pesanan ini tidak bisa diajukan sekarang. Muat ulang halaman untuk melihat keadaannya.']);
                }

                $options = $this->refundOptions($locked);
                $lines = array_map(fn (array $line) => [
                    'order_item_id' => $line['id'],
                    'quantity' => $line['quantity'],
                    'refund_amount' => $options[$line['id']][$line['quantity'] - 1]
                        ?? throw ValidationException::withMessages(['items' => 'Jumlah barang yang diretur melebihi yang bisa dikembalikan.']),
                ], $data['items']);

                $return = $locked->returns()->create([
                    'number' => OrderReturn::generateNumber(),
                    'reason' => ReturnReason::from($data['reason']),
                    'description' => $data['description'],
                    'photos' => $paths,
                    'bank_name' => $data['bank_name'],
                    'account_number' => $data['account_number'],
                    'account_name' => $data['account_name'],
                    'refund_amount' => array_sum(array_column($lines, 'refund_amount')),
                ]);
                $return->items()->createMany($lines);
                $this->notifier->returnRequested($return);

                return $return;
            }, OrderService::ATTEMPTS);
        } catch (Throwable $exception) {
            $disk->delete($paths);

            throw $exception;
        }
    }

    public function cancel(OrderReturn $return): void
    {
        $this->change($return, [ReturnStatus::Requested], null, fn (OrderReturn $locked) => $locked->update(['status' => ReturnStatus::Cancelled]));
    }

    /**
     * Ongkos kirim pesanan hanya dikembalikan sekali, walau returnya lebih dari satu.
     */
    public function approve(OrderReturn $return, User $by, bool $withShipping, ?string $note): void
    {
        $this->change($return, [ReturnStatus::Requested], $by, function (OrderReturn $locked, Order $order) use ($by, $withShipping, $note) {
            $shipping = $withShipping && ! $order->hasShippingRefund() ? $order->shipping_cost : 0;

            $locked->update([
                'status' => ReturnStatus::Approved,
                'shipping_refund' => $shipping,
                'refund_amount' => $locked->refund_amount + $shipping,
                'staff_note' => $note,
                'reviewed_by' => $by->id,
                'reviewed_at' => now(),
            ]);
        });

        SendReturnUpdate::dispatch($return);
    }

    /**
     * Juga untuk retur yang sudah disetujui, misalnya barangnya tidak pernah dikirim balik atau ternyata sudah dipakai.
     */
    public function reject(OrderReturn $return, User $by, string $reason): void
    {
        $this->change($return, [ReturnStatus::Requested, ReturnStatus::Approved], $by, fn (OrderReturn $locked) => $locked->update([
            'status' => ReturnStatus::Rejected,
            'staff_note' => $reason,
            'reviewed_by' => $by->id,
            'reviewed_at' => now(),
        ]));

        SendReturnUpdate::dispatch($return);
    }

    /**
     * Barang sampai dan diperiksa. Hanya unit yang layak jual masuk stok lagi.
     *
     * @param  array<int, int>  $sellable  ID barang retur => jumlah unit yang layak jual
     */
    public function receive(OrderReturn $return, User $by, array $sellable): void
    {
        $this->change($return, [ReturnStatus::Approved], $by, function (OrderReturn $locked, Order $order) use ($by, $sellable) {
            // Urutan product_id sama dengan checkout, supaya dua transaksi tidak saling menunggu.
            foreach ($locked->items()->with('orderItem')->get()->sortBy('orderItem.product_id') as $item) {
                $this->receiveItem($item, $order, $by, $sellable[$item->id] ?? -1);
            }

            $locked->update(['status' => ReturnStatus::Received, 'received_by' => $by->id, 'received_at' => now()]);
        });

        SendReturnUpdate::dispatch($return);
    }

    public function refund(OrderReturn $return, User $by, string $reference): void
    {
        $this->change($return, [ReturnStatus::Received], $by, fn (OrderReturn $locked) => $locked->update([
            'status' => ReturnStatus::Refunded,
            'refund_reference' => $reference,
            'refunded_by' => $by->id,
            'refunded_at' => now(),
        ]));

        SendReturnUpdate::dispatch($return);
    }

    private function receiveItem(OrderReturnItem $item, Order $order, User $by, int $sellable): void
    {
        if ($sellable < 0 || $sellable > $item->quantity) {
            throw ValidationException::withMessages(['sellable' => "Jumlah layak jual {$item->orderItem->product_name} harus antara 0 dan {$item->quantity}."]);
        }

        $item->update(['restocked_quantity' => $sellable]);
        $product = $sellable > 0 ? Product::lockForUpdate()->find($item->orderItem->product_id) : null;

        if ($product) {
            $this->stock->restore($product, $item->orderItem, $order, $by, $sellable, StockReason::Returned);
        }
    }

    /**
     * @param  list<ReturnStatus>  $from
     * @param  User|null  $by  null = pembeli sendiri
     * @param  Closure(OrderReturn, Order): mixed  $apply
     */
    private function change(OrderReturn $return, array $from, ?User $by, Closure $apply): void
    {
        DB::transaction(function () use ($return, $from, $by, $apply) {
            $order = Order::lockForUpdate()->findOrFail($return->order_id);
            $locked = $order->returns()->lockForUpdate()->findOrFail($return->id);

            if (! in_array($locked->status, $from, true)) {
                throw ValidationException::withMessages(['status' => "Retur ini sudah berstatus {$locked->status->label()}."]);
            }

            $apply($locked, $order);
            $this->notifier->returnUpdated($locked, $by);
        }, OrderService::ATTEMPTS);

        $return->refresh();
    }
}
