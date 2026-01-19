<?php

use App\Models\Domain;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\CategoryController;

// Subdomain availability check
Route::post('check-subdomain', function () {
    $subdomain = request()->input('subdomain');
    $domain = $subdomain . '.' . config('app.domain', 'localhost');
    
    $exists = Domain::where('domain', $domain)->exists();
    
    if ($exists) {
        return response()->json(['available' => false], 422);
    }
    
    return response()->json(['available' => true]);
})->middleware('guest')->name('check-subdomain');

// Categories listing with optional relationship filtering
Route::get('/categories', CategoryController::class)->middleware('api')->name('categories.index');