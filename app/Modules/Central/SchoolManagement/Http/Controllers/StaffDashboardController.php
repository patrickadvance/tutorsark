<?php

namespace App\Modules\Central\SchoolManagement\Http\Controllers;

use App\Enums\DeveloperAccessApplicationStatus;
use App\Enums\InvoiceStatus;
use App\Enums\SubscriptionStatus;
use App\Http\Controllers\Controller;
use App\Models\DeveloperAccessApplication;
use App\Models\School;
use App\Models\Subscription;
use App\Models\SubscriptionInvoice;
use App\Models\User;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

class StaffDashboardController extends Controller
{
    public function __invoke(): Response
    {
        $now = Carbon::now();

        // ── Schools ──────────────────────────────────────────────────────
        $allSchools     = School::withTrashed()->count();
        $activeSchools  = School::whereNull('deleted_at')->count();
        $newThisMonth   = School::whereNull('deleted_at')
            ->whereBetween('created_at', [$now->copy()->startOfMonth(), $now->copy()->endOfMonth()])
            ->count();

        // ── Users ────────────────────────────────────────────────────────
        $totalUsers = User::withoutSchoolScope()->count();

        // ── Subscriptions ────────────────────────────────────────────────
        $activeSubscriptions  = Subscription::whereIn('status', [
            SubscriptionStatus::ACTIVE,
            SubscriptionStatus::TRIAL,
            SubscriptionStatus::GRACE,
        ])->count();

        $expiringSubscriptions = Subscription::whereIn('status', [
            SubscriptionStatus::ACTIVE,
            SubscriptionStatus::TRIAL,
        ])
        ->whereBetween('ends_at', [$now, $now->copy()->addDays(30)])
        ->count();

        // ── Invoices ─────────────────────────────────────────────────────
        $pendingInvoices       = SubscriptionInvoice::where('status', InvoiceStatus::PENDING)->count();
        $overdueInvoices       = SubscriptionInvoice::where('status', InvoiceStatus::OVERDUE)->count();

        $revenueThisMonth = (float) SubscriptionInvoice::where('status', InvoiceStatus::PAID)
            ->whereBetween('paid_at', [$now->copy()->startOfMonth(), $now->copy()->endOfMonth()])
            ->sum('total');

        $totalRevenue = (float) SubscriptionInvoice::where('status', InvoiceStatus::PAID)->sum('total');

        // ── Developer Access ─────────────────────────────────────────────
        $pendingDevApps = DeveloperAccessApplication::where('status', DeveloperAccessApplicationStatus::PENDING)->count();

        // ── Recent Schools ───────────────────────────────────────────────
        $recentSchools = School::with(['subscription.plan:id,name'])
            ->orderByDesc('created_at')
            ->limit(5)
            ->get()
            ->map(fn (School $s) => [
                'id'         => $s->id,
                'uuid'       => $s->uuid,
                'name'       => $s->name,
                'logo'       => $s->logo,
                'email'      => $s->email,
                'created_at' => $s->created_at->toISOString(),
                'plan'       => $s->subscription?->plan?->name,
            ]);

        // ── Recent Subscriptions ─────────────────────────────────────────
        $recentSubscriptions = Subscription::with(['school:id,name', 'plan:id,name'])
            ->latest()
            ->limit(5)
            ->get()
            ->map(fn (Subscription $sub) => [
                'id'           => $sub->id,
                'uuid'         => $sub->uuid,
                'school'       => $sub->school?->name ?? '—',
                'plan'         => $sub->plan?->name   ?? '—',
                'status'       => $sub->status->value,
                'status_label' => $sub->status->label(),
                'status_variant' => $sub->status->badgeVariant(),
                'amount'       => (float) $sub->amount,
                'currency'     => $sub->currency,
                'ends_at'      => $sub->ends_at?->toISOString(),
                'created_at'   => $sub->created_at->toISOString(),
            ]);

        return Inertia::render('staff/Dashboard', [
            'stats' => [
                'schools' => [
                    'total'       => $allSchools,
                    'active'      => $activeSchools,
                    'newThisMonth' => $newThisMonth,
                ],
                'users' => [
                    'total' => $totalUsers,
                ],
                'subscriptions' => [
                    'active'   => $activeSubscriptions,
                    'expiring' => $expiringSubscriptions,
                ],
                'invoices' => [
                    'pending'        => $pendingInvoices,
                    'overdue'        => $overdueInvoices,
                    'revenueMonth'   => $revenueThisMonth,
                    'revenueTotal'   => $totalRevenue,
                ],
                'developerApps' => [
                    'pending' => $pendingDevApps,
                ],
            ],
            'recentSchools'       => $recentSchools,
            'recentSubscriptions' => $recentSubscriptions,
        ]);
    }
}
