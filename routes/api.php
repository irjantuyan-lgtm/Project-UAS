<?php

use App\Http\Controllers\Api\Admin\B2bSaleController;
use App\Http\Controllers\Api\Admin\HubInventoryController;
use App\Http\Controllers\Api\Admin\LegacyCategoryController;
use App\Http\Controllers\Api\Admin\LegacyProductController;
use App\Http\Controllers\Api\Admin\OperationalReportController;
use App\Http\Controllers\Api\Admin\SubscriptionPlanController;
use App\Http\Controllers\Api\Admin\UserController;
use App\Http\Controllers\Api\Admin\WasteCategoryController;
use App\Http\Controllers\Api\Admin\WasteHubController;
use App\Http\Controllers\Api\Driver\DriverProfileController;
use App\Http\Controllers\Api\Operations\PickupItemController;
use App\Http\Controllers\Api\Operations\PickupRequestController;
use App\Http\Controllers\Api\User\AuthController;
use App\Http\Controllers\Api\User\PointTransactionController;
use App\Http\Controllers\Api\User\ReviewController;
use App\Http\Controllers\Api\User\SubscriptionController;
use App\Http\Controllers\Api\User\SubscriptionPaymentController;
use App\Http\Controllers\Api\User\UserAddressController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->name('api.v1.')->group(function () {
    Route::post('auth/register', [AuthController::class, 'register'])->middleware('throttle:5,1');
    Route::post('auth/login', [AuthController::class, 'login'])->middleware('throttle:5,1');

    Route::get('waste-categories', [WasteCategoryController::class, 'index'])->name('waste-categories.index');
    Route::get('waste-categories/{wasteCategory}', [WasteCategoryController::class, 'show'])->name('waste-categories.show');
    Route::get('subscription-plans', [SubscriptionPlanController::class, 'index'])->name('subscription-plans.index');
    Route::get('subscription-plans/{subscriptionPlan}', [SubscriptionPlanController::class, 'show'])->name('subscription-plans.show');

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('auth/me', [AuthController::class, 'me'])->name('auth.me');
        Route::patch('auth/me', [AuthController::class, 'updateProfile'])->name('auth.profile.update');
        Route::post('auth/logout', [AuthController::class, 'logout'])->name('auth.logout');

        Route::middleware('role:superadmin')->apiResource('users', UserController::class);
        Route::apiResource('user-addresses', UserAddressController::class);
        Route::apiResource('waste-hubs', WasteHubController::class);
        Route::apiResource('driver-profiles', DriverProfileController::class);

        Route::middleware('role:superadmin')->group(function () {
            Route::apiResource('admin/legacy-categories', LegacyCategoryController::class)
                ->parameters(['legacy-categories' => 'kategori']);
            Route::post('waste-categories', [WasteCategoryController::class, 'store'])->name('waste-categories.store');
            Route::put('waste-categories/{wasteCategory}', [WasteCategoryController::class, 'update'])->name('waste-categories.update');
            Route::patch('waste-categories/{wasteCategory}', [WasteCategoryController::class, 'update'])->name('waste-categories.patch');
            Route::delete('waste-categories/{wasteCategory}', [WasteCategoryController::class, 'destroy'])->name('waste-categories.destroy');
            Route::post('subscription-plans', [SubscriptionPlanController::class, 'store'])->name('subscription-plans.store');
            Route::put('subscription-plans/{subscriptionPlan}', [SubscriptionPlanController::class, 'update'])->name('subscription-plans.update');
            Route::patch('subscription-plans/{subscriptionPlan}', [SubscriptionPlanController::class, 'update'])->name('subscription-plans.patch');
            Route::delete('subscription-plans/{subscriptionPlan}', [SubscriptionPlanController::class, 'destroy'])->name('subscription-plans.destroy');
        });

        Route::apiResource('pickup-requests', PickupRequestController::class)->only(['index', 'store', 'show', 'update']);
        Route::post('pickup-requests/{pickupRequest}/accept', [PickupRequestController::class, 'accept'])
            ->name('pickup-requests.accept');
        Route::post('pickup-requests/{pickupRequest}/complete', [PickupRequestController::class, 'complete'])
            ->name('pickup-requests.complete');
        Route::post('pickup-requests/{pickupRequest}/submit-to-hub', [PickupRequestController::class, 'submitToHub'])
            ->name('pickup-requests.submit-to-hub');
        Route::post('pickup-requests/{pickupRequest}/receive-at-hub', [PickupRequestController::class, 'receiveAtHub'])
            ->name('pickup-requests.receive-at-hub');
        Route::apiResource('pickup-items', PickupItemController::class);
        Route::apiResource('reviews', ReviewController::class)->only(['index', 'store', 'show']);
        Route::apiResource('point-transactions', PointTransactionController::class)->only(['index', 'show']);
        Route::post('admin/point-adjustments', [PointTransactionController::class, 'adjust'])
            ->middleware('role:superadmin')
            ->name('admin.point-adjustments.store');

        Route::apiResource('subscriptions', SubscriptionController::class);
        Route::apiResource('subscription-payments', SubscriptionPaymentController::class)->only(['index', 'show']);
        Route::post('subscriptions/{subscription}/payments', [SubscriptionPaymentController::class, 'store'])
            ->name('subscriptions.payments.store');
        Route::patch('subscription-payments/{subscriptionPayment}/status', [SubscriptionPaymentController::class, 'updateStatus'])
            ->middleware('role:superadmin')
            ->name('subscription-payments.status');

        Route::middleware('role:admin_hub,superadmin')->group(function () {
            Route::get('admin/reports/operations', [OperationalReportController::class, 'show'])
                ->name('admin.reports.operations');
            Route::get('admin/reports/operations.csv', [OperationalReportController::class, 'export'])
                ->name('admin.reports.operations.export');
            Route::apiResource('admin/hub-products', LegacyProductController::class)
                ->parameters(['hub-products' => 'produk']);
            Route::apiResource('hub-inventories', HubInventoryController::class);
            Route::apiResource('b2b-sales', B2bSaleController::class)->except(['destroy']);
        });
    });
});
