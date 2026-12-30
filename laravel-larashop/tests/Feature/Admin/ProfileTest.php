<?php

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed();
    Storage::fake('public');
});

test('admin can view profile edit page', function () {
    $admin = User::whereRelation('role', 'slug', Role::ADMIN)->first();

    $this->actingAs($admin)
        ->get(route('admin.profile.edit'))
        ->assertOk()
        ->assertSee('Profil Saya')
        ->assertSee($admin->name)
        ->assertSee($admin->email);
});

test('staff can view profile edit page', function () {
    $staff = User::whereRelation('role', 'slug', Role::STAFF)->first();

    $this->actingAs($staff)
        ->get(route('admin.profile.edit'))
        ->assertOk()
        ->assertSee('Profil Saya')
        ->assertSee($staff->name)
        ->assertSee($staff->email);
});

test('admin can upload new avatar and update profile', function () {
    $admin = User::whereRelation('role', 'slug', Role::ADMIN)->first();

    $file = UploadedFile::fake()->image('custom-avatar.jpg', 300, 300);

    $response = $this->actingAs($admin)->put(route('admin.profile.update'), [
        'name' => 'Admin Updated',
        'email' => $admin->email,
        'avatar' => $file,
    ]);

    $response->assertSessionHas('success');

    $admin->refresh();
    expect($admin->avatar)->not->toBeNull();
    Storage::disk('public')->assertExists($admin->avatar);
});

test('admin can replace existing avatar with a new image and old avatar is deleted', function () {
    $admin = User::whereRelation('role', 'slug', Role::ADMIN)->first();

    $oldFile = UploadedFile::fake()->image('old-avatar.jpg', 300, 300);
    $this->actingAs($admin)->put(route('admin.profile.update'), [
        'name' => 'Admin Name',
        'email' => $admin->email,
        'avatar' => $oldFile,
    ]);

    $admin->refresh();
    $oldPath = $admin->avatar;
    Storage::disk('public')->assertExists($oldPath);

    $newFile = UploadedFile::fake()->image('new-avatar.png', 300, 300);
    $response = $this->actingAs($admin)->put(route('admin.profile.update'), [
        'name' => 'Admin Name',
        'email' => $admin->email,
        'avatar' => $newFile,
    ]);

    $response->assertSessionHas('success');
    $admin->refresh();

    expect($admin->avatar)->not->toBe($oldPath);
    Storage::disk('public')->assertMissing($oldPath);
    Storage::disk('public')->assertExists($admin->avatar);
});

test('admin can remove existing avatar', function () {
    $admin = User::whereRelation('role', 'slug', Role::ADMIN)->first();

    $file = UploadedFile::fake()->image('my-avatar.jpg', 300, 300);
    $this->actingAs($admin)->put(route('admin.profile.update'), [
        'name' => 'Admin Name',
        'email' => $admin->email,
        'avatar' => $file,
    ]);

    $admin->refresh();
    $oldPath = $admin->avatar;
    Storage::disk('public')->assertExists($oldPath);

    $response = $this->actingAs($admin)->put(route('admin.profile.update'), [
        'name' => 'Admin Name',
        'email' => $admin->email,
        'remove_avatar' => 1,
    ]);

    $response->assertSessionHas('success');
    $admin->refresh();

    expect($admin->avatar)->toBeNull();
    Storage::disk('public')->assertMissing($oldPath);
    expect($admin->avatar_url)->toStartWith('data:image/svg+xml;base64,');
});

test('admin can change password', function () {
    $admin = User::whereRelation('role', 'slug', Role::ADMIN)->first();

    $response = $this->actingAs($admin)->put(route('admin.profile.password'), [
        'current_password' => 'password',
        'password' => 'newpassword123',
        'password_confirmation' => 'newpassword123',
    ]);

    $response->assertSessionHas('success');
});
