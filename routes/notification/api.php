<?php

use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\PushSubscriptionController;
use Illuminate\Support\Facades\Route;

// User Notifications API
Route::middleware('auth:sanctum')->prefix('notifications')->name('notifications.')->group(function () {
    Route::get('/', [NotificationController::class, 'index'])->name('index');
    Route::get('/unread', [NotificationController::class, 'unread'])->name('unread');
    Route::get('/read', [NotificationController::class, 'read'])->name('read');
    Route::get('/stats', [NotificationController::class, 'stats'])->name('stats');
    Route::post('/mark-all-read', [NotificationController::class, 'markAllAsRead'])->name('mark-all-read');
    Route::delete('/delete-all', [NotificationController::class, 'destroyAll'])->name('destroy-all');
    Route::post('/{id}/mark-read', [NotificationController::class, 'markAsRead'])->name('mark-read');
    Route::delete('/{id}', [NotificationController::class, 'destroy'])->name('destroy');
});

// Push Subscription API
Route::get('push/vapid-key', [PushSubscriptionController::class, 'vapidPublicKey'])->name('push.vapid-key');
Route::middleware('auth:sanctum')->prefix('push')->name('push.')->group(function () {
    Route::post('/subscribe', [PushSubscriptionController::class, 'store'])->name('subscribe');
    Route::post('/unsubscribe', [PushSubscriptionController::class, 'destroy'])->name('unsubscribe');
});
