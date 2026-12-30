<?php

namespace App\Services;

use App\Enums\ShippingZone;
use App\Models\Address;
use App\Models\Courier;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * Ongkir simulasi: tarif contoh per kilogram menurut wilayah tujuan, diatur petugas di halaman Kurir.
 *
 * Hanya kelas ini yang tahu cara ongkir dihitung. Jika diganti layanan luar, ambil tarifnya sebelum transaksi checkout,
 * supaya stok tidak terkunci selama menunggu jaringan.
 */
class ShippingService
{
    /**
     * Semua layanan aktif yang melayani alamat ini, mulai dari yang termurah.
     *
     * @return Collection<int, array{courier_id:int, name:string, cost:int, estimate:string}>
     *
     * @throws ValidationException jika provinsi di alamat tidak dikenal
     */
    public function quotes(Address $address, int $grams): Collection
    {
        $zone = $this->zone($address);
        $kilograms = self::kilograms($grams);

        return Courier::active()->orderBy('name')->orderBy('id')->get()
            ->filter(fn (Courier $courier) => isset($courier->rates[$zone->value]))
            ->map(fn (Courier $courier) => [
                'courier_id' => $courier->id,
                'name' => $courier->full_name,
                'cost' => $courier->rates[$zone->value]['cost'] * $kilograms,
                'estimate' => $courier->rates[$zone->value]['estimate'],
            ])
            ->sortBy('cost')
            ->values();
    }

    /**
     * Tarif satu layanan untuk pesanan yang sedang dibuat.
     *
     * @return array{courier_id:int, name:string, cost:int, estimate:string}
     */
    public function quote(Address $address, int $grams, int $courierId): array
    {
        return $this->quotes($address, $grams)->firstWhere('courier_id', $courierId)
            ?? throw ValidationException::withMessages(['courier_id' => 'Kurir ini tidak melayani alamat Anda. Pilih kurir lain.']);
    }

    public function zone(Address $address): ShippingZone
    {
        return ShippingZone::forProvince($address->province)
            ?? throw ValidationException::withMessages(['address_id' => "Provinsi \"{$address->province}\" tidak dikenal. Ubah alamat ini, lalu pilih provinsinya dari daftar."]);
    }

    /**
     * Berat yang ditagih: dibulatkan ke atas per kilogram, minimal 1 kg.
     */
    public static function kilograms(int $grams): int
    {
        return max(1, (int) ceil($grams / 1000));
    }
}
