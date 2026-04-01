<?php

use App\Features\AttendanceManagement;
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

        // ── ID card QR check-in (primary scanner endpoint) ────────────────────
        Route::post(
            'scanner/id-card-checkin',
            [AttendanceController::class, 'idCardCheckin']
        )->name('scanner.id-card-checkin');

        // ── QR check-in: scanned by teacher, marks student present today ─────
        Route::post(
            'academic-students/{academic_student}/qr-checkin',
            [AttendanceController::class, 'checkin']
        )->name('academic-students.attendance.checkin');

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
    });
