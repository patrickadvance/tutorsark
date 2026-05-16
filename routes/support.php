<?php

use App\Http\Controllers\Support\SupportDocumentController;
use App\Http\Controllers\Support\SupportTicketController;
use App\Http\Controllers\Support\TicketReplyController;
use Illuminate\Support\Facades\Route;

Route::prefix('support')
    ->name('support.')
    ->group(function () {
        Route::prefix('tickets')->name('tickets.')->group(function () {
            Route::get('/', [SupportTicketController::class, 'index'])->name('index');
            Route::post('/', [SupportTicketController::class, 'store'])->name('store');
            Route::get('/{ticket}', [SupportTicketController::class, 'show'])->name('show');
            Route::patch('/{ticket}', [SupportTicketController::class, 'update'])->name('update');

            Route::post('/{ticket}/replies', [TicketReplyController::class, 'store'])->name('replies.store');
            Route::delete('/{ticket}/replies/{reply}', [TicketReplyController::class, 'destroy'])->name('replies.destroy');

            Route::get('/attachments/{document}/download', [SupportDocumentController::class, 'download'])->name('attachments.download');
        });
    });
