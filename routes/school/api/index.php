<?php

declare(strict_types=1);

use App\Http\Controllers\Api\ModuleController;
use App\Http\Controllers\School\Api\ProfileController as SchoolProfileController;
use App\Http\Controllers\School\Api\ReviewController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Tenant Routes
|--------------------------------------------------------------------------
|
| Here you can register the tenant routes for your application.
| These routes are loaded by the TenantRouteServiceProvider.
|
| Feel free to customize them however you want. Good luck!
|
*/

Route::get('/', function () {
    return 'This is your multi-tenant application. The id of the current tenant is '.tenant('id');
})->middleware(['auth:sanctum']);

// Modules listing with optional relationship filtering
Route::get('/modules', ModuleController::class)->name('modules.index');
Route::apiResource('reviews', ReviewController::class)->except(['store']);
Route::apiResource('users.profiles', SchoolProfileController::class)->except(['index']);

// User Notifications API
require __DIR__.'/../../notification/api.php';
require __DIR__.'/../../modules/school/authorization-management/api.php';
require __DIR__.'/../../modules/school/user-management/api.php';
require __DIR__.'/../../modules/school/staff-management/api.php';
require __DIR__.'/../../modules/school/system-settings/api.php';

// ─── Dashboard Widget API ─────────────────────────────────────────────────────
require __DIR__.'/widgets.php';

// ─── Versioned REST API ───────────────────────────────────────────────────────
Route::prefix('v1')->name('v1.')->group(__DIR__.'/v1.php');
