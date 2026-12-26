<?php

use App\Http\Controllers\Panel\ActionRequestController;
use App\Http\Controllers\Panel\AuthenticatedSessionController;
use App\Http\Controllers\Panel\DeadLetterController;
use App\Http\Controllers\Panel\NotificationController;
use App\Http\Controllers\Panel\PushSubscriptionController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/panel/actions');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])
        ->middleware('throttle:login')
        ->name('login.store');
});

Route::middleware('auth')->prefix('panel')->name('panel.')->group(function () {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    Route::get('/actions', [ActionRequestController::class, 'index'])->name('actions.index');
    Route::get('/actions/{actionRequest}', [ActionRequestController::class, 'show'])->name('actions.show');
    Route::post('/actions/{actionRequest}/approve', [ActionRequestController::class, 'approve'])->name('actions.approve');
    Route::post('/actions/{actionRequest}/reject', [ActionRequestController::class, 'reject'])->name('actions.reject');

    Route::get('/dlq', [DeadLetterController::class, 'index'])->name('dlq.index');
    Route::post('/dlq/{delivery}/retry', [DeadLetterController::class, 'retry'])->name('dlq.retry');

    Route::post('/push-subscriptions', [PushSubscriptionController::class, 'store'])->name('push-subscriptions.store');
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'markAsRead'])->name('notifications.read');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllAsRead'])->name('notifications.read-all');
});
