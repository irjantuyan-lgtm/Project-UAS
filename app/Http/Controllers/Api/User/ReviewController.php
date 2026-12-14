<?php

namespace App\Http\Controllers\Api\User;

use App\Http\Controllers\Controller;
use App\Models\DriverProfile;
use App\Models\PickupRequest;
use App\Models\Review;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReviewController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Review::query()->with(['customer:id,name', 'driver:id,name', 'pickupRequest:id,order_code']);

        if ($request->user()->role === 'customer') {
            $query->where('customer_id', $request->user()->id);
        } elseif ($request->user()->role === 'driver') {
            $query->where('driver_id', $request->user()->id);
        } elseif (! in_array($request->user()->role, ['admin_hub', 'superadmin'], true)) {
            abort(JsonResponse::HTTP_FORBIDDEN);
        } elseif ($request->user()->role === 'admin_hub') {
            $query->whereHas('pickupRequest', fn ($pickups) => $pickups->whereIn(
                'waste_hub_id',
                $request->user()->managedHubs()->select('id'),
            ));
        }

        return response()->json(['data' => $query->latest()->paginate(20)]);
    }

    public function store(Request $request): JsonResponse
    {
        abort_unless($request->user()->role === 'customer', JsonResponse::HTTP_FORBIDDEN);

        $validated = $request->validate([
            'pickup_request_id' => ['required', 'integer', 'exists:pickup_requests,id', 'unique:reviews,pickup_request_id'],
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string'],
        ]);

        $pickup = PickupRequest::query()->findOrFail($validated['pickup_request_id']);
        abort_unless(
            $pickup->customer_id === $request->user()->id &&
                $pickup->status === 'completed' &&
                $pickup->driver_id !== null,
            JsonResponse::HTTP_FORBIDDEN,
            'Ulasan hanya dapat diberikan pada penjemputan selesai milik sendiri.',
        );

        $review = DB::transaction(function () use ($validated, $request, $pickup) {
            $driverProfile = DriverProfile::query()
                ->where('user_id', $pickup->driver_id)
                ->lockForUpdate()
                ->first();

            $review = Review::query()->create([
                ...$validated,
                'customer_id' => $request->user()->id,
                'driver_id' => $pickup->driver_id,
            ]);

            if ($driverProfile) {
                $driverProfile->update([
                    'rating_avg' => round((float) Review::query()
                        ->where('driver_id', $pickup->driver_id)
                        ->avg('rating'), 2),
                ]);
            }

            return $review;
        });

        return response()->json(['data' => $review->load(['customer:id,name', 'driver:id,name'])], JsonResponse::HTTP_CREATED);
    }

    public function show(Request $request, Review $review): JsonResponse
    {
        $user = $request->user();
        $allowed = $user->role === 'superadmin'
            || $review->customer_id === $user->id
            || $review->driver_id === $user->id;

        if ($user->role === 'admin_hub') {
            $allowed = $user->managedHubs()->whereHas(
                'pickupRequests',
                fn ($pickups) => $pickups->whereKey($review->pickup_request_id),
            )->exists();
        }

        abort_unless($allowed, JsonResponse::HTTP_FORBIDDEN);

        return response()->json(['data' => $review->load(['customer:id,name', 'driver:id,name', 'pickupRequest:id,order_code'])]);
    }
}
