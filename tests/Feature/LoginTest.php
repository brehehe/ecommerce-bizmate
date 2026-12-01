<?php

use App\Models\User;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    Role::firstOrCreate(['name' => 'Admin Toko', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'Seller', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'Customer', 'guard_name' => 'web']);
});

test('user can login with email', function () {
    $user = User::factory()->create([
        'email' => 'testuser@bizmate.local',
        'password' => bcrypt('password123'),
    ]);
    $user->assignRole('Admin Toko');

    $this->post('/login', [
        'email' => 'testuser@bizmate.local',
        'password' => 'password123',
    ])->assertRedirect('/admin');

    $this->assertAuthenticatedAs($user);
});

test('user can login with phone number', function () {
    $user = User::factory()->create([
        'phone_number' => '08123456789',
        'password' => bcrypt('password123'),
    ]);
    $user->assignRole('Admin Toko');

    $this->post('/login', [
        'email' => '08123456789',
        'password' => 'password123',
    ])->assertRedirect('/admin');

    $this->assertAuthenticatedAs($user);
});

test('user can login with normalized phone number 62 format', function () {
    $user = User::factory()->create([
        'phone_number' => '08129876543',
        'password' => bcrypt('password123'),
    ]);
    $user->assignRole('Admin Toko');

    $this->post('/login', [
        'email' => '628129876543',
        'password' => 'password123',
    ])->assertRedirect('/admin');

    $this->assertAuthenticatedAs($user);
});

test('register screen can be rendered', function () {
    $response = $this->get('/register');

    $response->assertStatus(200);
    $response->assertInertia(fn ($page) => $page->component('Auth/Register'));
});

test('user can register and is logged in immediately', function () {
    $response = $this->post('/register', [
        'name' => 'Budi Santoso',
        'email' => 'budi@example.com',
        'phone_number' => '081234567890',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ]);

    $response->assertRedirect('/');
    $this->assertAuthenticated();
    $user = auth()->user();
    expect($user->email)->toBe('budi@example.com')
        ->and($user->phone_number)->toBe('081234567890')
        ->and($user->hasRole('Customer'))->toBeTrue()
        ->and($user->email_verified_at)->not->toBeNull();
});

test('seller role redirects straight to /admin/dashboard on login', function () {
    $seller = User::factory()->create([
        'email' => 'seller@foodpick.com',
        'password' => bcrypt('password123'),
        'is_seller' => true,
    ]);
    $seller->assignRole('Seller');

    $this->post('/login', [
        'email' => 'seller@foodpick.com',
        'password' => 'password123',
    ])->assertRedirect('/admin/dashboard');

    $this->assertAuthenticatedAs($seller);
    expect($seller->fresh()->hasRole('Customer'))->toBeFalse();
});

test('regular customer still redirects to home on login', function () {
    $customer = User::factory()->create([
        'email' => 'customer@foodpick.com',
        'password' => bcrypt('password123'),
        'is_seller' => false,
    ]);
    $customer->assignRole('Customer');

    $this->post('/login', [
        'email' => 'customer@foodpick.com',
        'password' => 'password123',
    ])->assertRedirect('/');

    $this->assertAuthenticatedAs($customer);
});
