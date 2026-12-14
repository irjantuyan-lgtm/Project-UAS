<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Produk;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LegacyProductController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Produk::query()->with(['kategori', 'wasteHub:id,name,code']);

        if ($request->user()->role === 'admin_hub') {
            $query->whereIn('waste_hub_id', $request->user()->managedHubs()->select('id'));
        } elseif ($request->filled('waste_hub_id')) {
            $validated = $request->validate([
                'waste_hub_id' => ['integer', 'exists:waste_hubs,id'],
            ]);
            $query->where('waste_hub_id', $validated['waste_hub_id']);
        }

        return response()->json(['data' => $query->orderBy('nama_produk')->paginate(20)]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate($this->rules());
        $this->authorizeHub($request, (int) $validated['waste_hub_id']);

        $product = Produk::query()->create($validated);

        return response()->json([
            'data' => $product->load(['kategori', 'wasteHub:id,name,code']),
        ], JsonResponse::HTTP_CREATED);
    }

    public function show(Request $request, Produk $produk): JsonResponse
    {
        $this->authorizeProduct($request, $produk);

        return response()->json([
            'data' => $produk->load(['kategori', 'wasteHub:id,name,code']),
        ]);
    }

    public function update(Request $request, Produk $produk): JsonResponse
    {
        $this->authorizeProduct($request, $produk);
        $validated = $request->validate($this->rules($produk));

        if (isset($validated['waste_hub_id'])) {
            $this->authorizeHub($request, (int) $validated['waste_hub_id']);
        }

        $produk->update($validated);

        return response()->json([
            'data' => $produk->fresh()->load(['kategori', 'wasteHub:id,name,code']),
        ]);
    }

    public function destroy(Request $request, Produk $produk): JsonResponse
    {
        $this->authorizeProduct($request, $produk);
        $produk->delete();

        return response()->json(status: JsonResponse::HTTP_NO_CONTENT);
    }

    private function rules(?Produk $produk = null): array
    {
        return [
            'kategori_id' => [
                $produk ? 'sometimes' : 'required',
                'integer',
                Rule::exists('Tb_kategori', 'id'),
            ],
            'waste_hub_id' => [
                $produk ? 'sometimes' : 'required',
                'integer',
                Rule::exists('waste_hubs', 'id'),
            ],
            'nama_produk' => [$produk ? 'sometimes' : 'required', 'string', 'max:100'],
            'harga_per_kg' => [$produk ? 'sometimes' : 'required', 'integer', 'min:0', 'max:4294967295'],
            'stok_kg' => [$produk ? 'sometimes' : 'required', 'numeric', 'min:0', 'max:99999999.99'],
        ];
    }

    private function authorizeProduct(Request $request, Produk $produk): void
    {
        abort_unless(
            $request->user()->role === 'superadmin' ||
                ($produk->waste_hub_id !== null &&
                    $request->user()->managedHubs()->whereKey($produk->waste_hub_id)->exists()),
            JsonResponse::HTTP_FORBIDDEN,
            'Produk ini bukan milik hub yang Anda kelola.',
        );
    }

    private function authorizeHub(Request $request, int $hubId): void
    {
        abort_unless(
            $request->user()->role === 'superadmin' ||
                $request->user()->managedHubs()->whereKey($hubId)->exists(),
            JsonResponse::HTTP_FORBIDDEN,
            'Hub ini bukan tanggung jawab akun Anda.',
        );
    }
}
