<?php

use App\Models\Order;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
});

test('guest cannot access admin users', function () {
    $this->get(route('admin.users.index'))
        ->assertRedirect(route('login'));
});

test('customer cannot access admin users', function () {
    $customer = User::whereRelation('role', 'slug', Role::CUSTOMER)->first();

    $this->actingAs($customer)
        ->get(route('admin.users.index'))
        ->assertForbidden();
});

test('staff cannot access admin users', function () {
    $staff = User::whereRelation('role', 'slug', Role::STAFF)->first();

    $this->actingAs($staff)
        ->get(route('admin.users.index'))
        ->assertForbidden();
});

test('admin can view users list and filter by role and search', function () {
    $admin = User::whereRelation('role', 'slug', Role::ADMIN)->first();

    $this->actingAs($admin)
        ->get(route('admin.users.index'))
        ->assertOk()
        ->assertSee('Pengguna')
        ->assertSee($admin->name);

    $this->actingAs($admin)
        ->get(route('admin.users.index', ['role' => 'admin', 'search' => $admin->email]))
        ->assertOk()
        ->assertSee($admin->name);
});

test('admin can access create user page', function () {
    $admin = User::whereRelation('role', 'slug', Role::ADMIN)->first();

    $this->actingAs($admin)
        ->get(route('admin.users.create'))
        ->assertOk()
        ->assertSee('Tambah Pengguna');
});

test('admin can create user with verified email and profile', function () {
    Storage::fake('public');

    $admin = User::whereRelation('role', 'slug', Role::ADMIN)->first();
    $staffRole = Role::where('slug', Role::STAFF)->first();

    $avatar = UploadedFile::fake()->image('staff-avatar.jpg');

    $this->actingAs($admin)
        ->post(route('admin.users.store'), [
            'name' => 'Staff Baru',
            'email' => 'staffbaru@larashop.test',
            'phone' => '081298765432',
            'role_id' => $staffRole->id,
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'avatar' => $avatar,
            'is_active' => '1',
        ])
        ->assertRedirect(route('admin.users.index'))
        ->assertSessionHas('success');

    $user = User::where('email', 'staffbaru@larashop.test')->first();

    expect($user)->not->toBeNull();
    expect($user->hasVerifiedEmail())->toBeTrue();
    expect($user->profile)->not->toBeNull();
    expect($user->avatar)->not->toBeNull();
    expect(Hash::check('password123', $user->password))->toBeTrue();

    Storage::disk('public')->assertExists($user->avatar);
});

test('admin can update user and optionally change password', function () {
    $admin = User::whereRelation('role', 'slug', Role::ADMIN)->first();
    $customer = User::whereRelation('role', 'slug', Role::CUSTOMER)->first();

    $this->actingAs($admin)
        ->get(route('admin.users.edit', $customer))
        ->assertOk()
        ->assertSee('Edit Pengguna')
        ->assertSee($customer->name);

    $this->actingAs($admin)
        ->put(route('admin.users.update', $customer), [
            'name' => 'Nama Customer Diubah',
            'email' => $customer->email,
            'phone' => '089999888877',
            'role_id' => $customer->role_id,
            'password' => 'newsecretpass123',
            'password_confirmation' => 'newsecretpass123',
            'is_active' => '1',
        ])
        ->assertRedirect(route('admin.users.index'))
        ->assertSessionHas('success');

    $customer->refresh();
    expect($customer->name)->toBe('Nama Customer Diubah');
    expect(Hash::check('newsecretpass123', $customer->password))->toBeTrue();
});

test('admin can remove user avatar when editing user', function () {
    Storage::fake('public');

    $admin = User::whereRelation('role', 'slug', Role::ADMIN)->first();
    $customer = User::whereRelation('role', 'slug', Role::CUSTOMER)->first();

    $avatarPath = 'avatars/customer.jpg';
    Storage::disk('public')->put($avatarPath, 'content');
    $customer->update(['avatar' => $avatarPath]);

    $this->actingAs($admin)
        ->put(route('admin.users.update', $customer), [
            'name' => $customer->name,
            'email' => $customer->email,
            'role_id' => $customer->role_id,
            'remove_avatar' => 1,
            'is_active' => '1',
        ])
        ->assertRedirect(route('admin.users.index'))
        ->assertSessionHas('success');

    $customer->refresh();
    expect($customer->avatar)->toBeNull();
    Storage::disk('public')->assertMissing($avatarPath);
});

test('admin cannot delete their own account', function () {
    $admin = User::whereRelation('role', 'slug', Role::ADMIN)->first();

    $this->actingAs($admin)
        ->delete(route('admin.users.destroy', $admin))
        ->assertForbidden();

    $this->assertDatabaseHas('users', ['id' => $admin->id]);
});

test('admin can delete another user and their avatar is removed', function () {
    Storage::fake('public');

    $admin = User::whereRelation('role', 'slug', Role::ADMIN)->first();
    $customer = User::factory()->customer()->create();

    $avatarPath = 'avatars/dummy.jpg';
    Storage::disk('public')->put($avatarPath, 'dummy content');
    $customer->update(['avatar' => $avatarPath]);

    $this->actingAs($admin)
        ->delete(route('admin.users.destroy', $customer))
        ->assertRedirect()
        ->assertSessionHas('success');

    $this->assertDatabaseMissing('users', ['id' => $customer->id]);
    Storage::disk('public')->assertMissing($avatarPath);
});

test('admin cannot delete a user with orders so the sales history stays intact', function () {
    Storage::fake('public');

    $admin = User::whereRelation('role', 'slug', Role::ADMIN)->first();
    $customer = Order::first()->user;
    $orderCount = Order::count();
    $revenue = Order::sum('total');

    $avatarPath = 'avatars/pelanggan.jpg';
    Storage::disk('public')->put($avatarPath, 'dummy content');
    $customer->update(['avatar' => $avatarPath]);

    $this->actingAs($admin)
        ->delete(route('admin.users.destroy', $customer))
        ->assertRedirect()
        ->assertSessionHas('error');

    $this->assertDatabaseHas('users', ['id' => $customer->id]);
    expect(Order::count())->toBe($orderCount)
        ->and(Order::sum('total'))->toEqual($revenue);
    Storage::disk('public')->assertExists($avatarPath);

    // Penghapusan langsung di database juga ditolak oleh kunci asing.
    expect(fn () => User::whereKey($customer->id)->delete())->toThrow(QueryException::class);
});
