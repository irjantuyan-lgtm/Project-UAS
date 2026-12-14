<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(['data' => User::query()->orderBy('id')->paginate(20)]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:20', 'unique:users,phone'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'role' => ['required', Rule::in(['customer', 'driver', 'admin_hub', 'superadmin'])],
            'avatar' => ['nullable', 'string', 'max:255'],
            'is_verified' => ['sometimes', 'boolean'],
        ]);

        $user = User::query()->create($validated);

        return response()->json(['data' => $user], JsonResponse::HTTP_CREATED);
    }

    public function show(User $user): JsonResponse
    {
        return response()->json(['data' => $user]);
    }

    public function update(Request $request, User $user): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'email' => ['sometimes', 'required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['sometimes', 'nullable', 'string', 'max:20', Rule::unique('users', 'phone')->ignore($user->id)],
            'password' => ['sometimes', 'required', 'string', 'min:8', 'confirmed'],
            'role' => ['sometimes', 'required', Rule::in(['customer', 'driver', 'admin_hub', 'superadmin'])],
            'avatar' => ['sometimes', 'nullable', 'string', 'max:255'],
            'is_verified' => ['sometimes', 'boolean'],
        ]);

        abort_if(
            $user->is($request->user()) && isset($validated['role']),
            JsonResponse::HTTP_CONFLICT,
            'Role akun admin yang sedang digunakan tidak dapat diubah.',
        );

        $user->update($validated);
        if (($validated['is_verified'] ?? true) === false && $user->role === 'driver') {
            $user->driverProfile()->update(['is_online' => false]);
        }

        return response()->json(['data' => $user->fresh()]);
    }

    public function destroy(Request $request, User $user): JsonResponse
    {
        abort_if($user->is($request->user()), JsonResponse::HTTP_CONFLICT, 'Akun yang sedang digunakan tidak dapat dihapus.');
        abort_if(
            $user->pointTransactions()->exists()
                || $user->pickupRequests()->exists()
                || $user->assignedPickups()->exists()
                || $user->subscriptions()->exists()
                || $user->withdrawals()->exists()
                || $user->reviews()->exists()
                || $user->driverReviews()->exists(),
            JsonResponse::HTTP_CONFLICT,
            'Akun yang memiliki riwayat transaksi tidak dapat dihapus.',
        );

        $user->tokens()->delete();
        $user->delete();

        return response()->json(status: JsonResponse::HTTP_NO_CONTENT);
    }
}
