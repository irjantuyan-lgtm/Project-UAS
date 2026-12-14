<?php

namespace App\Http\Controllers\Api\User;

use App\Http\Controllers\Controller;
use App\Models\PointTransaction;
use App\Models\Subscription;
use App\Models\SubscriptionPayment;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SubscriptionPaymentController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = SubscriptionPayment::query()->with('subscription:id,user_id,plan_name');

        if ($request->user()->role !== 'superadmin') {
            $query->whereHas('subscription', fn ($subscriptions) => $subscriptions->where('user_id', $request->user()->id));
        }

        return response()->json(['data' => $query->latest()->paginate(20)]);
    }

    public function store(Request $request, Subscription $subscription): JsonResponse
    {
        abort_unless(
            $request->user()->role === 'customer' &&
                $subscription->user_id === $request->user()->id &&
                in_array($subscription->status, ['pending', 'active'], true),
            JsonResponse::HTTP_FORBIDDEN,
            'Tagihan ini tidak dapat dibuat untuk akun Anda.',
        );

        $validated = $request->validate([
            'points_redeemed' => ['sometimes', 'integer', 'min:0'],
            'payment_method' => ['nullable', 'string', 'max:50'],
        ]);

        $payment = DB::transaction(function () use ($request, $subscription, $validated) {
            $lockedSubscription = Subscription::query()->lockForUpdate()->findOrFail($subscription->id);
            $user = User::query()->lockForUpdate()->findOrFail($request->user()->id);
            abort_if(
                $lockedSubscription->payments()->where('status', 'unpaid')->exists(),
                JsonResponse::HTTP_CONFLICT,
                'Masih ada tagihan langganan yang belum dibayar.',
            );
            abort_if(
                $lockedSubscription->end_date->toDateString() < today()->toDateString() &&
                    $lockedSubscription->status !== 'pending',
                JsonResponse::HTTP_CONFLICT,
                'Langganan sudah berakhir. Buat langganan baru untuk melanjutkan.',
            );
            $points = (int) ($validated['points_redeemed'] ?? 0);
            $priceCents = (int) round((float) $lockedSubscription->price * 100);
            $maxPointsForPrice = intdiv($priceCents, 100);

            abort_if(
                $points > $user->points_balance,
                JsonResponse::HTTP_UNPROCESSABLE_ENTITY,
                'Poin yang digunakan melebihi saldo poin Anda.',
            );
            abort_if(
                $points > $maxPointsForPrice,
                JsonResponse::HTTP_UNPROCESSABLE_ENTITY,
                'Poin tidak boleh melebihi harga langganan.',
            );

            $amountCents = $priceCents - ($points * 100);
            $invoiceNumber = 'INV-SUB-'.now()->format('Ymd').'-'.Str::upper(Str::random(10));
            $fullyPaidWithPoints = $amountCents === 0;

            $payment = $lockedSubscription->payments()->create([
                'invoice_number' => $invoiceNumber,
                'amount' => number_format($amountCents / 100, 2, '.', ''),
                'points_redeemed' => $points,
                'payment_method' => $validated['payment_method'] ?? null,
                'status' => $fullyPaidWithPoints ? 'paid' : 'unpaid',
                'paid_at' => $fullyPaidWithPoints ? now() : null,
            ]);

            if ($points > 0) {
                $newBalance = $user->points_balance - $points;
                $user->update(['points_balance' => $newBalance]);

                PointTransaction::query()->create([
                    'user_id' => $user->id,
                    'subscription_payment_id' => $payment->id,
                    'type' => 'redeem',
                    'amount' => -$points,
                    'balance_after' => $newBalance,
                    'description' => 'Potongan langganan '.$invoiceNumber,
                ]);
            }

            if ($fullyPaidWithPoints) {
                $lockedSubscription->update(['status' => 'active']);
            }

            return $payment->load('subscription:id,user_id,plan_name');
        });

        return response()->json(['data' => $payment], JsonResponse::HTTP_CREATED);
    }

    public function show(Request $request, SubscriptionPayment $subscriptionPayment): JsonResponse
    {
        $this->authorizePayment($request, $subscriptionPayment);

        return response()->json(['data' => $subscriptionPayment->load('subscription')]);
    }

    public function updateStatus(Request $request, SubscriptionPayment $subscriptionPayment): JsonResponse
    {
        abort_unless($request->user()->role === 'superadmin', JsonResponse::HTTP_FORBIDDEN);

        $validated = $request->validate([
            'status' => ['required', Rule::in(['paid', 'expired', 'failed'])],
        ]);

        $payment = DB::transaction(function () use ($subscriptionPayment, $validated) {
            $payment = SubscriptionPayment::query()->lockForUpdate()->findOrFail($subscriptionPayment->id);

            if ($payment->status === $validated['status']) {
                return $payment;
            }

            abort_unless($payment->status === 'unpaid', JsonResponse::HTTP_CONFLICT, 'Status pembayaran sudah final.');

            $subscription = Subscription::query()->lockForUpdate()->findOrFail($payment->subscription_id);

            if ($validated['status'] === 'paid') {
                $payment->update(['status' => 'paid', 'paid_at' => now()]);
                $subscription->update(['status' => 'active']);
            } else {
                $payment->update(['status' => $validated['status']]);

                if ($payment->points_redeemed > 0) {
                    $user = User::query()->lockForUpdate()->findOrFail($subscription->user_id);
                    $newBalance = $user->points_balance + $payment->points_redeemed;
                    $user->update(['points_balance' => $newBalance]);

                    PointTransaction::query()->create([
                        'user_id' => $user->id,
                        'subscription_payment_id' => $payment->id,
                        'type' => 'adjustment',
                        'amount' => $payment->points_redeemed,
                        'balance_after' => $newBalance,
                        'description' => 'Pengembalian poin dari invoice '.$payment->invoice_number,
                    ]);

                }
            }

            return $payment->fresh();
        });

        return response()->json(['data' => $payment->load('subscription')]);
    }

    private function authorizePayment(Request $request, SubscriptionPayment $payment): void
    {
        abort_unless(
            $request->user()->role === 'superadmin' ||
                $payment->subscription()->where('user_id', $request->user()->id)->exists(),
            JsonResponse::HTTP_FORBIDDEN,
            'Tagihan ini bukan milik akun Anda.',
        );
    }
}
