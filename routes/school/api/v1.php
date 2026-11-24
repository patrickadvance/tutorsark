<?php

declare(strict_types=1);

use App\Http\Controllers\Api\V1\AcademicClassController;
use App\Http\Controllers\Api\V1\AnnouncementController;
use App\Http\Controllers\Api\V1\AttendanceController;
use App\Http\Controllers\Api\V1\AuditLogController;
use App\Http\Controllers\Api\V1\AuthTokenController;
use App\Http\Controllers\Api\V1\InvoiceController;
use App\Http\Controllers\Api\V1\MeController;
use App\Http\Controllers\Api\V1\PupilController;
use App\Http\Controllers\Api\V1\ScoreController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| REST API v1 — {school}.{APP_DOMAIN}/api/v1
|--------------------------------------------------------------------------
|
| Tenancy is resolved from the domain (route group in TenancyServiceProvider), so every
| query is scoped to the school by the application (BelongsToTenant) and by PostgreSQL RLS.
|
| Authentication: Laravel Sanctum. First-party browser requests use the session cookie;
| other clients send `Authorization: Bearer <token>` obtained from POST /auth/token or
| the developer settings page.
|
| Authorisation layers, in order:
|   school.member  → the user belongs to this school (blocks cross-school token reuse)
|   token.ability  → GET needs the token's `read` ability, writes need `write`
|   policies       → role permissions (RBAC) and resource-level ownership
|
*/

Route::post('auth/token', [AuthTokenController::class, 'store'])
    ->middleware('throttle:api-token')
    ->name('auth.token.store');

Route::middleware(['audit.denials', 'auth:sanctum', 'school.member', 'token.ability', 'throttle:api-v1'])->group(function () {
    Route::delete('auth/token', [AuthTokenController::class, 'destroy'])->name('auth.token.destroy');
    Route::get('me', MeController::class)->name('me');

    // Audit trail (read-only)
    Route::get('audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');

    // Enrolment
    Route::get('classes', [AcademicClassController::class, 'index'])->name('classes.index');
    Route::get('pupils', [PupilController::class, 'index'])->name('pupils.index');
    Route::post('pupils', [PupilController::class, 'store'])->name('pupils.store');
    Route::get('pupils/{pupil}', [PupilController::class, 'show'])->name('pupils.show');

    // Attendance
    Route::get('classes/{academicClass}/attendance', [AttendanceController::class, 'index'])->name('attendance.index');
    Route::post('classes/{academicClass}/attendance', [AttendanceController::class, 'store'])->name('attendance.store');

    // Grading
    Route::get('classes/{academicClass}/subjects/{subject}/terms/{term}/scores', [ScoreController::class, 'index'])->name('scores.index');
    Route::put('classes/{academicClass}/subjects/{subject}/terms/{term}/scores', [ScoreController::class, 'update'])->name('scores.update');

    // Fees
    Route::get('invoices', [InvoiceController::class, 'index'])->name('invoices.index');
    Route::get('invoices/{invoice}', [InvoiceController::class, 'show'])->name('invoices.show');

    // Communication
    Route::get('announcements', [AnnouncementController::class, 'index'])->name('announcements.index');
    Route::post('announcements', [AnnouncementController::class, 'store'])->name('announcements.store');
    Route::get('announcements/{announcement}', [AnnouncementController::class, 'show'])->name('announcements.show');
});
