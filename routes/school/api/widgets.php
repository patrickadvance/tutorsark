<?php

declare(strict_types=1);

use App\Http\Controllers\School\Api\Widgets\Admin\AttendanceSummaryWidget;
use App\Http\Controllers\School\Api\Widgets\Admin\AttendanceTrendWidget;
use App\Http\Controllers\School\Api\Widgets\Admin\AdmissionPipelineWidget;
use App\Http\Controllers\School\Api\Widgets\Admin\ClassCountWidget;
use App\Http\Controllers\School\Api\Widgets\Admin\FeeCollectionByTermWidget;
use App\Http\Controllers\School\Api\Widgets\Admin\FeeOverviewWidget;
use App\Http\Controllers\School\Api\Widgets\Admin\PendingAdmissionsCountWidget;
use App\Http\Controllers\School\Api\Widgets\Admin\RecentAdmissionsWidget;
use App\Http\Controllers\School\Api\Widgets\Admin\SchoolStatsWidget;
use App\Http\Controllers\School\Api\Widgets\Admin\StaffCountWidget;
use App\Http\Controllers\School\Api\Widgets\Admin\StaffOverviewWidget;
use App\Http\Controllers\School\Api\Widgets\Admin\StudentCountWidget;
use App\Http\Controllers\School\Api\Widgets\Admin\UpcomingEventsWidget;
use App\Http\Controllers\School\Api\Widgets\Guardian\FeeStatusWidget;
use App\Http\Controllers\School\Api\Widgets\Guardian\WardAttendanceWidget;
use App\Http\Controllers\School\Api\Widgets\Guardian\WardProgressWidget;
use App\Http\Controllers\School\Api\Widgets\Student\MyAttendanceWidget;
use App\Http\Controllers\School\Api\Widgets\Student\MyFeesWidget;
use App\Http\Controllers\School\Api\Widgets\Student\MyResultsWidget;
use App\Http\Controllers\School\Api\Widgets\Student\MyTimetableWidget;
use App\Http\Controllers\School\Api\Widgets\Teacher\MyClassesWidget;
use App\Http\Controllers\School\Api\Widgets\Teacher\TeacherAttendanceSummaryWidget;
use App\Http\Controllers\School\Api\Widgets\Teacher\TeacherTimetableWidget;
use Illuminate\Support\Facades\Route;

// ─── Dashboard Widget API ─────────────────────────────────────────────────────
Route::middleware(['auth:api', 'verified'])
    ->prefix('widgets')
    ->name('widgets.')
    ->group(function () {
        // Admin — overview
        Route::get('school-stats',           SchoolStatsWidget::class)->name('school-stats.index');
        Route::get('fee-overview',           FeeOverviewWidget::class)->name('fee-overview.index');
        Route::get('attendance-summary',     AttendanceSummaryWidget::class)->name('attendance-summary.index');
        Route::get('admission-pipeline',     AdmissionPipelineWidget::class)->name('admission-pipeline.index');
        Route::get('recent-admissions',      RecentAdmissionsWidget::class)->name('recent-admissions.index');
        Route::get('fee-collection-by-term', FeeCollectionByTermWidget::class)->name('fee-collection-by-term.index');
        Route::get('upcoming-events',        UpcomingEventsWidget::class)->name('upcoming-events.index');
        Route::get('staff-overview',         StaffOverviewWidget::class)->name('staff-overview.index');

        // Admin — stat (sm) widgets
        Route::get('student-count',           StudentCountWidget::class)->name('student-count.index');
        Route::get('staff-count',             StaffCountWidget::class)->name('staff-count.index');
        Route::get('class-count',             ClassCountWidget::class)->name('class-count.index');
        Route::get('pending-admissions-count', PendingAdmissionsCountWidget::class)->name('pending-admissions-count.index');

        // Admin — chart widgets
        Route::get('attendance-trend',        AttendanceTrendWidget::class)->name('attendance-trend.index');

        // Teacher
        Route::get('my-classes',                  MyClassesWidget::class)->name('my-classes.index');
        Route::get('teacher-timetable',           TeacherTimetableWidget::class)->name('teacher-timetable.index');
        Route::get('teacher-attendance-summary',  TeacherAttendanceSummaryWidget::class)->name('teacher-attendance-summary.index');

        // Student
        Route::get('my-timetable',               MyTimetableWidget::class)->name('my-timetable.index');
        Route::get('my-results',                 MyResultsWidget::class)->name('my-results.index');
        Route::get('my-attendance',              MyAttendanceWidget::class)->name('my-attendance.index');
        Route::get('my-fees',                    MyFeesWidget::class)->name('my-fees.index');

        // Guardian
        Route::get('ward-progress',              WardProgressWidget::class)->name('ward-progress.index');
        Route::get('fee-status',                 FeeStatusWidget::class)->name('fee-status.index');
        Route::get('ward-attendance',            WardAttendanceWidget::class)->name('ward-attendance.index');
    });
