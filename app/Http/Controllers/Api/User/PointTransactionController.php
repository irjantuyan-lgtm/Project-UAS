<?php

namespace App\Http\Controllers\Api\User;

use App\Http\Controllers\Controller;
use App\Models\PointTransaction;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PointTransactionController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = PointTransaction::query()->with(['pickupRequest:id,order_code', 'subscriptionPayment:id,invoice_number']);

        if ($request->user()->role !== 'superadmin') {
            $query->where('user_id', $request->user()->id);
        } elseif ($request->filled('user_id')) {
            $query->where('user_id', $request->integer('user_id'));
        }

        return response()->json(['data' => $query->latest()->paginate(20)]);
    }

    public function show(Request $request, PointTransaction $pointTransaction): JsonResponse
    {
        abort_unless(
            $request->user()->role === 'superadmin' ||
                $pointTransaction->user_id === $request->user()->id,
            JsonResponse::HTTP_FORBIDDEN,
        );

        return response()->json([
            'data' => $pointTransaction->load(['pickupRequest:id,order_code', 'subscriptionPayment:id,invoice_number']),
        ]);
    }

    public function adjust(Request $request): JsonResponse
    {
        abort_unless($request->user()->role === 'superadmin', JsonResponse::HTTP_FORBIDDEN);

        $validated = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'amount' => ['required', 'integer', 'between:-1000000,1000000', 'not_in:0'],
            'description' => ['required', 'string', 'max:255'],
        ]);

        $transaction = DB::transaction(function () use ($validated) {
            $user = User::query()->lockForUpdate()->findOrFail($validated['user_id']);
            $newBalance = $user->points_balance + $validated['amount'];
            abort_if($newBalance < 0, JsonResponse::HTTP_UNPROCESSABLE_ENTITY, 'Saldo poin tidak boleh kurang dari nol.');

            $user->update(['points_balance' => $newBalance]);

            return PointTransaction::query()->create([
                'user_id' => $user->id,
                'type' => 'adjustment',
                'amount' => $validated['amount'],
                'balance_after' => $newBalance,
                'description' => $validated['description'],
            ]);
        });

        return response()->json(['data' => $transaction->load('user:id,name,email')], JsonResponse::HTTP_CREATED);
    }
}
