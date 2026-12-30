<?php

namespace App\Services;

use App\Enums\StockReason;
use App\Models\Order;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Satu pintu untuk mengubah stok, supaya setiap perubahan punya catatan.
 */
class StockService
{
    /**
     * Ubah stok dan catat sisanya. Baris produk harus sudah dikunci oleh transaksi pemanggil.
     */
    public function move(Product $product, int $change, StockReason $reason, ?User $by = null, ?Order $order = null, ?string $note = null): StockMovement
    {
        if ($change !== 0) {
            $product->increment('stock', $change);
        }

        return $this->record($product, $change, $reason, $by, $order, $note);
    }

    public function recordInitial(Product $product, User $by): StockMovement
    {
        return $this->record($product, $product->stock, StockReason::Initial, $by);
    }

    /**
     * Koreksi stok oleh petugas.
     *
     * @param  array{mode:string, amount:int, reason:string, note?:string|null, seen_stock:int}  $data
     */
    public function correct(Product $product, User $by, array $data): StockMovement
    {
        return DB::transaction(function () use ($product, $by, $data) {
            $locked = Product::lockForUpdate()->findOrFail($product->id);

            // "Tambah" dan "kurangi" tetap benar walau stok berubah. Hitung ulang tidak, karena angkanya menimpa stok.
            if ($data['mode'] === 'set' && $locked->stock !== $data['seen_stock']) {
                throw ValidationException::withMessages([
                    'amount' => "Stok baru saja berubah dari {$data['seen_stock']} menjadi {$locked->stock}. Periksa lagi sebelum menyimpan.",
                ]);
            }

            $change = match ($data['mode']) {
                'add' => $data['amount'],
                'subtract' => -$data['amount'],
                'set' => $data['amount'] - $locked->stock,
            };

            if ($locked->stock + $change < 0) {
                throw ValidationException::withMessages([
                    'amount' => "Stok hanya {$locked->stock}, jadi tidak bisa dikurangi {$data['amount']}.",
                ]);
            }

            return $this->move($locked, $change, StockReason::from($data['reason']), $by, note: $data['note'] ?? null);
        });
    }

    private function record(Product $product, int $change, StockReason $reason, ?User $by = null, ?Order $order = null, ?string $note = null): StockMovement
    {
        return $product->stockMovements()->create([
            'product_name' => $product->name,
            'user_id' => $by?->id,
            'order_id' => $order?->id,
            'change' => $change,
            'stock_after' => $product->stock,
            'reason' => $reason,
            'note' => $note,
        ]);
    }
}
