<?php

use App\Http\Controllers\Api\ModuleController;
use App\Http\Controllers\PaystackWebhookController;
use App\Models\Domain;
use Illuminate\Support\Facades\Route;

// Subdomain availability check
Route::post('check-subdomain', function () {
    $subdomain = request()->input('subdomain');
    $domain = $subdomain.'.'.config('app.domain', 'localhost');

    $exists = Domain::query()->where('domain', $domain)->exists();

    if ($exists) {
        return response()->json(['available' => false], 422);
    }

    return response()->json(['available' => true]);
})->middleware('guest')->name('check-subdomain');

// Modules listing with optional relationship filtering
Route::get('/modules', ModuleController::class)->middleware('api')->name('modules.index');

// User Notifications API
require __DIR__.'/notification/api.php';

// Paystack webhook — no auth, signature verified in controller
Route::post('/webhooks/paystack', PaystackWebhookController::class)->name('webhooks.paystack');