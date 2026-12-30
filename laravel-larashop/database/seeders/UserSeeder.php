<?php

namespace Database\Seeders;

use App\Models\Address;
use App\Models\Profile;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class UserSeeder extends Seeder
{
    /**
     * Akun tetap untuk login (password semua: "password").
     */
    public const LOGIN_ACCOUNTS = [
        'admin@larashop.test' => ['Admin LaraShop', Role::ADMIN],
        'staff@larashop.test' => ['Staff Gudang', Role::STAFF],
        'customer@larashop.test' => ['Budi Santoso', Role::CUSTOMER],
    ];

    public function run(): void
    {
        foreach (self::LOGIN_ACCOUNTS as $email => [$name, $role]) {
            // Akun yang sudah ada dibiarkan, termasuk password dan avatarnya.
            $user = User::where('email', $email)->first()
                ?? User::factory()->{$role}()->create(['name' => $name, 'email' => $email]);

            if ($user->profile()->doesntExist()) {
                Profile::factory()->for($user)->create();
            }

            if ($role === Role::CUSTOMER && $user->addresses()->doesntExist()) {
                Address::factory()->default()->for($user)->create(['label' => 'Rumah', 'recipient_name' => $user->name]);
            }
        }

        foreach (range(1, app()->runningUnitTests() ? 8 : 25) as $number) {
            $name = fake()->firstName().' '.fake()->lastName();
            $joinedAt = now()->subDays(fake()->numberBetween(91, 180));

            $user = User::factory()->customer()->create([
                'name' => $name,
                'email' => Str::slug($name, '.').$number.'@example.com',
                'created_at' => $joinedAt,
                'updated_at' => $joinedAt,
            ]);

            Profile::factory()->for($user)->create();
            Address::factory()->default()->for($user)->create(['label' => 'Rumah', 'recipient_name' => $name, 'phone' => $user->phone]);
        }
    }
}
