<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DatabaseNotificationController;

// User Notifications API
Route::middleware('auth:api')->prefix('notifications')->name('notifications.')->group(function () {
    Route::get('/', [DatabaseNotificationController::class, 'index'])->name('index');
    Route::get('/unread', [DatabaseNotificationController::class, 'unread'])->name('unread');
    Route::get('/read', [DatabaseNotificationController::class, 'read'])->name('read');
    Route::get('/stats', [DatabaseNotificationController::class, 'stats'])->name('stats');
    Route::post('/mark-all-read', [DatabaseNotificationController::class, 'markAllAsRead'])->name('mark-all-read');
    Route::delete('/delete-all', [DatabaseNotificationController::class, 'destroyAll'])->name('destroy-all');
    Route::post('/{id}/mark-read', [DatabaseNotificationController::class, 'markAsRead'])->name('mark-read');
    Route::delete('/{id}', [DatabaseNotificationController::class, 'destroy'])->name('destroy');
});