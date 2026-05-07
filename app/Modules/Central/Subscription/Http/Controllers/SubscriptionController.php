<?php

namespace App\Modules\Central\Subscription\Http\Controllers;

use App\Enums\BillingCycle;
use App\Enums\SubscriptionStatus;
use App\Events\SubscriptionCreated;
use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Models\School;
use App\Models\Subscription;
use App\Modules\Central\Subscription\Http\Requests\StoreSubscriptionRequest;
use App\Modules\Central\Subscription\Http\Requests\UpdateSubscriptionRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class SubscriptionController extends Controller
{
    public function index(): Response
    {
        $this->authorize('viewAny', Subscription::class);

        $subscriptions = Subscription::with(['school:id,name', 'plan:id,name,slug'])
            ->latest()
            ->paginate(25)
            ->through(fn(Subscription $s) => [
                'id'           => $s->id,
                'uuid'         => $s->uuid,
                'school'       => ['id' => $s->school_id, 'name' => $s->school->name ?? '—'],
                'plan'         => ['id' => $s->plan_id,   'name' => $s->plan->name   ?? '—'],
                'status'       => $s->status->value,
                'status_label' => $s->status->label(),
                'status_color' => $s->status->color(),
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
        ]);
    }

    public function show(Subscription $subscription): Response
    {
        $this->authorize('view', $subscription);

        $subscription->load(['school', 'plan', 'invoices' => fn($q) => $q->latest()->limit(10)]);

        return Inertia::render('staff/subscription/Show', [
            'subscription' => [
                'id'                  => $subscription->id,
                'uuid'                => $subscription->uuid,
                'school'              => ['id' => $subscription->school_id, 'name' => $subscription->school->name],
                'plan'                => ['id' => $subscription->plan_id,   'name' => $subscription->plan->name, 'slug' => $subscription->plan->slug],
                'status'              => $subscription->status->value,
                'status_label'        => $subscription->status->label(),
                'status_color'        => $subscription->status->color(),
                'billing_cycle'       => $subscription->billing_cycle->value,
                'amount'              => (float) $subscription->amount,
                'currency'            => $subscription->currency,
                'trial_ends_at'       => $subscription->trial_ends_at?->toISOString(),
                'starts_at'           => $subscription->starts_at?->toISOString(),
                'ends_at'             => $subscription->ends_at?->toISOString(),
                'cancelled_at'        => $subscription->cancelled_at?->toISOString(),
                'cancellation_reason' => $subscription->cancellation_reason,
                'created_at'          => $subscription->created_at->toISOString(),
                'invoices'            => $subscription->invoices->map(fn($inv) => [
                    'id'             => $inv->id,
                    'invoice_number' => $inv->invoice_number,
                    'status'         => $inv->status->value,
                    'status_label'   => $inv->status->label(),
                    'total'          => (float) $inv->total,
                    'currency'       => $inv->currency,
                    'due_date'       => $inv->due_date?->toISOString(),
                    'paid_at'        => $inv->paid_at?->toISOString(),
                ]),
            ],
            'plans'    => Plan::query()->where('is_active', true)->orderBy('sort_order','asc')->select(['id', 'name', 'slug'])->get(),
            'statuses' => collect(SubscriptionStatus::cases())->map(fn($s) => [
                'value' => $s->value,
                'label' => $s->label(),
            ]),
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

        if ($data['status'] === SubscriptionStatus::TRIAL->value && $plan->trial_days > 0) {
            $data['trial_ends_at'] = now()->addDays($plan->trial_days);
        }

        $subscription = Subscription::create($data);

        SubscriptionCreated::dispatch($subscription);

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

        if (isset($data['status']) && $data['status'] === SubscriptionStatus::CANCELLED->value) {
            $data['cancelled_at'] = now();
        }

        $subscription->update($data);

        return back()->with('success', 'Subscription updated successfully.');
    }
}
