<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Modules\School\UserManagement\Http\Controllers\Api\RoleController;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:api');

Route::get('/roles', RoleController::class);
