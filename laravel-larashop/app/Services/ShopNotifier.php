<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\ReturnStatus;
use App\Models\Order;
use App\Models\OrderReturn;
use App\Models\PaymentAttempt;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Role;
use App\Models\User;
use App\Notifications\ShopNotification;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Notification;

/**
 * Isi dan penerima setiap pemberitahuan. Panggil di dalam transaksi yang mengubah datanya, supaya keduanya tersimpan atau
 * batal bersama dan perubahan yang diulang tidak memberi tahu dua kali.
 *
 * Orang yang melakukan perubahannya sendiri tidak diberi tahu.
 */
class ShopNotifier
{
    public function __construct(private DemoLogin $demoLogin) {}

    public function orderPlaced(Order $order): void
    {
        $this->tellStaff('Pesanan baru', "{$order->invoice_number} dari {$order->user->name}, ".rupiah($order->total).'.', $this->orderPage($order), $order->user, $order->user);
    }

    public function proofSubmitted(Order $order): void
    {
        $this->tellStaff('Bukti transfer masuk', "Periksa bukti untuk {$order->invoice_number}, ".rupiah($order->total).'.', $this->orderPage($order), $order->user, $order->user);
    }

    public function paidOnline(Order $order): void
    {
        $this->tellStaff('Pesanan dibayar online', "{$order->invoice_number} siap diproses.", $this->orderPage($order), buyer: $order->user);
    }

    public function onlinePaymentIssue(PaymentAttempt $attempt): void
    {
        $this->tellStaff('Pembayaran online perlu ditindak', "{$attempt->order->invoice_number}: {$attempt->issue->label()}.", $this->orderPage($attempt->order), buyer: $attempt->order->user);
    }

    public function statusChanged(Order $order, ?User $by): void
    {
        $body = match ($order->status) {
            OrderStatus::Paid => 'Pembayaran sudah kami terima. Pesanan segera diproses.',
            OrderStatus::Processing => 'Pesanan sedang disiapkan.',
            OrderStatus::Shipped => 'Pesanan sudah dikirim. Nomor resinya ada di halaman pesanan.',
            OrderStatus::Completed => 'Pesanan selesai. Anda bisa memberi ulasan untuk barangnya.',
            OrderStatus::Cancelled => 'Pesanan dibatalkan.',
            OrderStatus::Pending => null,
        };

        if ($body) {
            $this->tellBuyer($order, "Pesanan {$order->invoice_number}", $body, $by);
        }
    }

    public function proofRejected(Order $order, string $reason, User $by): void
    {
        $this->tellBuyer($order, "Bukti transfer {$order->invoice_number} ditolak", "Alasan: {$reason}. Unggah bukti yang baru.", $by);
    }

    public function returnRequested(OrderReturn $return): void
    {
        $this->tellStaff('Retur diajukan', "{$return->number} untuk {$return->order->invoice_number}.", $this->orderPage($return->order), $return->order->user, $return->order->user);
    }

    public function returnUpdated(OrderReturn $return, ?User $by): void
    {
        $body = match ($return->status) {
            ReturnStatus::Approved => 'Retur disetujui. Cara mengirim barangnya ada di halaman pesanan.',
            ReturnStatus::Rejected => "Retur ditolak. Alasan: {$return->staff_note}",
            ReturnStatus::Received => 'Barang sudah kami terima. Dana segera ditransfer.',
            ReturnStatus::Refunded => 'Dana '.rupiah($return->refund_amount).' sudah ditransfer ke rekening Anda.',
            default => null,
        };

        if ($body) {
            $this->tellBuyer($return->order, "Retur {$return->number}", $body, $by);
        }
    }

    /**
     * Hanya saat stok turun melewati batas, bukan setiap kali stok yang sudah sedikit berkurang lagi.
     */
    public function stockChanged(Product $product, ?ProductVariant $variant, int $before, int $after, ?User $by): void
    {
        $threshold = config('shop.low_stock_threshold');
        $name = $product->name.($variant ? " ({$variant->label})" : '');
        [$title, $body] = match (true) {
            ! $product->is_active, $variant?->is_active === false => [null, null],
            $before > 0 && $after === 0 => ['Stok habis', "{$name} sudah habis."],
            $before > $threshold && $after <= $threshold => ['Stok menipis', "{$name} tersisa {$after}."],
            default => [null, null],
        };

        if ($title) {
            $this->tellStaff($title, $body, route('admin.inventory.show', $product, absolute: false), $by);
        }
    }

    private function tellBuyer(Order $order, string $title, string $body, ?User $by): void
    {
        if ($by?->id !== $order->user_id) {
            $order->user->notify(new ShopNotification(ShopNotification::SHOP, $title, $body, "/orders/{$order->id}"));
        }
    }

    /**
     * @param  User|null  $buyer  pemilik pesanannya. Admin demo tidak diberi tahu tentang pelanggan sungguhan.
     */
    private function tellStaff(string $title, string $body, string $path, ?User $except = null, ?User $buyer = null): void
    {
        $staff = User::where('is_active', true)
            ->whereRelation('role', fn (Builder $role) => $role->whereIn('slug', [Role::ADMIN, Role::STAFF]))
            ->when($except, fn (Builder $query) => $query->whereKeyNot($except->id))
            ->when($buyer && $this->demoLogin->isPublic() && ! DemoLogin::isSample($buyer->email), fn (Builder $query) => $query->whereNotIn('email', $this->demoLogin->emails()))
            ->get();

        Notification::send($staff, new ShopNotification(ShopNotification::PANEL, $title, $body, $path));
    }

    private function orderPage(Order $order): string
    {
        return route('admin.orders.show', $order, absolute: false);
    }
}
