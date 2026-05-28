<?php

use App\Features\LibraryManagement;
use App\Modules\School\LibraryManagement\Http\Controllers\Api\AvailableCopiesController;
use App\Modules\School\LibraryManagement\Http\Controllers\Api\LibraryBooksController;
use App\Modules\School\LibraryManagement\Http\Controllers\Api\LibraryMembersController;
use App\Modules\School\LibraryManagement\Http\Controllers\BookCopyController;
use App\Modules\School\LibraryManagement\Http\Controllers\BookController;
use App\Modules\School\LibraryManagement\Http\Controllers\BookLoanController;
use App\Modules\School\LibraryManagement\Http\Controllers\BookReservationController;
use App\Modules\School\LibraryManagement\Http\Controllers\LibraryController;
use App\Modules\School\LibraryManagement\Http\Controllers\LibraryDashboardController;
use App\Modules\School\LibraryManagement\Http\Controllers\LibraryMemberController;
use Illuminate\Support\Facades\Route;
use Laravel\Pennant\Middleware\EnsureFeaturesAreActive;

Route::middleware(['auth', 'verified', EnsureFeaturesAreActive::using(LibraryManagement::class)])
    ->prefix('library-management')
    ->name('library-management.')
    ->group(function () {

        // Libraries
        Route::resource('libraries', LibraryController::class)
            ->except(['create', 'edit', 'show']);

        // Global loan index (all libraries)
        Route::get('loans', [BookLoanController::class, 'allLoans'])
            ->name('loans.index');

        // Global reservation index (all libraries)
        Route::get('reservations', [BookReservationController::class, 'allReservations'])
            ->name('reservations.index');

        // Per-library nested routes
        Route::prefix('libraries/{library}')
            ->name('libraries.')
            ->group(function () {

                // Dashboard (library show page)
                Route::get('', LibraryDashboardController::class)
                    ->name('show');

                // Books (show is at /library-management/books/{book})
                Route::resource('books', BookController::class)
                    ->except(['create', 'edit', 'show']);

                // Book Copies (nested under book)
                Route::resource('books/{book}/copies', BookCopyController::class)
                    ->only(['index', 'store', 'update', 'destroy'])
                    ->parameters(['copies' => 'copy']);

                // Copy status change
                Route::patch('books/{book}/copies/{copy}/change-status', [BookCopyController::class, 'changeStatus'])
                    ->name('copies.change-status');

                // Loans
                Route::get('loans', [BookLoanController::class, 'index'])
                    ->name('loans.index');

                Route::post('loans', [BookLoanController::class, 'store'])
                    ->name('loans.store');

                Route::patch('loans/{loan}/return', [BookLoanController::class, 'return'])
                    ->name('loans.return');

                Route::patch('loans/{loan}/waive-fine', [BookLoanController::class, 'waiveFine'])
                    ->name('loans.waive-fine');

                // Reservations
                Route::resource('reservations', BookReservationController::class)
                    ->only(['index', 'store']);

                Route::patch('reservations/{reservation}/cancel', [BookReservationController::class, 'cancel'])
                    ->name('reservations.cancel');

                // API search endpoints (JSON)
                Route::get('api/books', LibraryBooksController::class)->name('api.books');
                Route::get('api/copies', AvailableCopiesController::class)->name('api.copies');
                Route::get('api/members', LibraryMembersController::class)->name('api.members');

                // Per-library members
                Route::get('members', [LibraryMemberController::class, 'libraryIndex'])
                    ->name('members.index');

                Route::post('members', [LibraryMemberController::class, 'store'])
                    ->name('members.store');
            });

        // Flat book show (cleaner URL without library slug)
        Route::get('books/{book}', [BookController::class, 'show'])
            ->name('books.show');

        // Flat book genre update
        Route::patch('books/{book}/genres', [BookController::class, 'updateGenres'])
            ->name('books.update-genres');

        // Global books catalog
        Route::get('books', [BookController::class, 'catalog'])
            ->name('books.catalog');

        // Library Members — school-wide view (no creation — use library-scoped route)
        Route::resource('members', LibraryMemberController::class)
            ->except(['create', 'edit', 'store']);
    });
