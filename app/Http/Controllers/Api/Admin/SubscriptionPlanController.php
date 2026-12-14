<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\SubscriptionPlan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SubscriptionPlanController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'data' => SubscriptionPlan::query()->where('is_active', true)->orderBy('price')->paginate(20),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:subscription_plans,name'],
            'description' => ['nullable', 'string'],
            'price' => ['required', 'numeric', 'gt:0'],
            'billing_period' => ['required', Rule::in(['monthly', 'yearly'])],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $plan = SubscriptionPlan::query()->create($validated);

        return response()->json(['data' => $plan], JsonResponse::HTTP_CREATED);
    }

    public function show(SubscriptionPlan $subscriptionPlan): JsonResponse
    {
        abort_unless($subscriptionPlan->is_active || request()->user()?->role === 'superadmin', JsonResponse::HTTP_NOT_FOUND);

        return response()->json(['data' => $subscriptionPlan]);
    }

    public function update(Request $request, SubscriptionPlan $subscriptionPlan): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:100', Rule::unique('subscription_plans', 'name')->ignore($subscriptionPlan->id)],
            'description' => ['sometimes', 'nullable', 'string'],
            'price' => ['sometimes', 'required', 'numeric', 'gt:0'],
            'billing_period' => ['sometimes', 'required', Rule::in(['monthly', 'yearly'])],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $subscriptionPlan->update($validated);

        return response()->json(['data' => $subscriptionPlan->fresh()]);
    }

    public function destroy(SubscriptionPlan $subscriptionPlan): JsonResponse
    {
        abort_if(
            $subscriptionPlan->subscriptions()->exists(),
            JsonResponse::HTTP_CONFLICT,
            'Paket yang pernah dipakai pelanggan tidak dapat dihapus. Nonaktifkan paket sebagai gantinya.',
        );

        $subscriptionPlan->delete();

        return response()->json(status: JsonResponse::HTTP_NO_CONTENT);
    }
}
