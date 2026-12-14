<?php

use App\Models\DriverProfile;
use App\Models\PickupRequest;
use App\Models\User;
use App\Models\UserAddress;
use App\Models\WasteCategory;
use App\Models\WasteHub;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

function createPickupWorkflowUser(string $role, string $email): User
{
    return User::query()->create([
        'name' => ucfirst($role),
        'email' => $email,
        'password' => 'password',
        'role' => $role,
        'is_verified' => true,
    ]);
}

function createPickupWorkflowHub(User $manager, string $code, float $latitude, float $longitude, float $radius): WasteHub
{
    return WasteHub::query()->create([
        'manager_id' => $manager->id,
        'name' => 'Hub '.$code,
        'code' => $code,
        'address' => 'Alamat '.$code,
        'latitude' => $latitude,
        'longitude' => $longitude,
        'phone' => '081234567890',
        'service_radius_km' => $radius,
    ]);
}

it('selects the nearest hub and waits for hub receipt before adding inventory', function () {
    Storage::fake('public');
    $customer = createPickupWorkflowUser('customer', 'customer-pickup@example.test');
    $manager = createPickupWorkflowUser('admin_hub', 'manager-pickup@example.test');
    $driver = createPickupWorkflowUser('driver', 'driver-pickup@example.test');
    $nearestHub = createPickupWorkflowHub($manager, 'NEAR', -6.2, 106.8, 3);
    createPickupWorkflowHub($manager, 'FAR', -6.25, 106.8, 10);
    DriverProfile::query()->create([
        'user_id' => $driver->id,
        'waste_hub_id' => $nearestHub->id,
        'vehicle_type' => 'pickup',
        'plate_number' => 'B 1234 TEST',
        'max_load_kg' => 100,
        'license_number' => 'LIC-123',
        'is_online' => true,
    ]);
    $address = UserAddress::query()->create([
        'user_id' => $customer->id,
        'label' => 'Rumah',
        'recipient_name' => 'Customer',
        'recipient_phone' => '081234567890',
        'full_address' => 'Jalan Uji 1',
        'latitude' => -6.21,
        'longitude' => 106.81,
    ]);
    $category = WasteCategory::query()->create([
        'name' => 'Plastik',
        'slug' => 'plastik-pickup',
        'buy_price_per_kg' => 1500,
        'points_per_kg' => 10,
        'is_active' => true,
    ]);

    Sanctum::actingAs($customer);
    $this->postJson('/api/v1/pickup-requests', [
        'user_address_id' => $address->id,
        'scheduled_at' => now()->addDay()->toDateTimeString(),
        'items' => [[
            'waste_category_id' => $category->id,
            'estimated_weight' => 6,
        ]],
    ])->assertCreated()
        ->assertJsonPath('data.waste_hub_id', $nearestHub->id);

    $pickup = PickupRequest::query()->firstOrFail();
    expect($pickup->waste_hub_id)->toBe($nearestHub->id);

    Sanctum::actingAs($driver);
    $this->postJson("/api/v1/pickup-requests/{$pickup->id}/accept")
        ->assertOk()
        ->assertJsonPath('data.status', 'assigned');
    $this->patchJson("/api/v1/pickup-requests/{$pickup->id}", ['status' => 'on_the_way'])->assertOk();
    $this->patchJson("/api/v1/pickup-requests/{$pickup->id}", ['status' => 'weighing'])->assertOk();

    $item = $pickup->items()->firstOrFail();
    $this->patchJson("/api/v1/pickup-items/{$item->id}", ['actual_weight' => 5])
        ->assertOk()
        ->assertJsonPath('data.subtotal_points', 50)
        ->assertJsonPath('data.subtotal_price', '7500.00');
    $this->post("/api/v1/pickup-requests/{$pickup->id}/complete", [
        'photo_proof' => UploadedFile::fake()->create('proof.png', 10, 'image/png'),
    ], ['Accept' => 'application/json'])
        ->assertOk()
        ->assertJsonPath('data.status', 'completed');
    expect($nearestHub->inventories()->count())->toBe(0);

    $this->postJson("/api/v1/pickup-requests/{$pickup->id}/submit-to-hub")
        ->assertOk()
        ->assertJsonPath('data.deposit_status', 'submitted');

    Sanctum::actingAs($manager);
    $this->postJson("/api/v1/pickup-requests/{$pickup->id}/receive-at-hub", [
        'items' => [[
            'pickup_item_id' => $item->id,
            'received_weight' => 4.5,
        ]],
    ])->assertOk()
        ->assertJsonPath('data.pickup.deposit_status', 'received');

    expect((float) $nearestHub->inventories()->firstOrFail()->stock_weight_kg)->toBe(4.5);
    $this->postJson("/api/v1/pickup-requests/{$pickup->id}/receive-at-hub", [
        'items' => [[
            'pickup_item_id' => $item->id,
            'received_weight' => 4.5,
        ]],
    ])->assertConflict();
    expect((float) $nearestHub->inventories()->firstOrFail()->stock_weight_kg)->toBe(4.5);
});
