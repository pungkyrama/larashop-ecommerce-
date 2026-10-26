<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            ['name' => 'Administrator', 'slug' => Role::ADMIN, 'description' => 'Akses penuh ke seluruh fitur'],
            ['name' => 'Staff', 'slug' => Role::STAFF, 'description' => 'Mengelola katalog & pesanan'],
            ['name' => 'Customer', 'slug' => Role::CUSTOMER, 'description' => 'Pembeli di aplikasi toko'],
        ];

        foreach ($roles as $role) {
            Role::updateOrCreate(['slug' => $role['slug']], $role);
        }
    }
}
