<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Withdrawal;
use Illuminate\Http\JsonResponse;

class WithdrawalController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'data' => Withdrawal::query()->with('user:id,name,email')->latest()->paginate(20),
        ]);
    }

    public function show(Withdrawal $withdrawal): JsonResponse
    {
        return response()->json(['data' => $withdrawal->load('user:id,name,email')]);
    }
}
