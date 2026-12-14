<?php

namespace App\Http\Controllers\Api\User;

use App\Http\Controllers\Controller;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

class SubscriptionController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Subscription::query()->with(['plan:id,name,billing_period', 'userAddress:id,label,full_address']);

        if ($request->user()->role !== 'superadmin') {
            $query->where('user_id', $request->user()->id);
        } elseif ($request->filled('user_id')) {
            $query->where('user_id', $request->integer('user_id'));
        }

        return response()->json(['data' => $query->latest()->paginate(20)]);
    }

    public function store(Request $request): JsonResponse
    {
        abort_unless($request->user()->role === 'customer', JsonResponse::HTTP_FORBIDDEN);

        $validated = $request->validate([
            'subscription_plan_id' => ['required', 'integer', Rule::exists('subscription_plans', 'id')->where('is_active', true)],
            'user_address_id' => [
                'required',
                'integer',
                Rule::exists('user_addresses', 'id')->where('user_id', $request->user()->id),
            ],
            'frequency' => ['required', Rule::in(['daily', 'three_times_weekly', 'weekly'])],
            'pickup_days' => ['nullable', 'array'],
            'pickup_days.*' => ['string', Rule::in(['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'])],
            'start_date' => ['sometimes', 'date', 'after_or_equal:today'],
        ]);

        $plan = SubscriptionPlan::query()->where('is_active', true)->findOrFail($validated['subscription_plan_id']);
        $startDate = Carbon::parse($validated['start_date'] ?? today());
        $endDate = $plan->billing_period === 'yearly'
            ? $startDate->copy()->addYearNoOverflow()->subDay()
            : $startDate->copy()->addMonthNoOverflow()->subDay();

        $subscription = Subscription::query()->create([
            'user_id' => $request->user()->id,
            'subscription_plan_id' => $plan->id,
            'user_address_id' => $validated['user_address_id'],
            'plan_name' => $plan->name,
            'frequency' => $validated['frequency'],
            'pickup_days' => $validated['pickup_days'] ?? null,
            'price' => $plan->price,
            'start_date' => $startDate->toDateString(),
            'end_date' => $endDate->toDateString(),
            'status' => 'pending',
        ]);

        return response()->json([
            'data' => $subscription->load(['plan:id,name,billing_period', 'userAddress:id,label,full_address']),
        ], JsonResponse::HTTP_CREATED);
    }

    public function show(Request $request, Subscription $subscription): JsonResponse
    {
        $this->authorizeSubscription($request, $subscription);

        return response()->json([
            'data' => $subscription->load(['plan', 'userAddress', 'payments']),
        ]);
    }

    public function update(Request $request, Subscription $subscription): JsonResponse
    {
        $this->authorizeSubscription($request, $subscription);

        if ($request->user()->role === 'superadmin') {
            $validated = $request->validate([
                'status' => ['sometimes', Rule::in(['pending', 'active', 'expired', 'cancelled'])],
            ]);
        } else {
            abort_unless($subscription->status === 'pending', JsonResponse::HTTP_CONFLICT, 'Langganan hanya dapat diubah saat pending.');
            $validated = $request->validate([
                'user_address_id' => [
                    'sometimes',
                    'required',
                    'integer',
                    Rule::exists('user_addresses', 'id')->where('user_id', $request->user()->id),
                ],
                'frequency' => ['sometimes', Rule::in(['daily', 'three_times_weekly', 'weekly'])],
                'pickup_days' => ['sometimes', 'nullable', 'array'],
                'pickup_days.*' => ['string', Rule::in(['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'])],
                'status' => ['sometimes', Rule::in(['cancelled'])],
            ]);
        }

        $subscription->update($validated);

        return response()->json(['data' => $subscription->fresh()->load(['plan', 'userAddress'])]);
    }

    public function destroy(Request $request, Subscription $subscription): JsonResponse
    {
        $this->authorizeSubscription($request, $subscription);
        abort_if(
            $subscription->payments()->exists(),
            JsonResponse::HTTP_CONFLICT,
            'Langganan dengan riwayat pembayaran tidak dapat dihapus.',
        );
        abort_unless(
            $request->user()->role === 'superadmin' || $subscription->status === 'pending',
            JsonResponse::HTTP_CONFLICT,
            'Langganan yang sudah aktif tidak dapat dihapus.',
        );

        $subscription->delete();

        return response()->json(status: JsonResponse::HTTP_NO_CONTENT);
    }

    private function authorizeSubscription(Request $request, Subscription $subscription): void
    {
        abort_unless(
            $request->user()->role === 'superadmin' ||
                $subscription->user_id === $request->user()->id,
            JsonResponse::HTTP_FORBIDDEN,
            'Langganan ini bukan milik akun Anda.',
        );
    }
}
