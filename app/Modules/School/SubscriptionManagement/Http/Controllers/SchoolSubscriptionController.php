<?php

namespace App\Modules\School\SubscriptionManagement\Http\Controllers;

use App\Enums\BillingCycle;
use App\Enums\InvoicePaymentStatus;
use App\Enums\InvoiceStatus;
use App\Enums\SubscriptionStatus;
use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Models\School;
use App\Models\Subscription;
use App\Models\SubscriptionInvoice;
use App\Modules\School\SubscriptionManagement\Http\Requests\SubscribeRequest;
use App\Modules\School\SubscriptionManagement\Http\Requests\SwitchPlanRequest;
use App\Modules\School\SubscriptionManagement\Permissions\SchoolSubscriptionPermissions;
use App\Services\PaystackService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Response;

class SchoolSubscriptionController extends Controller
{
    /**
     * Get subscription permissions for the authenticated user.
     */
    private function getPermissions(Request $request): array
    {
        $user = $request->user();

        return [
            'canView' => $user?->hasPermissionTo(SchoolSubscriptionPermissions::VIEW_SUBSCRIPTION->value) ?? false,
            'canManage' => $user?->hasPermissionTo(SchoolSubscriptionPermissions::MANAGE_SUBSCRIPTION->value) ?? false,
        ];
    }

    public function index(Request $request): Response
    {
        abort_unless($request->user()?->hasPermissionTo(SchoolSubscriptionPermissions::VIEW_SUBSCRIPTION->value), 403);

        $school = School::query()->findOrFail((int) tenant('id'));

        $subscriptions = $school->subscriptions()
            ->with(['plan:id,name,slug'])
            ->latest()
            ->paginate(15)
            ->through(fn (Subscription $subscription) => [
                'id'                  => $subscription->id,
                'status'              => $subscription->status->value,
                'status_label'        => $subscription->status->label(),
                'status_variant'      => $subscription->status->badgeVariant(),
                'billing_cycle'       => $subscription->billing_cycle->value,
                'amount'              => (float) $subscription->amount,
                'currency'            => $subscription->currency,
                'trial_ends_at'       => $subscription->trial_ends_at?->toISOString(),
                'starts_at'           => $subscription->starts_at?->toISOString(),
                'ends_at'             => $subscription->ends_at?->toISOString(),
                'cancelled_at'        => $subscription->cancelled_at?->toISOString(),
                'cancellation_reason' => $subscription->cancellation_reason,
                'plan'                => $subscription->plan ? [
                    'id'   => $subscription->plan->id,
                    'name' => $subscription->plan->name,
                    'slug' => $subscription->plan->slug,
                ] : null,
            ]);

        $current = $school->subscription;
        $current?->loadCount([
            'invoices as unpaid_invoices_count' => fn ($q) => $q->whereIn('status', [InvoiceStatus::PENDING->value, InvoiceStatus::OVERDUE->value]),
        ]);
        $unpaidInvoice = $current?->invoices()
            ->whereIn('status', [InvoiceStatus::PENDING->value, InvoiceStatus::OVERDUE->value])
            ->latest()
            ->first(['id', 'total', 'currency']);

        return inertia('school/modules/subscription-management/Subscriptions', [
            'school' => [
                'id'   => (int) $school->id,
                'name' => (string) $school->name,
            ],
            'currentSubscription' => $current ? [
                'id'                   => $current->id,
                'status'               => $current->status->value,
                'status_label'         => $current->status->label(),
                'status_variant'       => $current->status->badgeVariant(),
                'billing_cycle'        => $current->billing_cycle->value,
                'amount'               => (float) $current->amount,
                'currency'             => $current->currency,
                'trial_ends_at'        => $current->trial_ends_at?->toISOString(),
                'starts_at'            => $current->starts_at?->toISOString(),
                'ends_at'              => $current->ends_at?->toISOString(),
                'grace_period_ends_at' => $current->grace_period_ends_at?->toISOString(),
                'cancelled_at'         => $current->cancelled_at?->toISOString(),
                'cancellation_reason'  => $current->cancellation_reason,
                'auto_renew'           => (bool) $current->auto_renew,
                'unpaid_invoices_count'    => (int) $current->unpaid_invoices_count,
                'unpaid_invoice_id'         => $unpaidInvoice?->id,
                'unpaid_invoice_amount'     => $unpaidInvoice ? (float) $unpaidInvoice->total : null,
                'unpaid_invoice_currency'   => $unpaidInvoice?->currency,
                'plan'                 => $current->plan ? [
                    'id'         => $current->plan->id,
                    'name'       => $current->plan->name,
                    'slug'       => $current->plan->slug,
                    'sort_order' => $current->plan->sort_order,
                ] : null,
            ] : null,
            'subscriptions' => $subscriptions,
            'statusOptions' => collect(SubscriptionStatus::cases())->map(fn (SubscriptionStatus $status) => [
                'value' => $status->value,
                'label' => $status->label(),
            ])->values(),
            'permissions' => $this->getPermissions($request),
        ]);
    }

    public function plans(Request $request): Response
    {
        abort_unless($request->user()?->hasPermissionTo(SchoolSubscriptionPermissions::VIEW_SUBSCRIPTION->value), 403);

        $school = School::query()->findOrFail((int) tenant('id'));

        $plans = Plan::query()
            ->active()
            ->with(['prices', 'modules:id,name,slug'])
            ->orderBy('sort_order')
            ->get()
            ->map(fn (Plan $plan) => [
                'id'          => $plan->id,
                'name'        => $plan->name,
                'slug'        => $plan->slug,
                'description' => $plan->description,
                'currency'    => $plan->currency,
                'trial_days'        => $plan->trial_days,
                'grace_period_days' => (int) $plan->grace_period_days,
                'limits'      => $plan->limits,
                'sort_order'  => (int) $plan->sort_order,
                'is_featured' => (bool) $plan->is_featured,
                'prices'      => $plan->prices->map(fn ($price) => [
                    'billing_cycle' => $price->billing_cycle->value,
                    'amount'        => (string) $price->amount,
                    'access_period' => (int) $price->access_period,
                    'percentage_saved' => (int) ($price->percentage_saved ?? 0),
                    'is_active' => (bool) ($price->is_active ?? true),
                ])->values(),
                'modules'     => $plan->modules->map(fn ($module) => [
                    'id' => (int) $module->id,
                    'name' => (string) $module->name,
                    'slug' => (string) $module->slug,
                ])->values(),
            ])
            ->values();

        $current = $school->subscription;

        $currentHasUnpaidInvoice = $current
            ? $current->invoices()
                ->whereIn('status', [InvoiceStatus::PENDING->value, InvoiceStatus::OVERDUE->value])
                ->exists()
            : false;

        return inertia('school/modules/subscription-management/Plans', [
            'school' => [
                'id'   => (int) $school->id,
                'name' => (string) $school->name,
            ],
            'currentSubscription' => $current ? [
                'id'                  => $current->id,
                'status'              => $current->status->value,
                'status_label'        => $current->status->label(),
                'status_variant'      => $current->status->badgeVariant(),
                'billing_cycle'       => $current->billing_cycle->value,
                'amount'              => (float) $current->amount,
                'currency'            => $current->currency,
                'trial_ends_at'       => $current->trial_ends_at?->toISOString(),
                'starts_at'           => $current->starts_at?->toISOString(),
                'ends_at'             => $current->ends_at?->toISOString(),
                'cancelled_at'        => $current->cancelled_at?->toISOString(),
                'cancellation_reason' => $current->cancellation_reason,
                'has_unpaid_invoice'  => $currentHasUnpaidInvoice,
                'plan'                => $current->plan ? [
                    'id'         => $current->plan->id,
                    'name'       => $current->plan->name,
                    'slug'       => $current->plan->slug,
                    'sort_order' => $current->plan->sort_order,
                ] : null,
            ] : null,
            'plans' => $plans,
            'billingCycles' => collect(BillingCycle::cases())->map(fn (BillingCycle $cycle) => [
                'value' => $cycle->value,
                'label' => $cycle->label(),
            ])->values(),
            'permissions' => $this->getPermissions($request),
        ]);
    }

    public function invoices(Request $request): Response
    {
        abort_unless($request->user()?->hasPermissionTo(SchoolSubscriptionPermissions::VIEW_SUBSCRIPTION->value), 403);

        $school = School::query()->findOrFail((int) tenant('id'));

        $invoices = SubscriptionInvoice::query()
            ->where('school_id', (int) $school->id)
            ->with(['subscription.plan:id,name,slug'])
            ->latest()
            ->paginate(15)
            ->through(fn (SubscriptionInvoice $invoice) => [
                'id'             => $invoice->id,
                'invoice_number' => $invoice->invoice_number,
                'status'         => $invoice->status->value,
                'status_label'   => $invoice->status->label(),
                'status_variant'  => $invoice->status->badgeVariant(),
                'charge_type'    => $invoice->charge_type->value,
                'total'          => (float) $invoice->total,
                'currency'       => $invoice->currency,
                'due_date'       => $invoice->due_date?->toISOString(),
                'paid_at'        => $invoice->paid_at?->toISOString(),
                'created_at'     => $invoice->created_at?->toISOString(),
                'subscription'   => $invoice->subscription ? [
                    'id'   => $invoice->subscription->id,
                    'plan' => $invoice->subscription->plan ? [
                        'name' => $invoice->subscription->plan->name,
                        'slug' => $invoice->subscription->plan->slug,
                    ] : null,
                ] : null,
            ]);

        return inertia('school/modules/subscription-management/Invoices', [
            'school' => [
                'id'   => (int) $school->id,
                'name' => (string) $school->name,
            ],
            'invoices' => $invoices,
            'statusOptions' => collect(InvoiceStatus::cases())->map(fn (InvoiceStatus $status) => [
                'value' => $status->value,
                'label' => $status->label(),
            ])->values(),
            'permissions' => $this->getPermissions($request),
        ]);
    }

    public function subscribe(SubscribeRequest $request): RedirectResponse
    {
        abort_unless($request->user()?->hasPermissionTo(SchoolSubscriptionPermissions::MANAGE_SUBSCRIPTION->value), 403);

        $validated = $request->validated();

        $school = School::query()->findOrFail((int) tenant('id'));

        if ($school->subscribed()) {
            return back()->with('error', 'Your school already has an active subscription.');
        }

        $plan = Plan::query()->active()->findOrFail($validated['plan_id']);
        $cycle = BillingCycle::from($validated['billing_cycle']);

        $startsAt = now();
        $status = $plan->trial_days > 0 ? SubscriptionStatus::TRIAL : SubscriptionStatus::ACTIVE;

        DB::transaction(function () use ($school, $plan, $cycle, $status, $startsAt): void {
            Subscription::query()->create([
                'school_id'      => (int) $school->id,
                'plan_id'        => (int) $plan->id,
                'status'         => $status->value,
                'billing_cycle'  => $cycle->value,
                'amount'         => $plan->priceFor($cycle),
                'currency'       => $plan->currency,
                'trial_ends_at'  => $status === SubscriptionStatus::TRIAL ? now()->addDays($plan->trial_days) : null,
                'starts_at'      => $startsAt,
                'ends_at'        => $plan->endsAt($cycle, $startsAt),
                'created_by'     => Auth::id(),
                'updated_by'     => Auth::id(),
            ]);
        });

        return back()->with('success', 'Subscription started successfully.');
    }

    public function switchPlan(SwitchPlanRequest $request): RedirectResponse
    {
        abort_unless($request->user()?->hasPermissionTo(SchoolSubscriptionPermissions::MANAGE_SUBSCRIPTION->value), 403);

        $validated = $request->validated();

        $school = School::query()->findOrFail((int) tenant('id'));

        /** @var Subscription|null $currentSubscription */
        $currentSubscription = $school->subscription;

        if (! $currentSubscription) {
            return back()->with('error', 'No active subscription found to upgrade.');
        }

        $currentSubscription->loadMissing('plan.prices');

        if (! $currentSubscription->plan) {
            return back()->with('error', 'Current subscription has no associated plan.');
        }

        $newPlan  = Plan::query()->active()->with('prices')->findOrFail($validated['plan_id']);
        $newCycle = BillingCycle::from($validated['billing_cycle']);

        $oldAmount = (float) $currentSubscription->amount;
        $newAmount = $newPlan->priceFor($newCycle);

        // Allow upgrade if: moving to a higher-tier plan, OR same plan with a higher-value billing cycle
        $isPlanUpgrade  = $newPlan->sort_order > $currentSubscription->plan->sort_order;
        $isCycleUpgrade = $newPlan->sort_order === $currentSubscription->plan->sort_order && $newAmount > $oldAmount;

        if (! $isPlanUpgrade && ! $isCycleUpgrade) {
            return back()->with('error', 'You can only switch to a higher-tier plan or a higher-value billing cycle. To downgrade, please contact support.');
        }

        // Block upgrade if the current subscription has any unpaid invoices
        $hasUnpaidInvoices = $currentSubscription->invoices()
            ->whereIn('status', [InvoiceStatus::PENDING->value, InvoiceStatus::OVERDUE->value])
            ->exists();

        if ($hasUnpaidInvoices) {
            return back()->with('error', 'You have unpaid invoices on your current subscription. Please settle them before upgrading.');
        }

        $now       = now();
        $oldEndsAt = $currentSubscription->ends_at ?? $now->copy()->addMonth();
        $diffCycle = $currentSubscription->billing_cycle !== $newCycle;

        // For cross-cycle upgrades start a full new billing period from today;
        // for same-cycle upgrades keep the existing billing period end date.
        $endsAt = $diffCycle ? $newPlan->endsAt($newCycle, $now) : $oldEndsAt;

        DB::transaction(function () use (
            $school, $currentSubscription, $newPlan, $newCycle,
            $now, $endsAt, $newAmount
        ): void {
            // 1. Cancel the current subscription and record the upgrade reason
            $currentSubscription->update([
                'cancelled_at'        => $now,
                'cancellation_reason' => 'Upgraded to ' . $newPlan->name,
                'updated_by'          => Auth::id(),
            ]);
            $currentSubscription->changeStatus(
                SubscriptionStatus::CANCELLED,
                Auth::user(),
                'Upgraded to ' . $newPlan->name,
            );

            // 2. Create the new subscription: starts today, ends at the calculated endsAt
            $newSubscription = new Subscription([
                'school_id'             => (int) $school->id,
                'plan_id'               => $newPlan->id,
                'prior_subscription_id' => $currentSubscription->id,
                'status'                => SubscriptionStatus::ACTIVE->value,
                'billing_cycle'         => $newCycle->value,
                'amount'                => $newAmount,
                'currency'              => $newPlan->currency,
                'trial_ends_at'         => null,
                'starts_at'             => $now,
                'ends_at'               => $endsAt,
                'created_by'            => Auth::id(),
                'updated_by'            => Auth::id(),
            ]);
            $newSubscription->save();
            // GenerateSubscriptionInvoice is dispatched by SubscriptionObserver on save.
        });

        return back()->with('success', 'Plan upgraded successfully. A prorated invoice has been generated.');
    }

    public function renew(Request $request, Subscription $subscription): RedirectResponse
    {
        abort_unless($request->user()?->hasPermissionTo(SchoolSubscriptionPermissions::MANAGE_SUBSCRIPTION->value), 403);

        $schoolId = (int) tenant('id');

        if ((int) $subscription->school_id !== $schoolId) {
            abort(404);
        }

        $subscription->loadMissing('plan.prices');

        if (! $subscription->plan) {
            return back()->with('error', 'No plan found on this subscription.');
        }

        // Only allow renewal from grace/expired states
        $renewableStatuses = [
            SubscriptionStatus::PAST_DUE,
            SubscriptionStatus::EXPIRED,
        ];

        if (! in_array($subscription->status, $renewableStatuses, true)) {
            return back()->with('error', 'Renewals are only available when the subscription is past due or expired.');
        }

        DB::transaction(function () use ($schoolId, $subscription): void {
            $now     = now();
            $renewal = new Subscription([
                'school_id'             => $schoolId,
                'plan_id'               => (int) $subscription->plan_id,
                'prior_subscription_id' => $subscription->id,
                'status'                => SubscriptionStatus::ACTIVE->value,
                'billing_cycle'         => $subscription->billing_cycle->value,
                'amount'                => $subscription->plan->priceFor($subscription->billing_cycle),
                'currency'              => $subscription->currency,
                'trial_ends_at'         => null,
                'starts_at'             => $now,
                'ends_at'               => $subscription->plan->endsAt($subscription->billing_cycle, $now),
                'created_by'            => Auth::id(),
                'updated_by'            => Auth::id(),
            ]);
            $renewal->save();
        });

        return back()->with('success', 'Subscription renewed successfully. A renewal invoice has been generated.');
    }

    public function toggleAutoRenew(Request $request, Subscription $subscription): RedirectResponse
    {
        abort_unless($request->user()?->hasPermissionTo(SchoolSubscriptionPermissions::MANAGE_SUBSCRIPTION->value), 403);

        $schoolId = (int) tenant('id');

        if ((int) $subscription->school_id !== $schoolId) {
            abort(404);
        }

        $subscription->update(['auto_renew' => ! $subscription->auto_renew]);

        $label = $subscription->auto_renew ? 'enabled' : 'disabled';

        return back()->with('success', "Auto-renewal {$label} successfully.");
    }

    // ── Paystack Payment ────────────────────────────────────────────────────

    public function initiatePayment(Request $request, SubscriptionInvoice $invoice): JsonResponse
    {
        abort_unless($request->user()?->hasPermissionTo(SchoolSubscriptionPermissions::MANAGE_SUBSCRIPTION->value), 403);

        if ((int) $invoice->school_id !== (int) tenant('id')) {
            abort(404);
        }

        if (! in_array($invoice->status->value, [InvoiceStatus::PENDING->value, InvoiceStatus::OVERDUE->value], true)) {
            return response()->json(['message' => 'This invoice is not payable.'], 422);
        }

        try {
            $paystack = new PaystackService();
            $result   = $paystack->initializeTransaction($invoice, $request->user()->email);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 502);
        }

        return response()->json([
            'access_code' => $result['access_code'],
            'reference'   => $result['reference'],
            'public_key'  => config('services.paystack.key'),
        ]);
    }

    public function verifyPayment(Request $request, SubscriptionInvoice $invoice): RedirectResponse
    {
        abort_unless($request->user()?->hasPermissionTo(SchoolSubscriptionPermissions::VIEW_SUBSCRIPTION->value), 403);

        if ((int) $invoice->school_id !== (int) tenant('id')) {
            abort(404);
        }

        $reference = (string) ($request->query('reference') ?? '');

        if (! $reference) {
            return redirect()->route('school.subscription-management.subscription-invoices.index')
                ->with('error', 'No payment reference found.');
        }

        try {
            $paystack = new PaystackService();
            $payment  = $paystack->verifyAndRecord($reference);
        } catch (\RuntimeException $e) {
            return redirect()->route('school.subscription-management.subscription-invoices.index')
                ->with('error', $e->getMessage());
        }

        if ($payment->status === InvoicePaymentStatus::SUCCESS) {
            // Only update invoice if not already paid (webhook may have handled it first)
            if (in_array($invoice->status->value, [InvoiceStatus::PENDING->value, InvoiceStatus::OVERDUE->value], true)) {
                $invoice->update([
                    'status'  => InvoiceStatus::PAID->value,
                    'paid_at' => now(),
                ]);
            }

            return redirect()->route('school.subscription-management.subscription-invoices.index')
                ->with('success', 'Payment confirmed. Invoice marked as paid.');
        }

        return redirect()->route('school.subscription-management.subscription-invoices.index')
            ->with('error', 'Payment could not be verified. Please try again or contact support.');
    }
}
