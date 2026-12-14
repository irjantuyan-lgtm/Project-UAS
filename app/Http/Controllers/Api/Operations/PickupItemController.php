<?php

namespace App\Http\Controllers\Api\Operations;

use App\Http\Controllers\Controller;
use App\Models\PickupItem;
use App\Models\PickupRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PickupItemController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = PickupItem::query()->with(['pickupRequest:id,order_code,customer_id,driver_id,status', 'wasteCategory:id,name']);

        if ($request->user()->role === 'customer') {
            $query->whereHas('pickupRequest', fn ($pickups) => $pickups->where('customer_id', $request->user()->id));
        } elseif ($request->user()->role === 'driver') {
            $query->whereHas('pickupRequest', fn ($pickups) => $pickups->where('driver_id', $request->user()->id));
        } elseif ($request->user()->role === 'admin_hub') {
            $hubIds = $request->user()->managedHubs()->select('id');
            $query->whereHas('pickupRequest', fn ($pickups) => $pickups->whereIn('waste_hub_id', $hubIds));
        } elseif ($request->user()->role !== 'superadmin') {
            abort(JsonResponse::HTTP_FORBIDDEN);
        }

        return response()->json(['data' => $query->latest()->paginate(20)]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'pickup_request_id' => ['required', 'integer', 'exists:pickup_requests,id'],
            'waste_category_id' => [
                'required',
                'integer',
                Rule::exists('waste_categories', 'id')->where('is_active', true),
            ],
            'estimated_weight' => ['required', 'numeric', 'gt:0', 'max:999999.99'],
        ]);

        $pickup = PickupRequest::query()->findOrFail($validated['pickup_request_id']);
        abort_unless(
            $request->user()->role === 'customer' &&
                $pickup->customer_id === $request->user()->id &&
                $pickup->status === 'pending',
            JsonResponse::HTTP_FORBIDDEN,
            'Item hanya dapat ditambahkan ke pesanan pending milik sendiri.',
        );

        $item = $pickup->items()->create($validated);

        return response()->json(['data' => $item->load('wasteCategory')], JsonResponse::HTTP_CREATED);
    }

    public function show(Request $request, PickupItem $pickupItem): JsonResponse
    {
        $this->authorizeItem($request, $pickupItem);

        return response()->json(['data' => $pickupItem->load('wasteCategory')]);
    }

    public function update(Request $request, PickupItem $pickupItem): JsonResponse
    {
        $this->authorizeItem($request, $pickupItem);
        $pickup = $pickupItem->pickupRequest;
        $role = $request->user()->role;

        if ($role === 'customer') {
            abort_unless($pickup->status === 'pending', JsonResponse::HTTP_CONFLICT);
            $validated = $request->validate([
                'estimated_weight' => ['sometimes', 'required', 'numeric', 'gt:0', 'max:999999.99'],
            ]);
        } elseif ($role === 'driver') {
            abort_unless($pickup->status === 'weighing', JsonResponse::HTTP_CONFLICT);
            $validated = $request->validate([
                'actual_weight' => ['sometimes', 'required', 'numeric', 'min:0', 'max:999999.99'],
                'quality_grade' => ['sometimes', Rule::in(['clean', 'mixed', 'wet'])],
            ]);
        } else {
            abort_unless(in_array($role, ['admin_hub', 'superadmin'], true), JsonResponse::HTTP_FORBIDDEN);
            abort_unless($pickup->status === 'weighing', JsonResponse::HTTP_CONFLICT);
            $validated = $request->validate([
                'estimated_weight' => ['sometimes', 'numeric', 'gt:0', 'max:999999.99'],
                'actual_weight' => ['sometimes', 'numeric', 'min:0', 'max:999999.99'],
                'quality_grade' => ['sometimes', Rule::in(['clean', 'mixed', 'wet'])],
            ]);
        }

        abort_if($validated === [], JsonResponse::HTTP_UNPROCESSABLE_ENTITY, 'Sertakan perubahan item yang valid.');

        if (array_key_exists('actual_weight', $validated)) {
            $category = $pickupItem->wasteCategory;
            $weight = (float) $validated['actual_weight'];
            $validated['weighed_at'] = now();
            $validated['subtotal_points'] = (int) floor($weight * $category->points_per_kg);
            $validated['subtotal_price'] = round($weight * (float) $category->buy_price_per_kg, 2);
        }

        $pickupItem->update($validated);

        return response()->json(['data' => $pickupItem->fresh()->load('wasteCategory')]);
    }

    public function destroy(Request $request, PickupItem $pickupItem): JsonResponse
    {
        $this->authorizeItem($request, $pickupItem);
        abort_unless(
            in_array($request->user()->role, ['superadmin', 'customer'], true) &&
                $pickupItem->pickupRequest->status === 'pending' &&
                ($request->user()->role === 'superadmin' || $pickupItem->pickupRequest->customer_id === $request->user()->id),
            JsonResponse::HTTP_FORBIDDEN,
        );

        $pickupItem->delete();

        return response()->json(status: JsonResponse::HTTP_NO_CONTENT);
    }

    private function authorizeItem(Request $request, PickupItem $item): void
    {
        $pickup = $item->pickupRequest;
        $user = $request->user();
        $allowed = match ($user->role) {
            'superadmin' => true,
            'admin_hub' => $user->managedHubs()->whereKey($pickup->waste_hub_id)->exists(),
            'driver' => $pickup->driver_id === $user->id,
            default => $pickup->customer_id === $user->id,
        };

        abort_unless($allowed, JsonResponse::HTTP_FORBIDDEN);
    }
}
