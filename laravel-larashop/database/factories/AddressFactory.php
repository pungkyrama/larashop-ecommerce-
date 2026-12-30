<?php

namespace Database\Factories;

use App\Models\Address;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Address>
 */
class AddressFactory extends Factory
{
    /** Provinsi menentukan ongkir, jadi kota dan kecamatannya harus cocok. */
    private const PLACES = [
        ['DKI Jakarta', 'Jakarta Selatan', 'Tebet', '12810'],
        ['DKI Jakarta', 'Jakarta Timur', 'Matraman', '13140'],
        ['Banten', 'Tangerang', 'Karawaci', '15115'],
        ['Jawa Barat', 'Bandung', 'Coblong', '40132'],
        ['Jawa Barat', 'Bekasi', 'Bekasi Barat', '17134'],
        ['Jawa Tengah', 'Semarang', 'Tembalang', '50275'],
        ['DI Yogyakarta', 'Yogyakarta', 'Gondokusuman', '55221'],
        ['Jawa Timur', 'Surabaya', 'Gubeng', '60281'],
        ['Sumatera Utara', 'Medan', 'Medan Baru', '20154'],
        ['Sumatera Selatan', 'Palembang', 'Ilir Barat I', '30137'],
        ['Bali', 'Denpasar', 'Denpasar Selatan', '80222'],
        ['Kalimantan Timur', 'Samarinda', 'Samarinda Ulu', '75123'],
        ['Sulawesi Selatan', 'Makassar', 'Panakkukang', '90231'],
        ['Papua', 'Jayapura', 'Abepura', '99351'],
    ];

    public function definition(): array
    {
        [$province, $city, $district, $postalCode] = fake()->randomElement(self::PLACES);

        return [
            'user_id' => User::factory(),
            'label' => fake()->randomElement(['Rumah', 'Kantor', 'Kos']),
            'recipient_name' => fake()->name(),
            'phone' => fake()->numerify('08##########'),
            'province' => $province,
            'city' => $city,
            'district' => $district,
            'postal_code' => $postalCode,
            'full_address' => fake()->streetAddress(),
            'is_default' => false,
        ];
    }

    public function default(): static
    {
        return $this->state(fn (array $attributes) => ['is_default' => true]);
    }
}
