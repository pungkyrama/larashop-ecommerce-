<?php

namespace Database\Seeders;

use App\Models\Address;
use App\Models\Profile;
use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // Akun tetap untuk login (password semua: "password")
        User::factory()->admin()->has(Profile::factory(), 'profile')->create([
            'name' => 'Admin LaraShop',
            'email' => 'admin@larashop.test',
        ]);

        User::factory()->staff()->has(Profile::factory(), 'profile')->create([
            'name' => 'Staff Gudang',
            'email' => 'staff@larashop.test',
        ]);

        User::factory()->customer()
            ->has(Profile::factory(), 'profile')
            ->has(Address::factory()->default()->state(['label' => 'Rumah', 'recipient_name' => 'Budi Santoso']), 'addresses')
            ->create([
                'name' => 'Budi Santoso',
                'email' => 'customer@larashop.test',
            ]);

        // 20 customer acak, masing-masing punya profil + 2 alamat
        User::factory(20)->customer()
            ->has(Profile::factory(), 'profile')
            ->has(Address::factory()->count(2), 'addresses')
            ->create();
    }
}
