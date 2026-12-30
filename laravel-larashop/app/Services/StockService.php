<?php

namespace App\Services;

use App\Enums\StockReason;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Satu pintu untuk mengubah stok, supaya setiap perubahan punya catatan.
 */
class StockService
{
    public function __construct(protected ShopNotifier $notifier) {}

    /**
     * Ubah stok dan catat sisanya. Baris produk harus sudah dikunci oleh transaksi pemanggil.
     *
     * Stok produk bervarian ada di variannya. Angka di produk hanya jumlahnya, jadi dihitung ulang.
     */
    public function move(Product $product, int $change, StockReason $reason, ?User $by = null, ?Order $order = null, ?string $note = null, ?ProductVariant $variant = null): StockMovement
    {
        if ($change !== 0) {
            ($variant ?? $product)->increment('stock', $change);
        }

        if ($variant) {
            $product->syncVariants();
        }

        $stock = ($variant ?? $product)->stock;
        $this->notifier->stockChanged($product, $variant, $stock - $change, $stock, $by);

        return $this->record($product, $change, $reason, $by, $order, $note, $variant);
    }

    public function recordInitial(Product $product, User $by, ?ProductVariant $variant = null, ?string $note = null): StockMovement
    {
        return $this->record($product, ($variant ?? $product)->stock, StockReason::Initial, $by, note: $note, variant: $variant);
    }

    /**
     * Kembalikan barang dari pesanan batal atau retur. Baris produk harus sudah dikunci oleh transaksi pemanggil.
     */
    public function restore(Product $product, OrderItem $item, Order $order, ?User $by, ?int $quantity = null, StockReason $reason = StockReason::OrderCancelled): StockMovement
    {
        $quantity ??= $item->quantity;
        $variant = $item->variant_id ? $product->variants()->lockForUpdate()->find($item->variant_id) : null;

        // Variannya sudah dihapus, atau produk ini baru diberi varian setelah dipesan. Jangan menebak varian mana yang bertambah.
        if (! $variant && ($item->variant_options || $product->hasVariants())) {
            $name = $item->variant_label ? "varian {$item->variant_label}" : 'barang yang dipesan sebelum ada varian';

            return $this->record($product, 0, $reason, $by, $order, "{$quantity} unit {$name} belum masuk stok lagi. Tambahkan lewat halaman ini.");
        }

        return $this->move($product, $quantity, $reason, $by, $order, variant: $variant);
    }

    /**
     * Koreksi stok oleh petugas.
     *
     * @param  array{mode:string, amount:int, reason:string, note?:string|null, seen_stock:int}  $data
     */
    public function correct(Product $product, User $by, array $data, ?ProductVariant $variant = null): StockMovement
    {
        return DB::transaction(function () use ($product, $by, $data, $variant) {
            $locked = Product::lockForUpdate()->findOrFail($product->id);
            $lockedVariant = $variant ? $locked->variants()->lockForUpdate()->findOrFail($variant->id) : null;
            $stock = ($lockedVariant ?? $locked)->stock;

            if (! $lockedVariant && $locked->hasVariants()) {
                throw ValidationException::withMessages(['amount' => 'Produk ini baru saja diberi varian. Pilih varian yang stoknya berubah.']);
            }

            // "Tambah" dan "kurangi" tetap benar walau stok berubah. Hitung ulang tidak, karena angkanya menimpa stok.
            if ($data['mode'] === 'set' && $stock !== $data['seen_stock']) {
                throw ValidationException::withMessages([
                    'amount' => "Stok baru saja berubah dari {$data['seen_stock']} menjadi {$stock}. Periksa lagi sebelum menyimpan.",
                ]);
            }

            $change = match ($data['mode']) {
                'add' => $data['amount'],
                'subtract' => -$data['amount'],
                'set' => $data['amount'] - $stock,
            };

            if ($stock + $change < 0) {
                throw ValidationException::withMessages([
                    'amount' => "Stok hanya {$stock}, jadi tidak bisa dikurangi {$data['amount']}.",
                ]);
            }

            return $this->move($locked, $change, StockReason::from($data['reason']), $by, note: $data['note'] ?? null, variant: $lockedVariant);
        }, OrderService::ATTEMPTS);
    }

    private function record(Product $product, int $change, StockReason $reason, ?User $by = null, ?Order $order = null, ?string $note = null, ?ProductVariant $variant = null): StockMovement
    {
        return $product->stockMovements()->create([
            'variant_id' => $variant?->id,
            'product_name' => $product->name,
            'variant_name' => $variant?->label,
            'user_id' => $by?->id,
            'order_id' => $order?->id,
            'change' => $change,
            'stock_after' => ($variant ?? $product)->stock,
            'reason' => $reason,
            'note' => $note,
        ]);
    }
}
