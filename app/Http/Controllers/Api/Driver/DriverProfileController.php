<?php

namespace App\Http\Controllers\Api\Driver;

use App\Http\Controllers\Controller;
use App\Models\DriverProfile;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DriverProfileController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = DriverProfile::query()->with(['user:id,name,email,phone', 'wasteHub:id,name,code']);

        if ($request->user()->role === 'driver') {
            $query->where('user_id', $request->user()->id);
        } elseif ($request->user()->role === 'admin_hub') {
            $query->whereIn('waste_hub_id', $request->user()->managedHubs()->select('id'));
        } else {
            abort_unless($request->user()->role === 'superadmin', JsonResponse::HTTP_FORBIDDEN);
        }

        return response()->json(['data' => $query->paginate(20)]);
    }

    public function store(Request $request): JsonResponse
    {
        abort_unless(in_array($request->user()->role, ['admin_hub', 'superadmin'], true), JsonResponse::HTTP_FORBIDDEN);

        $validated = $request->validate([
            'user_id' => ['sometimes', 'integer', Rule::exists('users', 'id')->where('role', 'driver')],
            'waste_hub_id' => ['required', 'integer', 'exists:waste_hubs,id'],
            'vehicle_type' => ['required', Rule::in(['motor_roda_tiga', 'pickup', 'truk_ringan'])],
            'plate_number' => ['required', 'string', 'max:20', 'unique:driver_profiles,plate_number'],
            'max_load_kg' => ['sometimes', 'numeric', 'gt:0'],
            'license_number' => ['required', 'string', 'max:50'],
            'is_online' => ['sometimes', 'boolean'],
            'current_latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'current_longitude' => ['nullable', 'numeric', 'between:-180,180'],
        ]);

        $userId = $request->user()->role === 'driver'
            ? $request->user()->id
            : ($validated['user_id'] ?? null);

        abort_unless($userId, JsonResponse::HTTP_UNPROCESSABLE_ENTITY, 'user_id wajib untuk pembuatan profil oleh admin.');
        $this->authorizeHubId($request, (int) $validated['waste_hub_id']);
        abort_if(DriverProfile::query()->where('user_id', $userId)->exists(), JsonResponse::HTTP_CONFLICT, 'Profil driver sudah tersedia.');

        $profile = DriverProfile::query()->create([
            ...$validated,
            'user_id' => $userId,
            'is_online' => ($validated['is_online'] ?? false) && User::query()->whereKey($userId)->value('is_verified'),
        ]);

        return response()->json(['data' => $profile->load(['user:id,name,email', 'wasteHub:id,name,code'])], JsonResponse::HTTP_CREATED);
    }

    public function show(Request $request, DriverProfile $driverProfile): JsonResponse
    {
        $this->authorizeProfile($request, $driverProfile);

        return response()->json(['data' => $driverProfile->load(['user:id,name,email,phone', 'wasteHub:id,name,code'])]);
    }

    public function update(Request $request, DriverProfile $driverProfile): JsonResponse
    {
        $this->authorizeProfile($request, $driverProfile);
        $isDriver = $request->user()->role === 'driver';

        $validated = $request->validate([
            'waste_hub_id' => [$isDriver ? 'prohibited' : 'sometimes', 'integer', 'exists:waste_hubs,id'],
            'vehicle_type' => ['sometimes', Rule::in(['motor_roda_tiga', 'pickup', 'truk_ringan'])],
            'plate_number' => ['sometimes', 'string', 'max:20', Rule::unique('driver_profiles', 'plate_number')->ignore($driverProfile->id)],
            'max_load_kg' => ['sometimes', 'numeric', 'gt:0'],
            'license_number' => ['sometimes', 'string', 'max:50'],
            'is_online' => ['sometimes', 'boolean'],
            'current_latitude' => ['sometimes', 'nullable', 'numeric', 'between:-90,90'],
            'current_longitude' => ['sometimes', 'nullable', 'numeric', 'between:-180,180'],
        ]);

        if (isset($validated['waste_hub_id'])) {
            $this->authorizeHubId($request, (int) $validated['waste_hub_id']);
        }

        abort_if(
            ($validated['is_online'] ?? false) && ! $driverProfile->user->is_verified,
            JsonResponse::HTTP_FORBIDDEN,
            'Akun driver harus diverifikasi sebelum online.',
        );

        $driverProfile->update($validated);

        return response()->json(['data' => $driverProfile->fresh()->load(['user:id,name,email', 'wasteHub:id,name,code'])]);
    }

    public function destroy(Request $request, DriverProfile $driverProfile): JsonResponse
    {
        $this->authorizeProfile($request, $driverProfile);
        abort_if(
            $driverProfile->user->assignedPickups()->exists(),
            JsonResponse::HTTP_CONFLICT,
            'Profil driver dengan tugas penjemputan tidak dapat dihapus.',
        );
        $driverProfile->delete();

        return response()->json(status: JsonResponse::HTTP_NO_CONTENT);
    }

    private function authorizeProfile(Request $request, DriverProfile $profile): void
    {
        $user = $request->user();
        $allowed = $user->role === 'superadmin'
            || ($user->role === 'driver' && $profile->user_id === $user->id)
            || ($user->role === 'admin_hub' && $user->managedHubs()->whereKey($profile->waste_hub_id)->exists());

        abort_unless($allowed, JsonResponse::HTTP_FORBIDDEN, 'Profil driver ini tidak dapat diakses.');
    }

    private function authorizeHubId(Request $request, int $hubId): void
    {
        $user = $request->user();

        abort_unless(
            $user->role === 'superadmin' ||
                ($user->role === 'admin_hub' && $user->managedHubs()->whereKey($hubId)->exists()),
            JsonResponse::HTTP_FORBIDDEN,
            'Hub ini bukan tanggung jawab akun Anda.',
        );
    }
}
