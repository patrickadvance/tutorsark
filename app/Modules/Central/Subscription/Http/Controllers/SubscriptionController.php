<?php

namespace App\Modules\Central\Subscription\Http\Controllers;

use App\Enums\BillingCycle;
use App\Enums\SubscriptionStatus;
use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Models\School;
use App\Models\Subscription;
use App\Modules\Central\Subscription\Http\Requests\StoreSubscriptionRequest;
use App\Modules\Central\Subscription\Http\Requests\UpdateSubscriptionRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class SubscriptionController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Subscription::class);

        $query = Subscription::with(['school:id,name', 'plan:id,name,slug'])->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }
        if ($request->filled('plan_id')) {
            $query->where('plan_id', $request->input('plan_id'));
        }
        if ($request->filled('school_id')) {
            $query->where('school_id', $request->input('school_id'));
        }
        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->whereHas('school', fn($q) => $q->where('name', 'like', "%{$search}%"))
                  ->orWhereHas('plan',   fn($q) => $q->where('name', 'like', "%{$search}%"));
        }

        $subscriptions = $query->paginate(25)->withQueryString()
            ->through(fn(Subscription $s) => [
                'id'           => $s->id,
                'uuid'         => $s->uuid,
                'school'       => ['id' => $s->school_id, 'name' => $s->school->name ?? '—'],
                'plan'         => ['id' => $s->plan_id,   'name' => $s->plan->name   ?? '—'],
                'status'       => $s->status->value,
                'status_label' => $s->status->label(),
                'status_variant' => $s->status->badgeVariant(),
                'billing_cycle'=> $s->billing_cycle->value,
                'amount'       => (float) $s->amount,
                'currency'     => $s->currency,
                'trial_ends_at'=> $s->trial_ends_at?->toISOString(),
                'starts_at'    => $s->starts_at?->toISOString(),
                'ends_at'      => $s->ends_at?->toISOString(),
                'cancelled_at' => $s->cancelled_at?->toISOString(),
                'created_at'   => $s->created_at->toISOString(),
            ]);

        $plans = Plan::query()->where('is_active', true)->orderBy('sort_order','asc')->select(['id', 'name', 'slug'])->get();
        $schools = School::query()->orderBy('name','asc')->select(['id', 'name'])->get();

        return Inertia::render('staff/subscription/Index', [
            'subscriptions' => $subscriptions,
            'plans'         => $plans,
            'schools'       => $schools,
            'statuses'      => collect(SubscriptionStatus::cases())->map(fn($s) => [
                'value' => $s->value,
                'label' => $s->label(),
            ]),
            'filters'       => $request->only(['search', 'status', 'plan_id', 'school_id']),
        ]);
    }

    public function show(Subscription $subscription): Response
    {
        $this->authorize('view', $subscription);

        $subscription->load([
            'school',
            'plan',
            'invoices'      => fn($q) => $q->latest()->limit(10),
            'statusChanges' => fn($q) => $q->with('changedBy:id,name')->orderByDesc('changed_at'),
            'createdBy:id,name',
        ]);

        return Inertia::render('staff/subscription/Show', [
            'subscription' => [
                'id'                   => $subscription->id,
                'uuid'                 => $subscription->uuid,
                'school'               => ['id' => $subscription->school_id, 'name' => $subscription->school->name],
                'plan'                 => [
                    'id'   => $subscription->plan_id,
                    'name' => $subscription->plan->name,
                    'slug' => $subscription->plan->slug,
                ],
                'status'               => $subscription->status->value,
                'status_label'         => $subscription->status->label(),
                'status_variant'       => $subscription->status->badgeVariant(),
                'billing_cycle'        => $subscription->billing_cycle->value,
                'billing_cycle_label'  => ucfirst($subscription->billing_cycle->value),
                'auto_renew'           => $subscription->auto_renew,
                'amount'               => (float) $subscription->amount,
                'currency'             => $subscription->currency,
                'trial_ends_at'        => $subscription->trial_ends_at?->toISOString(),
                'starts_at'            => $subscription->starts_at?->toISOString(),
                'ends_at'              => $subscription->ends_at?->toISOString(),
                'grace_period_ends_at' => $subscription->grace_period_ends_at?->toISOString(),
                'cancelled_at'         => $subscription->cancelled_at?->toISOString(),
                'cancellation_reason'  => $subscription->cancellation_reason,
                'created_at'           => $subscription->created_at->toISOString(),
                'created_by'           => $subscription->createdBy?->name,
                'invoices_count'       => $subscription->invoices()->count(),
                'paid_invoices_count'  => $subscription->invoices()->where('status', 'paid')->count(),
                'invoices'             => $subscription->invoices->map(fn($inv) => [
                    'id'             => $inv->id,
                    'invoice_number' => $inv->invoice_number,
                    'status'         => $inv->status->value,
                    'status_label'   => $inv->status->label(),
                    'status_variant' => $inv->status->badgeVariant(),
                    'charge_type'    => $inv->charge_type->value,
                    'charge_type_label' => $inv->charge_type->label(),
                    'total'          => (float) $inv->total,
                    'currency'       => $inv->currency,
                    'due_date'       => $inv->due_date?->toISOString(),
                    'paid_at'        => $inv->paid_at?->toISOString(),
                    'created_at'     => $inv->created_at->toISOString(),
                ]),
                'status_changes'       => $subscription->statusChanges->map(fn($sc) => [
                    'from_status' => $sc->from_status,
                    'to_status'   => $sc->to_status,
                    'changed_by'  => $sc->changedBy?->name,
                    'reason'      => $sc->reason,
                    'changed_at'  => $sc->changed_at->toISOString(),
                ]),
            ],
        ]);
    }

    public function store(StoreSubscriptionRequest $request): RedirectResponse
    {
        $this->authorize('create', Subscription::class);

        $data = $request->validated();
        $plan = Plan::findOrFail($data['plan_id']);

        $cycle = BillingCycle::from($data['billing_cycle']);

        $data['amount']     = $plan->priceFor($cycle);
        $data['currency']   = $plan->currency;
        $data['created_by'] = Auth::id();
        $data['starts_at']  = filled($data['starts_at'] ?? null) ? $data['starts_at'] : now();
        $data['ends_at']    = $plan->endsAt($cycle, \Carbon\Carbon::parse($data['starts_at']));

        // Infer status: trial if the plan has trial days, otherwise active
        if ($plan->trial_days > 0) {
            $data['status']       = SubscriptionStatus::TRIAL->value;
            $data['trial_ends_at'] = now()->addDays($plan->trial_days);
        } else {
            $data['status'] = SubscriptionStatus::ACTIVE->value;
        }

        Subscription::create($data);

        return redirect()
            ->route('staff.staff.subscriptions.index')
            ->with('success', 'Subscription created successfully.');
    }

    public function update(UpdateSubscriptionRequest $request, Subscription $subscription): RedirectResponse
    {
        $this->authorize('update', $subscription);

        $data = $request->validated();
        $data['updated_by'] = Auth::id();

        // Recompute amount and ends_at if plan or billing cycle changed
        $planId       = $data['plan_id']      ?? $subscription->plan_id;
        $billingCycle = isset($data['billing_cycle'])
            ? BillingCycle::from($data['billing_cycle'])
            : $subscription->billing_cycle;
        $startsAt     = filled($data['starts_at'] ?? null)
            ? \Carbon\Carbon::parse($data['starts_at'])
            : ($subscription->starts_at ?? now());

        if (isset($data['plan_id']) || isset($data['billing_cycle']) || isset($data['starts_at'])) {
            $plan = Plan::findOrFail($planId);
            $data['amount']  = $plan->priceFor($billingCycle);
            $data['ends_at'] = $plan->endsAt($billingCycle, $startsAt);
        }

        // Extract status so we can route it through changeStatus() for history tracking
        $newStatusValue = $data['status'] ?? null;
        unset($data['status']);

        // Set cancellation metadata alongside the status change
        if ($newStatusValue === SubscriptionStatus::CANCELLED->value && ! $subscription->cancelled_at) {
            $data['cancelled_at'] = now();
        }

        // Update all non-status fields first
        $subscription->update($data);

        // Transition status through the trait so a StatusChange record is written
        if ($newStatusValue && $newStatusValue !== $subscription->status->value) {
            $subscription->changeStatus(SubscriptionStatus::from($newStatusValue), Auth::user());
        }

        return back()->with('success', 'Subscription updated successfully.');
    }

    public function cancel(Request $request, Subscription $subscription): RedirectResponse
    {
        $this->authorize('update', $subscription);

        if ($subscription->status === SubscriptionStatus::CANCELLED) {
            return back()->with('error', 'Subscription is already cancelled.');
        }

        $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ]);

        $subscription->update([
            'cancelled_at'        => now(),
            'cancellation_reason' => $request->input('reason'),
            'updated_by'          => Auth::id(),
        ]);

        $subscription->changeStatus(
            SubscriptionStatus::CANCELLED,
            Auth::user(),
            $request->input('reason'),
        );

        return back()->with('success', 'Subscription cancelled.');
    }
}
