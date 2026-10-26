<?php

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
});

test('guest cannot access admin dashboard', function () {
    $this->get(route('admin.dashboard'))
        ->assertRedirect(route('login'));
});

test('admin can access dashboard and view stats', function () {
    $admin = User::whereRelation('role', 'slug', Role::ADMIN)->first();

    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('Selamat datang')
        ->assertSee('Total Pendapatan')
        ->assertSee('Penjualan 7 Hari Terakhir');
});

test('customer cannot access admin dashboard', function () {
    $customer = User::whereRelation('role', 'slug', Role::CUSTOMER)->first();

    $this->actingAs($customer)
        ->get(route('admin.dashboard'))
        ->assertForbidden();
});

test('staff can access dashboard but cannot see marketing menus', function () {
    $staff = User::whereRelation('role', 'slug', Role::STAFF)->first();

    $this->actingAs($staff)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertDontSee('admin/coupons')
        ->assertDontSee('admin/banners');
});

test('staff is forbidden from accessing coupons', function () {
    $staff = User::whereRelation('role', 'slug', Role::STAFF)->first();

    $this->actingAs($staff)
        ->get(route('admin.coupons.index'))
        ->assertForbidden();
});

test('admin can access profile page', function () {
    $admin = User::whereRelation('role', 'slug', Role::ADMIN)->first();

    $this->actingAs($admin)
        ->get(route('admin.profile.edit'))
        ->assertOk()
        ->assertSee('Profil Saya')
        ->assertSee('Informasi Akun')
        ->assertSee('Ubah Password');
});

test('admin can update profile information', function () {
    $admin = User::whereRelation('role', 'slug', Role::ADMIN)->first();

    $this->actingAs($admin)
        ->put(route('admin.profile.update'), [
            'name' => 'Admin Updated',
            'email' => $admin->email,
            'phone' => '081234567890',
            'gender' => 'male',
            'birth_date' => '1990-01-01',
            'bio' => 'Updated bio text',
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $this->assertDatabaseHas('users', [
        'id' => $admin->id,
        'name' => 'Admin Updated',
    ]);

    $this->assertDatabaseHas('profiles', [
        'user_id' => $admin->id,
        'bio' => 'Updated bio text',
    ]);
});

test('admin can change password', function () {
    $admin = User::whereRelation('role', 'slug', Role::ADMIN)->first();

    $this->actingAs($admin)
        ->put(route('admin.profile.password'), [
            'current_password' => 'password',
            'password' => 'newpassword123',
            'password_confirmation' => 'newpassword123',
        ])
        ->assertRedirect()
        ->assertSessionHas('success');
});
