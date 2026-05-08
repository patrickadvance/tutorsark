<?php

use App\Features\SubscriptionManagement;
use App\Modules\School\SubscriptionManagement\Http\Controllers\SchoolSubscriptionController;
use Illuminate\Support\Facades\Route;
use Laravel\Pennant\Middleware\EnsureFeaturesAreActive;

Route::middleware(['auth', 'verified', EnsureFeaturesAreActive::using(SubscriptionManagement::class)])
    ->prefix('subscription-management')
    ->name('subscription-management.')
    ->group(function () {
        // Subscriptions - view and manage active/history
        Route::get('/subscriptions', [SchoolSubscriptionController::class, 'index'])
            ->name('subscriptions.index');

        // Plans - browse and subscribe
        Route::get('/plans', [SchoolSubscriptionController::class, 'plans'])
            ->name('plans.index');
        Route::post('/plans/subscribe', [SchoolSubscriptionController::class, 'subscribe'])
            ->name('plans.subscribe');
        Route::post('/plans/switch', [SchoolSubscriptionController::class, 'switchPlan'])
            ->name('plans.switch');

        // Subscription Invoices - view all invoices
        Route::get('/invoices', [SchoolSubscriptionController::class, 'invoices'])
            ->name('subscription-invoices.index');

        // Invoice Payment (Paystack)
        Route::post('/invoices/{invoice}/pay', [SchoolSubscriptionController::class, 'initiatePayment'])
            ->name('subscription-invoices.pay');
        Route::get('/invoices/{invoice}/pay/callback', [SchoolSubscriptionController::class, 'verifyPayment'])
            ->name('subscription-invoices.pay.callback');

        // Subscription Actions
        Route::post('/subscriptions/{subscription}/renew', [SchoolSubscriptionController::class, 'renew'])
            ->name('subscriptions.renew');
        Route::patch('/subscriptions/{subscription}/auto-renew', [SchoolSubscriptionController::class, 'toggleAutoRenew'])
            ->name('subscriptions.auto-renew');
    });
