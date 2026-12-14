<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\HubInventory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class HubInventoryController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = HubInventory::query()->with(['wasteHub:id,name,code', 'wasteCategory:id,name,slug']);

        if ($request->user()->role === 'admin_hub') {
            $query->whereIn('waste_hub_id', $request->user()->managedHubs()->select('id'));
        } else {
            abort_unless($request->user()->role === 'superadmin', JsonResponse::HTTP_FORBIDDEN);
        }

        return response()->json(['data' => $query->orderBy('waste_hub_id')->paginate(20)]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'waste_hub_id' => ['required', 'integer', 'exists:waste_hubs,id'],
            'waste_category_id' => ['required', 'integer', 'exists:waste_categories,id'],
            'stock_weight_kg' => ['required', 'numeric', 'min:0'],
        ]);
        $this->authorizeHub($request, (int) $validated['waste_hub_id']);

        $duplicate = HubInventory::query()
            ->where('waste_hub_id', $validated['waste_hub_id'])
            ->where('waste_category_id', $validated['waste_category_id'])
            ->exists();
        abort_if($duplicate, JsonResponse::HTTP_CONFLICT, 'Stok untuk kategori dan hub tersebut sudah ada; gunakan endpoint update.');

        $inventory = HubInventory::query()->create([
            ...$validated,
            'last_restocked_at' => $validated['stock_weight_kg'] > 0 ? now() : null,
        ]);

        return response()->json(['data' => $inventory->load(['wasteHub:id,name,code', 'wasteCategory:id,name,slug'])], JsonResponse::HTTP_CREATED);
    }

    public function show(Request $request, HubInventory $hubInventory): JsonResponse
    {
        $this->authorizeHub($request, $hubInventory->waste_hub_id);

        return response()->json(['data' => $hubInventory->load(['wasteHub:id,name,code', 'wasteCategory:id,name,slug'])]);
    }

    public function update(Request $request, HubInventory $hubInventory): JsonResponse
    {
        $this->authorizeHub($request, $hubInventory->waste_hub_id);
        $validated = $request->validate([
            'stock_weight_kg' => ['required', 'numeric', 'min:0'],
        ]);

        $hubInventory->update([
            'stock_weight_kg' => $validated['stock_weight_kg'],
            'last_restocked_at' => (float) $validated['stock_weight_kg'] > (float) $hubInventory->stock_weight_kg
                ? now()
                : $hubInventory->last_restocked_at,
        ]);

        return response()->json(['data' => $hubInventory->fresh()->load(['wasteHub:id,name,code', 'wasteCategory:id,name,slug'])]);
    }

    public function destroy(Request $request, HubInventory $hubInventory): JsonResponse
    {
        $this->authorizeHub($request, $hubInventory->waste_hub_id);
        $hubInventory->delete();

        return response()->json(status: JsonResponse::HTTP_NO_CONTENT);
    }

    private function authorizeHub(Request $request, int $hubId): void
    {
        abort_unless(
            $request->user()->role === 'superadmin' ||
                ($request->user()->role === 'admin_hub' && $request->user()->managedHubs()->whereKey($hubId)->exists()),
            JsonResponse::HTTP_FORBIDDEN,
            'Hub ini bukan tanggung jawab akun Anda.',
        );
    }
}
