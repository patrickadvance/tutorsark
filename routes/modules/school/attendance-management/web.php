<?php

use App\Features\AttendanceManagement;
use App\Http\Controllers\CalendarEventController;
use App\Modules\School\AttendanceManagement\Http\Controllers\AttendanceController;
use App\Modules\School\AttendanceManagement\Http\Controllers\AttendanceDashboardController;
use App\Modules\School\AttendanceManagement\Http\Controllers\StaffAttendanceController;
use Illuminate\Support\Facades\Route;
use Laravel\Pennant\Middleware\EnsureFeaturesAreActive;

Route::middleware(['auth', 'verified', EnsureFeaturesAreActive::using(AttendanceManagement::class)])
    ->prefix('attendance-management')
    ->name('attendance-management.')
    ->group(function () {

        // ── Overview: all classes with attendance stats ───────────────────────
        Route::get(
            'dashboard',
            [AttendanceDashboardController::class, 'index']
        )->name('dashboard.index');

        // ── Take attendance (class-scoped, date via query param) ─────────────
        Route::get(
            'academic-classes/{academic_class}/attendance',
            [AttendanceController::class, 'index']
        )->name('academic-classes.attendance.index');

        // ── Save attendance ───────────────────────────────────────────────────
        Route::post(
            'academic-classes/{academic_class}/attendance',
            [AttendanceController::class, 'store']
        )->name('academic-classes.attendance.store');

        // ── Per-student summary ───────────────────────────────────────────────
        Route::get(
            'academic-classes/{academic_class}/attendance/summary',
            [AttendanceController::class, 'summary']
        )->name('academic-classes.attendance.summary');

        // ── Dedicated QR scanner page ────────────────────────────────────────
        Route::get(
            'scanner',
            [AttendanceController::class, 'scanner']
        )->name('scanner.index');

        // ── Scanner check-in: accepts qr_code (card_number) or rfid_uid ──────
        Route::post(
            'scanner/checkin',
            [AttendanceController::class, 'checkin']
        )->name('scanner.checkin');

        // ── Staff QR check-in ─────────────────────────────────────────────────
        Route::post(
            'staff/{staff}/qr-checkin',
            [StaffAttendanceController::class, 'checkin']
        )->name('staff.attendance.checkin');

        // ── Staff attendance (department-scoped) ─────────────────────────────
        Route::get(
            'departments/{department}/attendance',
            [StaffAttendanceController::class, 'index']
        )->name('departments.attendance.index');

        Route::post(
            'departments/{department}/attendance',
            [StaffAttendanceController::class, 'store']
        )->name('departments.attendance.store');

        Route::get(
            'departments/{department}/attendance/summary',
            [StaffAttendanceController::class, 'summary']
        )->name('departments.attendance.summary');

        // ── School Calendar ───────────────────────────────────────────────────
        Route::resource('calendar-events', CalendarEventController::class, [
            'only' => ['index', 'store', 'update', 'destroy'],
        ]);
    });
