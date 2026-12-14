<?php

namespace App\Http\Controllers\Api\Operations;

use App\Http\Controllers\Controller;
use App\Models\DriverProfile;
use App\Models\HubInventory;
use App\Models\PickupRequest;
use App\Models\PointTransaction;
use App\Models\User;
use App\Models\WasteHub;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Throwable;

class PickupRequestController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = PickupRequest::query()
            ->with(['items.wasteCategory:id,name', 'customer:id,name', 'driver:id,name', 'wasteHub:id,name,code'])
            ->latest();

        match ($request->user()->role) {
            'superadmin' => null,
            'admin_hub' => $query->whereIn('waste_hub_id', $request->user()->managedHubs()->select('id')),
            'driver' => $this->scopeDriverPickups($query, $request),
            default => $query->where('customer_id', $request->user()->id),
        };

        return response()->json(['data' => $query->paginate(20)]);
    }

    public function store(Request $request): JsonResponse
    {
        abort_unless($request->user()->role === 'customer', JsonResponse::HTTP_FORBIDDEN);

        $validated = $request->validate([
            'user_address_id' => [
                'required',
                'integer',
                Rule::exists('user_addresses', 'id')->where('user_id', $request->user()->id),
            ],
            'waste_hub_id' => ['prohibited'],
            'scheduled_at' => ['required', 'date', 'after:now'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.waste_category_id' => [
                'required',
                'integer',
                Rule::exists('waste_categories', 'id')->where('is_active', true),
            ],
            'items.*.estimated_weight' => ['required', 'numeric', 'gt:0', 'max:999999.99'],
        ]);

        $pickup = DB::transaction(function () use ($request, $validated) {
            $address = $request->user()->addresses()->findOrFail($validated['user_address_id']);
            $hub = $this->nearestServingHub((float) $address->latitude, (float) $address->longitude);
            $orderCode = 'ECO-'.now()->format('Ymd').'-'.Str::upper(Str::random(8));

            $pickup = PickupRequest::query()->create([
                'order_code' => $orderCode,
                'customer_id' => $request->user()->id,
                'waste_hub_id' => $hub->id,
                'user_address_id' => $address->id,
                'pickup_address' => $address->full_address,
                'latitude' => $address->latitude,
                'longitude' => $address->longitude,
                'scheduled_at' => $validated['scheduled_at'],
            ]);

            $pickup->items()->createMany($validated['items']);

            return $pickup;
        });

        return response()->json([
            'data' => $pickup->load(['items.wasteCategory', 'wasteHub:id,name,code']),
        ], JsonResponse::HTTP_CREATED);
    }

    public function show(Request $request, PickupRequest $pickupRequest): JsonResponse
    {
        $this->authorizePickup($request, $pickupRequest);

        return response()->json([
            'data' => $pickupRequest->load([
                'items.wasteCategory',
                'customer:id,name',
                'driver:id,name',
                'driver.driverProfile:id,user_id,waste_hub_id,vehicle_type,plate_number,current_latitude,current_longitude,rating_avg',
                'wasteHub:id,name,code',
                'hubReceiver:id,name',
            ]),
        ]);
    }

    public function update(Request $request, PickupRequest $pickupRequest): JsonResponse
    {
        $this->authorizePickup($request, $pickupRequest);
        $role = $request->user()->role;

        if ($role === 'customer') {
            abort_unless(
                $pickupRequest->status === 'pending' &&
                    $request->input('status') === 'cancelled' &&
                    $pickupRequest->customer_id === $request->user()->id,
                JsonResponse::HTTP_FORBIDDEN,
                'Pelanggan hanya dapat membatalkan pesanan yang masih pending.',
            );

            $pickupRequest->update(['status' => 'cancelled']);
        } elseif ($role === 'driver') {
            $validated = $request->validate([
                'status' => ['required', Rule::in(['on_the_way', 'weighing'])],
            ]);

            $allowedNextStatus = [
                'assigned' => 'on_the_way',
                'on_the_way' => 'weighing',
            ][$pickupRequest->status] ?? null;

            abort_unless(
                $pickupRequest->driver_id === $request->user()->id &&
                    $validated['status'] === $allowedNextStatus,
                JsonResponse::HTTP_CONFLICT,
                'Status penjemputan tidak dapat diubah ke tahap tersebut.',
            );

            $pickupRequest->update(['status' => $validated['status']]);
        } else {
            abort_unless(in_array($role, ['admin_hub', 'superadmin'], true), JsonResponse::HTTP_FORBIDDEN);
            abort_unless(
                in_array($pickupRequest->status, ['pending', 'assigned'], true),
                JsonResponse::HTTP_CONFLICT,
                'Pesanan yang sudah berjalan tidak dapat ditugaskan ulang atau dibatalkan.',
            );

            $validated = $request->validate([
                'driver_id' => ['sometimes', 'required', 'integer', Rule::exists('users', 'id')->where('role', 'driver')],
                'status' => ['sometimes', Rule::in(['assigned', 'cancelled'])],
            ]);
            abort_if($validated === [], JsonResponse::HTTP_UNPROCESSABLE_ENTITY, 'Sertakan driver_id atau status.');

            if (isset($validated['driver_id'])) {
                $driverProfile = $validated['driver_id']
                    ? DriverProfile::query()->where('user_id', $validated['driver_id'])->first()
                    : null;

                abort_if($validated['driver_id'] && ! $driverProfile, JsonResponse::HTTP_UNPROCESSABLE_ENTITY, 'Driver belum memiliki profil armada.');
                abort_if(
                    $driverProfile && (! $driverProfile->is_online || ! $driverProfile->user->is_verified),
                    JsonResponse::HTTP_UNPROCESSABLE_ENTITY,
                    'Driver harus terverifikasi dan sedang online.',
                );
                abort_if(
                    $driverProfile && $driverProfile->waste_hub_id !== $pickupRequest->waste_hub_id,
                    JsonResponse::HTTP_UNPROCESSABLE_ENTITY,
                    'Driver harus bertugas di hub tujuan pesanan.',
                );
            }

            if ($role === 'admin_hub') {
                abort_unless(
                    $request->user()->managedHubs()->whereKey($pickupRequest->waste_hub_id)->exists(),
                    JsonResponse::HTTP_FORBIDDEN,
                );
            }

            if (isset($validated['driver_id'])) {
                $validated['status'] = 'assigned';
            }

            abort_if(
                ($validated['status'] ?? null) === 'assigned' &&
                    ! isset($validated['driver_id']) &&
                    $pickupRequest->driver_id === null,
                JsonResponse::HTTP_UNPROCESSABLE_ENTITY,
                'Pilih driver sebelum mengubah status menjadi assigned.',
            );

            $pickupRequest->update($validated);
        }

        return response()->json(['data' => $pickupRequest->fresh()->load(['items.wasteCategory', 'driver:id,name'])]);
    }

    public function accept(Request $request, PickupRequest $pickupRequest): JsonResponse
    {
        abort_unless($request->user()->role === 'driver', JsonResponse::HTTP_FORBIDDEN);
        abort_unless($request->user()->is_verified, JsonResponse::HTTP_FORBIDDEN, 'Akun driver belum diverifikasi.');

        $accepted = DB::transaction(function () use ($request, $pickupRequest) {
            $profile = DriverProfile::query()
                ->where('user_id', $request->user()->id)
                ->lockForUpdate()
                ->firstOrFail();
            abort_unless($profile->is_online, JsonResponse::HTTP_FORBIDDEN, 'Aktifkan status online sebelum menerima tugas.');

            $pickup = PickupRequest::query()->lockForUpdate()->findOrFail($pickupRequest->id);
            abort_unless($pickup->status === 'pending', JsonResponse::HTTP_CONFLICT, 'Order sudah diterima atau tidak tersedia.');
            abort_unless($pickup->waste_hub_id === $profile->waste_hub_id, JsonResponse::HTTP_FORBIDDEN, 'Order bukan dari hub Anda.');

            $estimatedWeight = (float) $pickup->items()->sum('estimated_weight');
            $currentLoad = (float) DB::table('pickup_items')
                ->join('pickup_requests', 'pickup_requests.id', '=', 'pickup_items.pickup_request_id')
                ->where('pickup_requests.driver_id', $request->user()->id)
                ->where(function ($query) {
                    $query->whereIn('pickup_requests.status', ['assigned', 'on_the_way', 'weighing'])
                        ->orWhere(fn ($completed) => $completed
                            ->where('pickup_requests.status', 'completed')
                            ->where('pickup_requests.deposit_status', 'pending'));
                })
                ->selectRaw('COALESCE(SUM(CASE WHEN pickup_requests.status = ? THEN pickup_items.actual_weight ELSE pickup_items.estimated_weight END), 0) as total', ['completed'])
                ->value('total');

            abort_if(
                $currentLoad + $estimatedWeight > (float) $profile->max_load_kg,
                JsonResponse::HTTP_UNPROCESSABLE_ENTITY,
                'Estimasi muatan melebihi kapasitas kendaraan.',
            );

            $pickup->update([
                'driver_id' => $request->user()->id,
                'status' => 'assigned',
            ]);

            return $pickup->fresh()->load(['items.wasteCategory', 'wasteHub:id,name,code']);
        });

        return response()->json(['data' => $accepted]);
    }

    public function complete(Request $request, PickupRequest $pickupRequest): JsonResponse
    {
        abort_unless($request->user()->role === 'driver', JsonResponse::HTTP_FORBIDDEN);
        abort_unless(
            $pickupRequest->driver_id === $request->user()->id && $pickupRequest->status === 'weighing',
            JsonResponse::HTTP_CONFLICT,
            'Order harus ditugaskan kepada Anda dan berstatus weighing.',
        );
        $validated = $request->validate([
            'photo_proof' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);
        $photoPath = $validated['photo_proof']->storePublicly('pickup-proofs', 'public');
        abort_unless($photoPath, JsonResponse::HTTP_INTERNAL_SERVER_ERROR, 'Foto bukti gagal disimpan.');

        try {
            $result = DB::transaction(function () use ($request, $pickupRequest, $photoPath) {
                $pickup = PickupRequest::query()->lockForUpdate()->findOrFail($pickupRequest->id);

                abort_unless(
                    $pickup->driver_id === $request->user()->id && $pickup->status === 'weighing',
                    JsonResponse::HTTP_CONFLICT,
                    'Pesanan harus ditugaskan kepada Anda dan berstatus weighing.',
                );

                $items = $pickup->items()->with('wasteCategory')->lockForUpdate()->get();
                abort_if($items->isEmpty(), JsonResponse::HTTP_UNPROCESSABLE_ENTITY, 'Pesanan belum memiliki item sampah.');
                abort_if(
                    $items->contains(fn ($item) => $item->weighed_at === null),
                    JsonResponse::HTTP_UNPROCESSABLE_ENTITY,
                    'Timbang dan isi seluruh item sebelum menyelesaikan penjemputan.',
                );

                $totalWeight = 0.0;
                $totalPoints = 0;
                $totalPrice = 0.0;

                foreach ($items as $item) {
                    $weight = (float) $item->actual_weight;
                    $totalWeight = round($totalWeight + $weight, 2);
                    $totalPoints += (int) $item->subtotal_points;
                    $totalPrice = round($totalPrice + (float) $item->subtotal_price, 2);
                }

                abort_if($totalWeight <= 0, JsonResponse::HTTP_UNPROCESSABLE_ENTITY, 'Total berat aktual harus lebih dari 0 kg.');

                $customer = User::query()->lockForUpdate()->findOrFail($pickup->customer_id);
                $newBalance = $customer->points_balance + $totalPoints;

                $customer->update(['points_balance' => $newBalance]);

                if ($totalPoints > 0) {
                    PointTransaction::query()->create([
                        'user_id' => $customer->id,
                        'pickup_request_id' => $pickup->id,
                        'type' => 'earn',
                        'amount' => $totalPoints,
                        'balance_after' => $newBalance,
                        'description' => 'Poin dari penjemputan '.$pickup->order_code,
                    ]);
                }

                $pickup->update([
                    'status' => 'completed',
                    'photo_proof' => $photoPath,
                    'total_weight' => $totalWeight,
                    'total_points' => $totalPoints,
                    'total_price' => $totalPrice,
                    'completed_at' => now(),
                ]);

                return $pickup->fresh()->load(['items.wasteCategory', 'customer:id,name', 'driver:id,name']);
            });
        } catch (Throwable $exception) {
            Storage::disk('public')->delete($photoPath);

            throw $exception;
        }

        return response()->json(['data' => $result]);
    }

    public function submitToHub(Request $request, PickupRequest $pickupRequest): JsonResponse
    {
        abort_unless($request->user()->role === 'driver', JsonResponse::HTTP_FORBIDDEN);

        $pickup = DB::transaction(function () use ($request, $pickupRequest) {
            $pickup = PickupRequest::query()->lockForUpdate()->findOrFail($pickupRequest->id);
            $profile = $request->user()->driverProfile;

            abort_unless(
                $profile
                    && $pickup->driver_id === $request->user()->id
                    && $pickup->status === 'completed'
                    && $pickup->deposit_status === 'pending'
                    && $pickup->waste_hub_id === $profile->waste_hub_id,
                JsonResponse::HTTP_CONFLICT,
                'Order ini belum dapat diserahkan ke hub.',
            );

            $pickup->update([
                'deposit_status' => 'submitted',
                'submitted_to_hub_at' => now(),
            ]);

            return $pickup->fresh()->load(['items.wasteCategory', 'wasteHub:id,name,code']);
        });

        return response()->json(['data' => $pickup]);
    }

    public function receiveAtHub(Request $request, PickupRequest $pickupRequest): JsonResponse
    {
        abort_unless(in_array($request->user()->role, ['admin_hub', 'superadmin'], true), JsonResponse::HTTP_FORBIDDEN);

        $validated = $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.pickup_item_id' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('pickup_items', 'id')->where('pickup_request_id', $pickupRequest->id),
            ],
            'items.*.received_weight' => ['required', 'numeric', 'min:0', 'max:999999.99'],
            'items.*.receipt_note' => ['nullable', 'string', 'max:500'],
        ]);

        $result = DB::transaction(function () use ($request, $pickupRequest, $validated) {
            $pickup = PickupRequest::query()->lockForUpdate()->findOrFail($pickupRequest->id);
            abort_unless(
                $pickup->deposit_status === 'submitted' && $pickup->status === 'completed',
                JsonResponse::HTTP_CONFLICT,
                'Order belum diserahkan driver atau sudah diterima hub.',
            );
            abort_unless(
                $request->user()->role === 'superadmin'
                    || $request->user()->managedHubs()->whereKey($pickup->waste_hub_id)->exists(),
                JsonResponse::HTTP_FORBIDDEN,
                'Order ini bukan milik hub yang Anda kelola.',
            );

            $items = $pickup->items()->lockForUpdate()->get();
            $receivedItems = collect($validated['items'])->keyBy('pickup_item_id');
            abort_unless(
                $items->count() === $receivedItems->count()
                    && $items->every(fn ($item) => $receivedItems->has($item->id)),
                JsonResponse::HTTP_UNPROCESSABLE_ENTITY,
                'Sertakan berat penerimaan untuk setiap item pesanan.',
            );

            $inventoryByCategory = [];
            foreach ($items as $item) {
                $received = $receivedItems->get($item->id);
                $weight = (float) $received['received_weight'];
                $item->update([
                    'received_weight' => $weight,
                    'receipt_note' => $received['receipt_note'] ?? null,
                ]);
                $inventoryByCategory[$item->waste_category_id] = ($inventoryByCategory[$item->waste_category_id] ?? 0) + $weight;
            }

            foreach ($inventoryByCategory as $categoryId => $weight) {
                $inventory = HubInventory::query()->firstOrCreate(
                    ['waste_hub_id' => $pickup->waste_hub_id, 'waste_category_id' => $categoryId],
                    ['stock_weight_kg' => 0],
                );
                $inventory = HubInventory::query()->lockForUpdate()->findOrFail($inventory->id);
                $inventory->increment('stock_weight_kg', $weight);
                $inventory->update(['last_restocked_at' => now()]);
            }

            $pickup->update([
                'deposit_status' => 'received',
                'hub_received_at' => now(),
                'hub_received_by' => $request->user()->id,
            ]);

            $stockWeight = (float) HubInventory::query()
                ->where('waste_hub_id', $pickup->waste_hub_id)
                ->sum('stock_weight_kg');
            $hub = $pickup->wasteHub;
            $capacityPercent = (float) $hub->capacity_kg > 0
                ? round($stockWeight / (float) $hub->capacity_kg * 100, 2)
                : null;

            return [
                'pickup' => $pickup->fresh()->load(['items.wasteCategory', 'wasteHub:id,name,code', 'hubReceiver:id,name']),
                'capacity_utilization_percent' => $capacityPercent,
                'capacity_exceeded' => $capacityPercent !== null && $capacityPercent > 100,
            ];
        });

        return response()->json(['data' => $result]);
    }

    private function authorizePickup(Request $request, PickupRequest $pickup): void
    {
        $user = $request->user();
        $driverCanViewAvailablePickup = $user->role === 'driver'
            && $user->is_verified
            && $user->driverProfile?->is_online
            && $pickup->status === 'pending'
            && $pickup->waste_hub_id === $user->driverProfile->waste_hub_id;
        $allowed = match ($user->role) {
            'superadmin' => true,
            'admin_hub' => $user->managedHubs()->whereKey($pickup->waste_hub_id)->exists(),
            'driver' => $pickup->driver_id === $user->id || $driverCanViewAvailablePickup,
            default => $pickup->customer_id === $user->id,
        };

        abort_unless($allowed, JsonResponse::HTTP_FORBIDDEN, 'Penjemputan ini bukan milik atau tugas akun Anda.');
    }

    private function scopeDriverPickups(Builder $query, Request $request): Builder
    {
        $profile = $request->user()->driverProfile;

        $query->where(function ($pickups) use ($request, $profile) {
            $pickups->where('driver_id', $request->user()->id);

            if ($profile && $profile->is_online && $request->user()->is_verified) {
                $pickups->orWhere(fn ($available) => $available
                    ->whereNull('driver_id')
                    ->where('status', 'pending')
                    ->where('waste_hub_id', $profile->waste_hub_id));
            }
        });

        return $query;
    }

    private function nearestServingHub(float $latitude, float $longitude): WasteHub
    {
        $nearestHub = null;
        $nearestDistance = INF;
        $addressLatitude = deg2rad($latitude);
        $addressLongitude = deg2rad($longitude);

        foreach (WasteHub::query()->where('is_active', true)->get() as $hub) {
            $hubLatitude = deg2rad((float) $hub->latitude);
            $hubLongitude = deg2rad((float) $hub->longitude);

            $latitudeDelta = $addressLatitude - $hubLatitude;
            $longitudeDelta = $addressLongitude - $hubLongitude;
            $distance = 6371 * 2 * asin(sqrt(
                sin($latitudeDelta / 2) ** 2
                    + cos($hubLatitude) * cos($addressLatitude) * sin($longitudeDelta / 2) ** 2,
            ));

            if ($distance <= (float) $hub->service_radius_km && $distance < $nearestDistance) {
                $nearestHub = $hub;
                $nearestDistance = $distance;
            }
        }

        abort_if(
            $nearestHub === null,
            JsonResponse::HTTP_UNPROCESSABLE_ENTITY,
            'Lokasi berada di luar jangkauan Waste Hub aktif.',
        );

        return $nearestHub;
    }
}
