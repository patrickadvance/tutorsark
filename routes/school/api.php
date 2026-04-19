<?php

declare(strict_types=1);
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\ModuleController;
use App\Http\Controllers\School\Api\ReviewController;
use App\Http\Controllers\School\Api\ProfileController as SchoolProfileController;
use App\Http\Controllers\School\Api\Admin\DashboardWidgetController as AdminDashboardWidgetController;
use App\Http\Controllers\School\Api\Teacher\DashboardWidgetController as TeacherDashboardWidgetController;
use App\Http\Controllers\School\Api\Student\DashboardWidgetController as StudentDashboardWidgetController;
use App\Http\Controllers\School\Api\Guardian\DashboardWidgetController as GuardianDashboardWidgetController;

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
})->middleware(['auth:api']);

// Modules listing with optional relationship filtering
Route::get('/modules', ModuleController::class)->name('modules.index');
Route::apiResource('reviews', ReviewController::class)->except(['store']);
Route::apiResource('users.profiles', SchoolProfileController::class)->except(['index']);

// User Notifications API
require __DIR__.'/../notification.php';
require __DIR__.'/../modules/school/authorization-management/api.php';
require __DIR__.'/../modules/school/user-management/api.php';
require __DIR__.'/../modules/school/staff-management/api.php';
require __DIR__.'/../modules/school/system-settings/api.php';

// Dashboard Widget API
Route::middleware(['auth:api'])->prefix('admin')->name('admin.')->group(function () {
    Route::prefix('dashboard')->name('dashboard.')->group(function () {
        Route::get('overview',              [AdminDashboardWidgetController::class, 'overview'])->name('overview');
        Route::get('admissions',            [AdminDashboardWidgetController::class, 'admissions'])->name('admissions');
        Route::get('fees',                  [AdminDashboardWidgetController::class, 'fees'])->name('fees');
        Route::get('attendance-today',      [AdminDashboardWidgetController::class, 'attendanceToday'])->name('attendance-today');
        Route::get('recent-applications',   [AdminDashboardWidgetController::class, 'recentApplications'])->name('recent-applications');
        Route::get('session-info',          [AdminDashboardWidgetController::class, 'sessionInfo'])->name('session-info');
        Route::get('fee-collection-chart',  [AdminDashboardWidgetController::class, 'feeCollectionChart'])->name('fee-collection-chart');
        Route::get('attendance-trend',      [AdminDashboardWidgetController::class, 'attendanceTrend'])->name('attendance-trend');
        Route::get('enrollment-by-class',   [AdminDashboardWidgetController::class, 'enrollmentByClass'])->name('enrollment-by-class');
        Route::get('access-links',          [AdminDashboardWidgetController::class, 'accessLinks'])->name('access-links');
    });
});

// Teacher Dashboard Widget API
Route::middleware(['auth:api'])->prefix('teacher')->name('teacher.')->group(function () {
    Route::prefix('dashboard')->name('dashboard.')->group(function () {
        Route::get('session-info',      [TeacherDashboardWidgetController::class, 'sessionInfo'])->name('session-info');
        Route::get('my-classes',        [TeacherDashboardWidgetController::class, 'myClasses'])->name('my-classes');
        Route::get('attendance-today',  [TeacherDashboardWidgetController::class, 'attendanceToday'])->name('attendance-today');
        Route::get('attendance-trend',  [TeacherDashboardWidgetController::class, 'attendanceTrend'])->name('attendance-trend');
        Route::get('access-links',      [TeacherDashboardWidgetController::class, 'accessLinks'])->name('access-links');
    });
});

// Student Dashboard Widget API
Route::middleware(['auth:api'])->prefix('student')->name('student.')->group(function () {
    Route::prefix('dashboard')->name('dashboard.')->group(function () {
        Route::get('session-info',        [StudentDashboardWidgetController::class, 'sessionInfo'])->name('session-info');
        Route::get('my-results',          [StudentDashboardWidgetController::class, 'myResults'])->name('my-results');
        Route::get('attendance-summary',  [StudentDashboardWidgetController::class, 'attendanceSummary'])->name('attendance-summary');
        Route::get('access-links',        [StudentDashboardWidgetController::class, 'accessLinks'])->name('access-links');
    });
});

// Guardian Dashboard Widget API
Route::middleware(['auth:api'])->prefix('guardian')->name('guardian.')->group(function () {
    Route::prefix('dashboard')->name('dashboard.')->group(function () {
        Route::get('session-info',  [GuardianDashboardWidgetController::class, 'sessionInfo'])->name('session-info');
        Route::get('my-wards',      [GuardianDashboardWidgetController::class, 'myWards'])->name('my-wards');
        Route::get('fee-summary',   [GuardianDashboardWidgetController::class, 'feeSummary'])->name('fee-summary');
        Route::get('access-links',  [GuardianDashboardWidgetController::class, 'accessLinks'])->name('access-links');
    });
});