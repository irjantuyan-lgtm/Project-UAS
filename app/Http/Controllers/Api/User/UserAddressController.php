<?php

namespace App\Http\Controllers\Api\User;

use App\Http\Controllers\Controller;
use App\Models\UserAddress;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class UserAddressController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = UserAddress::query()->with('user:id,name,email');

        if ($request->user()->role !== 'superadmin') {
            $query->where('user_id', $request->user()->id);
        } elseif ($request->filled('user_id')) {
            $query->where('user_id', $request->integer('user_id'));
        }

        return response()->json(['data' => $query->latest()->paginate(20)]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'label' => ['required', 'string', 'max:50'],
            'recipient_name' => ['required', 'string', 'max:100'],
            'recipient_phone' => ['required', 'string', 'max:20'],
            'full_address' => ['required', 'string'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'notes' => ['nullable', 'string', 'max:255'],
            'is_default' => ['sometimes', 'boolean'],
        ]);

        $address = DB::transaction(function () use ($request, $validated) {
            $isDefault = $validated['is_default'] ?? ! $request->user()->addresses()->exists();

            if ($isDefault) {
                $request->user()->addresses()->update(['is_default' => false]);
            }

            return $request->user()->addresses()->create([
                ...$validated,
                'is_default' => $isDefault,
            ]);
        });

        return response()->json(['data' => $address], JsonResponse::HTTP_CREATED);
    }

    public function show(Request $request, UserAddress $userAddress): JsonResponse
    {
        $this->authorizeAddress($request, $userAddress);

        return response()->json(['data' => $userAddress]);
    }

    public function update(Request $request, UserAddress $userAddress): JsonResponse
    {
        $this->authorizeAddress($request, $userAddress);

        $validated = $request->validate([
            'label' => ['sometimes', 'required', 'string', 'max:50'],
            'recipient_name' => ['sometimes', 'required', 'string', 'max:100'],
            'recipient_phone' => ['sometimes', 'required', 'string', 'max:20'],
            'full_address' => ['sometimes', 'required', 'string'],
            'latitude' => ['sometimes', 'required', 'numeric', 'between:-90,90'],
            'longitude' => ['sometimes', 'required', 'numeric', 'between:-180,180'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:255'],
            'is_default' => ['sometimes', 'boolean'],
        ]);

        DB::transaction(function () use ($request, $userAddress, $validated) {
            if (($validated['is_default'] ?? false) === true) {
                $request->user()->addresses()->whereKeyNot($userAddress->id)->update(['is_default' => false]);
            }

            $userAddress->update($validated);
        });

        return response()->json(['data' => $userAddress->fresh()]);
    }

    public function destroy(Request $request, UserAddress $userAddress): JsonResponse
    {
        $this->authorizeAddress($request, $userAddress);
        abort_if(
            $userAddress->pickupRequests()->exists() || $userAddress->subscriptions()->exists(),
            JsonResponse::HTTP_CONFLICT,
            'Alamat yang sudah digunakan pada transaksi tidak dapat dihapus.',
        );
        $userAddress->delete();

        return response()->json(status: JsonResponse::HTTP_NO_CONTENT);
    }

    private function authorizeAddress(Request $request, UserAddress $address): void
    {
        abort_unless(
            $request->user()->role === 'superadmin' || $address->user_id === $request->user()->id,
            JsonResponse::HTTP_FORBIDDEN,
            'Alamat ini bukan milik akun Anda.',
        );
    }
}
