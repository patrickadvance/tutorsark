<?php

use App\Features\ClassManagement;
use App\Features\TimetableManagement;
use App\Modules\School\ClassManagement\Http\Controllers\AcademicClassController;
use App\Modules\School\TimetableManagement\Http\Controllers\TimetableController;
use App\Modules\School\TimetableManagement\Http\Controllers\PeriodController;
use App\Modules\School\ClassManagement\Http\Controllers\AcademicClassFeesController;
use App\Modules\School\ClassManagement\Http\Controllers\AcademicClassStudentsController;
use App\Modules\School\ClassManagement\Http\Controllers\ClassArmController;
use App\Modules\School\ClassManagement\Http\Controllers\ClassRoomController;
use App\Modules\School\ClassManagement\Http\Controllers\DivisionController;
use App\Modules\School\ClassManagement\Http\Controllers\DivisionHeadController;
use App\Modules\School\ClassManagement\Http\Controllers\SchoolClassController;
use App\Modules\School\ClassManagement\Http\Controllers\SubjectAllocationController;
use App\Modules\School\ClassManagement\Http\Controllers\SubjectAllocationTextbookController;
use App\Modules\School\ResultManagement\Http\Controllers\ScoreController;
use App\Modules\School\ResultManagement\Http\Controllers\ScoreTypeController;
use App\Modules\School\ResultManagement\Http\Controllers\StudentResultController;
use App\Modules\School\ResultManagement\Http\Controllers\SubjectResultController;
use Illuminate\Support\Facades\Route;
use Laravel\Pennant\Middleware\EnsureFeaturesAreActive;

Route::middleware(['auth', 'verified', EnsureFeaturesAreActive::using(ClassManagement::class)])
    ->prefix('class-management')
    ->name('class-management.')
    ->group(function () {

        // ── Divisions ──────────────────────────────────────────────────────────
        Route::resource('divisions', DivisionController::class)
            ->only(['index', 'show', 'store', 'update']);

        Route::get('divisions/{division}/classes', [DivisionController::class, 'classes'])
            ->name('divisions.classes.index');

        // ── Division Heads (per session) ───────────────────────────────────────
        Route::post('divisions/{division}/heads', [DivisionHeadController::class, 'store'])
            ->name('divisions.heads.store');

        // ── Division Periods (bell schedule) ──────────────────────────────────
        Route::get('divisions/{division}/periods', [PeriodController::class, 'index'])
            ->name('divisions.periods.index');

        Route::post('divisions/{division}/periods', [PeriodController::class, 'store'])
            ->name('divisions.periods.store');

        Route::put('divisions/{division}/periods/{period}', [PeriodController::class, 'update'])
            ->name('divisions.periods.update');

        Route::delete('divisions/{division}/periods/{period}', [PeriodController::class, 'destroy'])
            ->name('divisions.periods.destroy');

        // ── School Classes ─────────────────────────────────────────────────────
        Route::resource('school-classes', SchoolClassController::class)
            ->only(['index', 'show', 'store', 'update']);

        // ── Class Arms ──────────────────────────────────────────────────
        Route::resource('class-arms', ClassArmController::class)
            ->only(['store', 'update']);

        // ── Class Rooms ────────────────────────────────────────────────────────
        Route::resource('class-rooms', ClassRoomController::class)
            ->only(['index', 'store', 'update']);

        Route::patch('class-rooms/{class_room}/status', [ClassRoomController::class, 'changeStatus'])
            ->name('class-rooms.change-status');

        // ── Academic Classes Global Index ──────────────────────────────────────
        Route::get('academic-classes', [AcademicClassController::class, 'index'])
            ->name('academic-classes.index');

        // ── Academic Classes (session-scoped store, shallow for show/update) ──
        Route::resource('sessions.academic-classes', AcademicClassController::class)
            ->shallow()
            ->only(['show', 'store', 'update']);

        // ── Academic Class Subjects ───────────────────────────────────────────
        Route::resource('academic-classes.subjects', SubjectAllocationController::class)
            ->only(['index', 'show', 'store', 'update', 'destroy']);

        // ── Subject Allocation Textbooks ──────────────────────────────────────
        Route::post(
            'academic-classes/{academic_class}/subjects/{subject}/textbooks',
            [SubjectAllocationTextbookController::class, 'store']
        )->name('academic-classes.subjects.textbooks.store');

        Route::delete(
            'academic-classes/{academic_class}/subjects/{subject}/textbooks/{textbook}',
            [SubjectAllocationTextbookController::class, 'destroy']
        )->name('academic-classes.subjects.textbooks.destroy');

        // ── Academic Class Students ───────────────────────────────────────────
        Route::get('academic-classes/{academic_class}/students', [AcademicClassStudentsController::class, 'index'])
            ->name('academic-classes.students.index');

        // ── Academic Class Fees ───────────────────────────────────────────────
        Route::get('academic-classes/{academic_class}/fees', [AcademicClassFeesController::class, 'index'])
            ->name('academic-classes.fees.index');
        Route::post('academic-classes/{academic_class}/fees/generate', [AcademicClassFeesController::class, 'generate'])
            ->name('academic-classes.fees.generate');

        // ── Score Sheet (class × subject × term) ─────────────────────────────
        // Entry-point redirect: resolves the first term and forwards to the term-scoped URL.
        // Used by the subjects page (and any link that doesn't yet know a specific term).
        Route::get('academic-classes/{academic_class}/subjects/{subject}/scores', [ScoreController::class, 'redirect'])
            ->name('academic-classes.subjects.scores.redirect');

        // Term-scoped score routes — term UUID lives in the URL, not the query string.
        Route::prefix('academic-classes/{academic_class}/subjects/{subject}/terms/{term}')
            ->group(function () {
                Route::get('scores', [ScoreController::class, 'index'])
                    ->name('academic-classes.subjects.scores.index');

                Route::post('scores/sync', [ScoreController::class, 'sync'])
                    ->name('academic-classes.subjects.scores.sync');

                Route::get('scores/template', [ScoreController::class, 'downloadTemplate'])
                    ->name('academic-classes.subjects.scores.template');

                Route::post('scores/upload', [ScoreController::class, 'importScores'])
                    ->name('academic-classes.subjects.scores.upload');

                // ── Subject Results (computed from scores) ────────────────────
                Route::get('results', [SubjectResultController::class, 'index'])
                    ->name('academic-classes.subjects.results.index');

                Route::post('results/compute', [SubjectResultController::class, 'compute'])
                    ->name('academic-classes.subjects.results.compute');

                Route::post('results/publish', [SubjectResultController::class, 'publish'])
                    ->name('academic-classes.subjects.results.publish');

                Route::post('results/unpublish', [SubjectResultController::class, 'unpublish'])
                    ->name('academic-classes.subjects.results.unpublish');
            });

        // ── Score Types ───────────────────────────────────────────────────────
        Route::resource('academic-classes.score-types', ScoreTypeController::class)
            ->only(['index', 'store', 'update', 'destroy']);

        Route::prefix('academic-classes/{academic_class}/terms/{term}')
            ->group(function () {
                Route::get('student-results', [StudentResultController::class, 'index'])
                    ->name('academic-classes.terms.student-results.index');

                Route::post('student-results/compute', [StudentResultController::class, 'compute'])
                    ->name('academic-classes.terms.student-results.compute');

                Route::post('student-results/publish', [StudentResultController::class, 'publish'])
                    ->name('academic-classes.terms.student-results.publish');

                // ── Per-student publish ───────────────────────────────────────
                Route::post('student-results/{student_result}/publish', [StudentResultController::class, 'publishStudent'])
                    ->name('academic-classes.terms.student-results.publishStudent');

                // ── Bulk teacher comments ─────────────────────────────────────
                Route::post('student-results/comments', [StudentResultController::class, 'saveAllComments'])
                    ->name('academic-classes.terms.student-results.comments');

                // ── Bulk division-head remarks ────────────────────────────────
                Route::post('student-results/division-head-comments', [StudentResultController::class, 'divisionHeadComments'])
                    ->name('academic-classes.terms.student-results.divisionHeadComments');

                // ── Individual student report card ────────────────────────────
                Route::get('student-results/{student_result}/report-card', [StudentResultController::class, 'reportCard'])
                    ->name('academic-classes.terms.student-results.reportCard');

                Route::get('student-results/{student_result}/download-report-card', [StudentResultController::class, 'downloadReportCard'])
                    ->name('academic-classes.terms.student-results.downloadReportCard');

                // ── Timetable ─────────────────────────────────────────────────────
                Route::get('timetable', [TimetableController::class, 'showForClass'])
                    ->middleware(EnsureFeaturesAreActive::using(TimetableManagement::class))
                    ->name('academic-classes.terms.timetable.show');

                Route::get('timetable/download', [TimetableController::class, 'download'])
                    ->middleware(EnsureFeaturesAreActive::using(TimetableManagement::class))
                    ->name('academic-classes.terms.timetable.download');
            });
    });
