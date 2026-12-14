<?php

use App\Models\Kategori;
use App\Models\Produk;
use App\Models\User;
use App\Models\WasteHub;
use Laravel\Sanctum\Sanctum;

function createApiUser(string $role, string $email): User
{
    return User::query()->create([
        'name' => ucfirst($role),
        'email' => $email,
        'password' => 'password',
        'role' => $role,
        'is_verified' => true,
    ]);
}

function createApiHub(User $manager, string $code): WasteHub
{
    return WasteHub::query()->create([
        'manager_id' => $manager->id,
        'name' => 'Hub '.$code,
        'code' => $code,
        'address' => 'Alamat '.$code,
        'latitude' => -6.2,
        'longitude' => 106.8,
        'phone' => '081234567890',
    ]);
}

it('restricts hub product management to the admin hub assigned to that hub', function () {
    $adminHub = createApiUser('admin_hub', 'hub-admin@example.test');
    $otherAdminHub = createApiUser('admin_hub', 'other-hub-admin@example.test');
    $hub = createApiHub($adminHub, 'HUB-A');
    $otherHub = createApiHub($otherAdminHub, 'HUB-B');
    $category = Kategori::query()->create(['nama_kategori' => 'Plastik']);
    $otherProduct = Produk::query()->create([
        'kategori_id' => $category->id,
        'waste_hub_id' => $otherHub->id,
        'nama_produk' => 'Produk Hub B',
        'harga_per_kg' => 5000,
        'stok_kg' => 2.5,
    ]);

    Sanctum::actingAs($adminHub);

    $this->getJson('/api/v1/admin/hub-products')
        ->assertOk()
        ->assertJsonCount(0, 'data.data');

    $this->getJson('/api/v1/admin/hub-products/'.$otherProduct->id)
        ->assertForbidden();

    $this->postJson('/api/v1/admin/hub-products', [
        'kategori_id' => $category->id,
        'waste_hub_id' => $otherHub->id,
        'nama_produk' => 'Produk Tidak Sah',
        'harga_per_kg' => 5000,
        'stok_kg' => 1,
    ])->assertForbidden();

    $this->postJson('/api/v1/admin/hub-products', [
        'kategori_id' => $category->id,
        'waste_hub_id' => $hub->id,
        'nama_produk' => 'Produk Hub A',
        'harga_per_kg' => 5000,
        'stok_kg' => 1,
    ])->assertCreated();
});

it('limits legacy category management to superadmins', function () {
    $adminHub = createApiUser('admin_hub', 'hub-admin@example.test');

    Sanctum::actingAs($adminHub);
    $this->postJson('/api/v1/admin/legacy-categories', [
        'nama_kategori' => 'Plastik',
    ])->assertForbidden();

    $superadmin = createApiUser('superadmin', 'superadmin@example.test');
    Sanctum::actingAs($superadmin);
    $this->postJson('/api/v1/admin/legacy-categories', [
        'nama_kategori' => 'Plastik',
    ])->assertCreated();
});
