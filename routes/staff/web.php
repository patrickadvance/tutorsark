<?php

use App\Http\Controllers\Staff\DeveloperAccessApplicationController;
use App\Http\Controllers\Staff\PlatformRoleController;
use App\Http\Controllers\Staff\PlatformUserController;
use App\Http\Controllers\Staff\SchoolController;
use App\Http\Controllers\Staff\StaffDashboardController;
use App\Http\Controllers\Staff\StaffMemberController;
use App\Http\Controllers\Staff\Subscription\InvoiceController;
use App\Http\Controllers\Staff\Subscription\PaymentController;
use App\Http\Controllers\Staff\Subscription\PlanController;
use App\Http\Controllers\Staff\Subscription\SubscriptionController;
use App\Http\Controllers\Staff\SupportTicketController;
use App\Http\Controllers\Staff\TicketReplyController;
use App\Http\Controllers\Support\SupportDocumentController;
use App\Http\Controllers\Support\TicketCategoryController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

/*
|--------------------------------------------------------------------------
| Staff (Platform) Web Routes — staff.tutorsark.test
|--------------------------------------------------------------------------
|
| These routes are ONLY registered on the STAFF_DOMAIN central host.
| Every route here is protected by:
|   - web session middleware
|   - auth (central guard)
|   - staff.only  (EnsureIsPlatformStaff — platform roles only)
|
*/

Route::get('/', function () {
    return redirect()->route('staff.dashboard');
})->name('home');

Route::middleware(['auth', 'staff.only'])->group(function () {

    Route::get('dashboard', StaffDashboardController::class)->name('dashboard');

    // ── School Management ────────────────────────────────────────────────

    Route::prefix('schools')->name('schools.')->group(function () {
        Route::get('/',              [SchoolController::class, 'index']  )->name('index');
        Route::get('/{school}',      [SchoolController::class, 'show']   )->name('show');
        Route::post('/{school}/restore', [SchoolController::class, 'restore'])->withTrashed()->name('restore');
    });

    // ── Platform Users ───────────────────────────────────────────────────

    Route::prefix('users')->name('users.')->group(function () {
        Route::get('/',          [PlatformUserController::class, 'index'])->name('index');
        Route::get('/{user}',    [PlatformUserController::class, 'show'] )->name('show');
    });

    // ── Platform Roles ───────────────────────────────────────────────────

    Route::prefix('platform-roles')->name('platform-roles.')->group(function () {
        Route::get('/',                    [PlatformRoleController::class, 'index'] )->name('index');
        Route::get('/{role}',              [PlatformRoleController::class, 'show']  )->name('show');
        Route::patch('/{role}',            [PlatformRoleController::class, 'update'])->name('update');
        Route::post('/{role}/reset',       [PlatformRoleController::class, 'reset'] )->name('reset');
    });

    // ── Platform Staff Members ───────────────────────────────────────────

    Route::prefix('staff-members')->name('staff-members.')->group(function () {
        Route::get('/',                       [StaffMemberController::class, 'index']  )->name('index');
        Route::get('/create',                 [StaffMemberController::class, 'create'] )->name('create');
        Route::post('/',                      [StaffMemberController::class, 'store']  )->name('store');
        Route::get('/{staffMember}',          [StaffMemberController::class, 'show']   )->name('show');
        Route::patch('/{staffMember}',        [StaffMemberController::class, 'update'] )->name('update');
        Route::delete('/{staffMember}',       [StaffMemberController::class, 'destroy'])->name('destroy');
    });

    // ── Subscription Management ──────────────────────────────────────────

    Route::prefix('plans')->name('plans.')->group(function () {
        Route::get('/',               [PlanController::class, 'index']  )->name('index');
        Route::get('/create',         [PlanController::class, 'create'] )->name('create');
        Route::post('/',              [PlanController::class, 'store']  )->name('store');
        Route::get('/{plan}/edit',    [PlanController::class, 'edit']   )->name('edit');
        Route::patch('/{plan}',       [PlanController::class, 'update'] )->name('update');
        Route::delete('/{plan}',      [PlanController::class, 'destroy'])->name('destroy');
        Route::post('/{plan}/restore',[PlanController::class, 'restore'])->withTrashed()->name('restore');
    });

    Route::prefix('subscriptions')->name('subscriptions.')->group(function () {
        Route::get('/',                            [SubscriptionController::class, 'index']  )->name('index');
        Route::post('/',                           [SubscriptionController::class, 'store']  )->name('store');
        Route::get('/{subscription}',              [SubscriptionController::class, 'show']   )->name('show');
        Route::patch('/{subscription}',            [SubscriptionController::class, 'update'] )->name('update');
        Route::post('/{subscription}/cancel',      [SubscriptionController::class, 'cancel'] )->name('cancel');
    });

    Route::prefix('invoices')->name('invoices.')->group(function () {
        Route::get('/',             [InvoiceController::class, 'index'] )->name('index');
        Route::get('/{invoice}',    [InvoiceController::class, 'show']  )->name('show');
        Route::patch('/{invoice}',  [InvoiceController::class, 'update'])->name('update');
    });

    Route::prefix('payments')->name('payments.')->group(function () {
        Route::get('/',             [PaymentController::class, 'index'])->name('index');
        Route::get('/{payment}',    [PaymentController::class, 'show'] )->name('show');
    });

    // ── Support Management ───────────────────────────────────────────────

    Route::prefix('support/tickets')->name('support.tickets.')->group(function () {
        Route::get('/',                              [SupportTicketController::class, 'index']         )->name('index');
        Route::get('/{ticket}',                      [SupportTicketController::class, 'show']          )->name('show');
        Route::patch('/{ticket}/status',             [SupportTicketController::class, 'changeStatus']  )->name('status');
        Route::patch('/{ticket}/priority',           [SupportTicketController::class, 'changePriority'])->name('priority');
        Route::patch('/{ticket}/assign',             [SupportTicketController::class, 'assign']        )->name('assign');
        Route::post('/{ticket}/replies',             [TicketReplyController::class,   'store']         )->name('replies.store');
        Route::delete('/{ticket}/replies/{reply}',   [TicketReplyController::class,   'destroy']       )->name('replies.destroy');
        // Attachment download
        Route::get('/attachments/{document}/download', [SupportDocumentController::class, 'download'])->name('attachments.download');
    });

    Route::prefix('support/ticket-categories')->name('support.ticket-categories.')->group(function () {
        Route::get('/',                 [TicketCategoryController::class, 'index']  )->name('index');
        Route::post('/',                [TicketCategoryController::class, 'store']  )->name('store');
        Route::patch('/{ticketCategory}',[TicketCategoryController::class, 'update'])->name('update');
        Route::delete('/{ticketCategory}',[TicketCategoryController::class, 'destroy'])->name('destroy');
    });

    Route::prefix('developer-access-applications')
    ->name('developer-access-applications.')
    ->group(function () {
        Route::get('/', [DeveloperAccessApplicationController::class, 'index'])
            ->name('index');

        Route::get('/{application}', [DeveloperAccessApplicationController::class, 'show'])
            ->name('show');

        Route::post('/{application}/approve', [DeveloperAccessApplicationController::class, 'approve'])
            ->name('approve');

        Route::post('/{application}/reject', [DeveloperAccessApplicationController::class, 'reject'])
            ->name('reject');
    });

});
