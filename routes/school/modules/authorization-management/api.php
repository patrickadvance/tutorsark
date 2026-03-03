<?php

use Illuminate\Support\Facades\Route;
use App\Modules\School\AuthorizationManagement\Http\Controllers\Api\RoleController;

Route::get('/roles', RoleController::class);
