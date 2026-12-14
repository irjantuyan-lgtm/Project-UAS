<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\B2bSale;
use App\Models\HubInventory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class B2bSaleController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = B2bSale::query()->with(['wasteHub:id,name,code', 'wasteCategory:id,name,slug']);

        if ($request->user()->role === 'admin_hub') {
            $query->whereIn('waste_hub_id', $request->user()->managedHubs()->select('id'));
        } else {
            abort_unless($request->user()->role === 'superadmin', JsonResponse::HTTP_FORBIDDEN);
        }

        return response()->json(['data' => $query->latest('sold_at')->paginate(20)]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'waste_hub_id' => ['required', 'integer', 'exists:waste_hubs,id'],
            'waste_category_id' => ['required', 'integer', 'exists:waste_categories,id'],
            'buyer_company' => ['required', 'string', 'max:150'],
            'weight_kg' => ['required', 'numeric', 'gt:0', 'max:99999999.99'],
            'unit_price' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'sold_at' => ['required', 'date'],
        ]);
        $this->authorizeHub($request, (int) $validated['waste_hub_id']);

        $sale = B2bSale::query()->create([
            ...$validated,
            'sale_code' => 'B2B-'.now()->format('Ymd').'-'.Str::upper(Str::random(8)),
            'total_revenue' => round((float) $validated['weight_kg'] * (float) $validated['unit_price'], 2),
            'status' => 'scheduled',
        ]);

        return response()->json(['data' => $sale->load(['wasteHub:id,name,code', 'wasteCategory:id,name,slug'])], JsonResponse::HTTP_CREATED);
    }

    public function show(Request $request, B2bSale $b2bSale): JsonResponse
    {
        $this->authorizeHub($request, $b2bSale->waste_hub_id);

        return response()->json(['data' => $b2bSale->load(['wasteHub:id,name,code', 'wasteCategory:id,name,slug'])]);
    }

    public function update(Request $request, B2bSale $b2bSale): JsonResponse
    {
        $this->authorizeHub($request, $b2bSale->waste_hub_id);
        $validated = $request->validate([
            'status' => ['required', Rule::in(['shipped', 'paid', 'cancelled'])],
            'buyer_company' => ['sometimes', 'required', 'string', 'max:150'],
            'weight_kg' => ['sometimes', 'required', 'numeric', 'gt:0', 'max:99999999.99'],
            'unit_price' => ['sometimes', 'required', 'numeric', 'min:0', 'max:99999999.99'],
            'sold_at' => ['sometimes', 'required', 'date'],
        ]);

        $sale = DB::transaction(function () use ($validated, $b2bSale) {
            $sale = B2bSale::query()->lockForUpdate()->findOrFail($b2bSale->id);
            $nextStatus = $validated['status'];
            abort_if(
                $sale->status !== 'scheduled' &&
                    count(array_intersect(array_keys($validated), ['buyer_company', 'weight_kg', 'unit_price', 'sold_at'])) > 0,
                JsonResponse::HTTP_CONFLICT,
                'Detail penjualan tidak dapat diubah setelah barang dikirim.',
            );
            $allowed = match ($sale->status) {
                'scheduled' => in_array($nextStatus, ['shipped', 'cancelled'], true),
                'shipped' => $nextStatus === 'paid',
                default => false,
            };

            abort_unless($allowed, JsonResponse::HTTP_CONFLICT, 'Status penjualan tidak dapat diubah ke tahap tersebut.');

            if ($sale->status === 'scheduled' && $nextStatus === 'shipped') {
                $inventory = HubInventory::query()
                    ->where('waste_hub_id', $sale->waste_hub_id)
                    ->where('waste_category_id', $sale->waste_category_id)
                    ->lockForUpdate()
                    ->first();

                abort_if(! $inventory, JsonResponse::HTTP_CONFLICT, 'Stok untuk kategori ini belum tersedia di hub.');
                abort_if(
                    (float) $inventory->stock_weight_kg < (float) ($validated['weight_kg'] ?? $sale->weight_kg),
                    JsonResponse::HTTP_UNPROCESSABLE_ENTITY,
                    'Stok hub tidak mencukupi untuk penjualan ini.',
                );

                $weight = (float) ($validated['weight_kg'] ?? $sale->weight_kg);
                $inventory->update([
                    'stock_weight_kg' => round((float) $inventory->stock_weight_kg - $weight, 2),
                ]);
            }

            $changes = ['status' => $nextStatus];
            foreach (['buyer_company', 'weight_kg', 'unit_price', 'sold_at'] as $field) {
                if (array_key_exists($field, $validated)) {
                    $changes[$field] = $validated[$field];
                }
            }

            $weight = (float) ($changes['weight_kg'] ?? $sale->weight_kg);
            $price = (float) ($changes['unit_price'] ?? $sale->unit_price);
            $changes['total_revenue'] = round($weight * $price, 2);
            $sale->update($changes);

            return $sale->fresh();
        });

        return response()->json(['data' => $sale->load(['wasteHub:id,name,code', 'wasteCategory:id,name,slug'])]);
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
