<?php

use App\Http\Controllers\Api\V1\ActionApprovalController;
use App\Http\Controllers\Api\V1\ActionRejectionController;
use App\Http\Controllers\Api\V1\ActionRequestController;
use App\Http\Controllers\Api\V1\AuthTokenController;
use App\Http\Controllers\Api\V1\DeadLetterRetryController;
use App\Http\Controllers\Api\V1\GatewayChatController;
use App\Http\Controllers\Api\V1\TenantBudgetController;
use App\Http\Controllers\Api\V1\TenantUsageController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::post('/auth/token', [AuthTokenController::class, 'store'])
        ->middleware('throttle:login');

    Route::middleware(['agent', 'throttle:actions'])->group(function () {
        Route::post('/actions', [ActionRequestController::class, 'store']);
        Route::get('/actions/{actionRequest}', [ActionRequestController::class, 'show']);
    });

    Route::middleware(['auth:sanctum', 'throttle:api'])->group(function () {
        Route::post('/actions/{actionRequest}/approve', [ActionApprovalController::class, 'store']);
        Route::post('/actions/{actionRequest}/reject', [ActionRejectionController::class, 'store']);
        Route::post('/dlq/{delivery}/retry', [DeadLetterRetryController::class, 'store']);
        Route::post('/tenants/{tenant}/budget', [TenantBudgetController::class, 'store']);
    });

    Route::middleware(['tenant'])->group(function () {
        Route::post('/gateway/chat', [GatewayChatController::class, 'store']);
        Route::get('/tenants/{tenant}/usage', [TenantUsageController::class, 'show']);
    });
});
