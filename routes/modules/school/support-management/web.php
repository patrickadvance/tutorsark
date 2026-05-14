<?php

use App\Features\SupportManagement;
use App\Modules\Universal\SupportManagement\Http\Controllers\SupportDocumentController;
use App\Modules\Universal\SupportManagement\Http\Controllers\SupportTicketController;
use App\Modules\Universal\SupportManagement\Http\Controllers\TicketReplyController;
use Illuminate\Support\Facades\Route;
use Laravel\Pennant\Middleware\EnsureFeaturesAreActive;

Route::middleware([EnsureFeaturesAreActive::using(SupportManagement::class)])
    ->prefix('support')
    ->name('support-management.')
    ->group(function () {

        // ── Tickets ───────────────────────────────────────────────────────────
        Route::prefix('tickets')->name('tickets.')->group(function () {
            Route::get('/',         [SupportTicketController::class, 'index'] )->name('index');
            Route::post('/',        [SupportTicketController::class, 'store'] )->name('store');
            Route::get('/{ticket}', [SupportTicketController::class, 'show'] )->name('show');
            Route::patch('/{ticket}', [SupportTicketController::class, 'update'])->name('update');

            // Replies (nested under ticket)
            Route::post('/{ticket}/replies', [TicketReplyController::class, 'store'])  ->name('replies.store');
            Route::delete('/{ticket}/replies/{reply}', [TicketReplyController::class, 'destroy'])->name('replies.destroy');

            // Attachment download
            Route::get('/attachments/{document}/download', [SupportDocumentController::class, 'download'])->name('attachments.download');
        });
    });
