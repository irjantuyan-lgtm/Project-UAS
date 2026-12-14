<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\WasteCategory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class WasteCategoryController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'data' => WasteCategory::query()->where('is_active', true)->orderBy('name')->paginate(20),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'slug' => ['nullable', 'string', 'max:120', 'unique:waste_categories,slug'],
            'description' => ['nullable', 'string'],
            'buy_price_per_kg' => ['sometimes', 'numeric', 'min:0'],
            'sell_price_per_kg' => ['sometimes', 'numeric', 'min:0'],
            'points_per_kg' => ['sometimes', 'integer', 'min:0'],
            'icon_url' => ['nullable', 'string', 'max:255'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $validated['slug'] ??= Str::slug($validated['name']);
        abort_if(WasteCategory::query()->where('slug', $validated['slug'])->exists(), JsonResponse::HTTP_UNPROCESSABLE_ENTITY, 'Slug kategori sudah digunakan.');

        $category = WasteCategory::query()->create($validated);

        return response()->json(['data' => $category], JsonResponse::HTTP_CREATED);
    }

    public function show(WasteCategory $wasteCategory): JsonResponse
    {
        abort_unless($wasteCategory->is_active || request()->user()?->role === 'superadmin', JsonResponse::HTTP_NOT_FOUND);

        return response()->json(['data' => $wasteCategory]);
    }

    public function update(Request $request, WasteCategory $wasteCategory): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:100'],
            'slug' => ['sometimes', 'required', 'string', 'max:120', Rule::unique('waste_categories', 'slug')->ignore($wasteCategory->id)],
            'description' => ['sometimes', 'nullable', 'string'],
            'buy_price_per_kg' => ['sometimes', 'numeric', 'min:0'],
            'sell_price_per_kg' => ['sometimes', 'numeric', 'min:0'],
            'points_per_kg' => ['sometimes', 'integer', 'min:0'],
            'icon_url' => ['sometimes', 'nullable', 'string', 'max:255'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $wasteCategory->update($validated);

        return response()->json(['data' => $wasteCategory->fresh()]);
    }

    public function destroy(WasteCategory $wasteCategory): JsonResponse
    {
        abort_if(
            $wasteCategory->pickupItems()->exists()
                || $wasteCategory->inventories()->exists()
                || $wasteCategory->sales()->exists(),
            JsonResponse::HTTP_CONFLICT,
            'Kategori yang sudah digunakan pada operasional tidak dapat dihapus.',
        );
        $wasteCategory->delete();

        return response()->json(status: JsonResponse::HTTP_NO_CONTENT);
    }
}
