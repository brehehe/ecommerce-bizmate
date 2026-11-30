<?php

use App\Models\RestoProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('storefront root serves the single approved resto directly without redirecting', function () {
    config(['app.is_foodpick' => true]);

    $seller = User::factory()->create([
        'is_seller' => true,
        'is_active' => true,
        'store_slug' => 'ikan-goreng-nikmat-abadi',
    ]);

    RestoProfile::create([
        'user_id' => $seller->id,
        'resto_name' => 'Ikan Goreng Nikmat Abadi',
        'slug' => 'ikan-goreng-nikmat-abadi',
        'culinary_category' => 'Seafood & Ikan Bakar',
        'approval_status' => 'approved',
        'is_open_now' => true,
    ]);

    $response = $this->get(route('home'));

    $response->assertOk();
    $response->assertInertia(fn ($page) => $page->component('Storefront/SellerStore'));
});

test('storefront root serves home directory when multiple approved restos exist', function () {
    config(['app.is_foodpick' => true]);

    $seller1 = User::factory()->create(['is_seller' => true, 'is_active' => true]);
    RestoProfile::create([
        'user_id' => $seller1->id,
        'resto_name' => 'Resto Satu',
        'slug' => 'resto-satu',
        'culinary_category' => 'Aneka Nasi',
        'approval_status' => 'approved',
    ]);

    $seller2 = User::factory()->create(['is_seller' => true, 'is_active' => true]);
    RestoProfile::create([
        'user_id' => $seller2->id,
        'resto_name' => 'Resto Dua',
        'slug' => 'resto-dua',
        'culinary_category' => 'Minuman',
        'approval_status' => 'approved',
    ]);

    $response = $this->get(route('home'));

    $response->assertOk();
    $response->assertInertia(fn ($page) => $page->component('Storefront/Home'));
});
