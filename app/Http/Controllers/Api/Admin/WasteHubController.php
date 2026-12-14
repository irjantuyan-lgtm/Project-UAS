<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\WasteHub;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class WasteHubController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = WasteHub::query()->with('manager:id,name,email');

        if ($request->user()->role === 'admin_hub') {
            $query->where('manager_id', $request->user()->id);
        } elseif ($request->user()->role !== 'superadmin') {
            $query->where('is_active', true);
        }

        return response()->json(['data' => $query->orderBy('name')->paginate(20)]);
    }

    public function store(Request $request): JsonResponse
    {
        abort_unless($request->user()->role === 'superadmin', JsonResponse::HTTP_FORBIDDEN);

        $hub = WasteHub::query()->create($this->validated($request));

        return response()->json(['data' => $hub], JsonResponse::HTTP_CREATED);
    }

    public function show(Request $request, WasteHub $wasteHub): JsonResponse
    {
        $this->authorizeHub($request, $wasteHub);

        return response()->json(['data' => $wasteHub->load('manager:id,name,email')]);
    }

    public function update(Request $request, WasteHub $wasteHub): JsonResponse
    {
        $this->authorizeHub($request, $wasteHub);
        $wasteHub->update($this->validated($request, $wasteHub));

        return response()->json(['data' => $wasteHub->fresh()]);
    }

    public function destroy(Request $request, WasteHub $wasteHub): JsonResponse
    {
        abort_unless($request->user()->role === 'superadmin', JsonResponse::HTTP_FORBIDDEN);
        abort_if(
            $wasteHub->driverProfiles()->exists()
                || $wasteHub->pickupRequests()->exists()
                || $wasteHub->inventories()->exists()
                || $wasteHub->sales()->exists(),
            JsonResponse::HTTP_CONFLICT,
            'Hub yang sudah memiliki data operasional tidak dapat dihapus.',
        );
        $wasteHub->delete();

        return response()->json(status: JsonResponse::HTTP_NO_CONTENT);
    }

    private function validated(Request $request, ?WasteHub $hub = null): array
    {
        $rules = [
            'name' => [$hub ? 'sometimes' : 'required', 'string', 'max:150'],
            'code' => [$hub ? 'sometimes' : 'required', 'string', 'max:20', Rule::unique('waste_hubs', 'code')->ignore($hub?->id)],
            'address' => [$hub ? 'sometimes' : 'required', 'string'],
            'latitude' => [$hub ? 'sometimes' : 'required', 'numeric', 'between:-90,90'],
            'longitude' => [$hub ? 'sometimes' : 'required', 'numeric', 'between:-180,180'],
            'phone' => [$hub ? 'sometimes' : 'required', 'string', 'max:20'],
            'capacity_kg' => ['sometimes', 'numeric', 'min:0'],
            'service_radius_km' => ['sometimes', 'numeric', 'gt:0', 'max:500'],
            'is_active' => ['sometimes', 'boolean'],
        ];

        if ($request->user()->role === 'superadmin') {
            $rules['manager_id'] = ['sometimes', 'nullable', 'integer', Rule::exists('users', 'id')->where('role', 'admin_hub')];
        } else {
            $rules['manager_id'] = ['prohibited'];
        }

        return $request->validate($rules);
    }

    private function authorizeHub(Request $request, WasteHub $hub): void
    {
        abort_unless(
            $request->user()->role === 'superadmin' ||
                ($request->user()->role === 'admin_hub' && $hub->manager_id === $request->user()->id),
            JsonResponse::HTTP_FORBIDDEN,
            'Hub ini bukan tanggung jawab akun Anda.',
        );
    }
}
