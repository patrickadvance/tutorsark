<?php

use App\Models\Domain;
use Illuminate\Support\Facades\Route;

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
