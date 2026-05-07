<?php

namespace App\Modules\Central\Subscription\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Module;
use App\Models\Plan;
use App\Modules\Central\Subscription\Http\Requests\StorePlanRequest;
use App\Modules\Central\Subscription\Http\Requests\UpdatePlanRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class PlanController extends Controller
{
    public function index(): Response
    {
        $plans = Plan::withTrashed()
            ->with(['modules:id,name,slug'])
            ->withCount(['subscriptions', 'modules'])
            ->orderBy('sort_order')
            ->get()
            ->map(fn(Plan $plan) => [
                'id'                  => $plan->id,
                'uuid'                => $plan->uuid,
                'name'                => $plan->name,
                'slug'                => $plan->slug,
                'description'         => $plan->description,
                'prices'              => $plan->prices->keyBy(fn($p) => $p->billing_cycle->value)->map(fn($p) => (float) $p->amount)->toArray(),
                'currency'            => $plan->currency,
                'limits'              => $plan->limits ?? [],
                'trial_days'          => $plan->trial_days,
                'is_active'           => $plan->is_active,
                'is_featured'         => $plan->is_featured,
                'sort_order'          => $plan->sort_order,
                'modules_count'       => $plan->modules_count,
                'subscriptions_count' => $plan->subscriptions_count,
                'deleted_at'          => $plan->deleted_at?->toISOString(),
                'created_at'          => $plan->created_at->toISOString(),
            ]);

        return Inertia::render('staff/subscription/plans/Index', [
            'plans' => $plans,
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('staff/subscription/plans/Form', [
            'available_modules' => $this->availableModules(),
        ]);
    }

    public function store(StorePlanRequest $request): RedirectResponse
    {
        $data      = $request->validated();
        $prices    = $data['prices']     ?? [];
        $moduleIds = $data['module_ids'] ?? [];
        unset($data['prices'], $data['module_ids']);

        $data['slug'] = Str::slug($data['name']);
        $plan = Plan::create($data);

        $this->syncPrices($plan, $prices);
        $plan->modules()->sync($moduleIds);

        return redirect()
            ->route('staff.staff.plans.index')
            ->with('success', 'Plan created successfully.');
    }

    public function edit(Plan $plan): Response
    {
        $plan->load(['modules:id,name,slug']);

        return Inertia::render('staff/subscription/plans/Form', [
            'plan' => [
                'id'               => $plan->id,
                'uuid'             => $plan->uuid,
                'name'             => $plan->name,
                'slug'             => $plan->slug,
                'description'      => $plan->description,
                'prices'           => $plan->prices->keyBy(fn($p) => $p->billing_cycle->value)->map(fn($p) => (float) $p->amount)->toArray(),
                'currency'         => $plan->currency,
                'limits'           => $plan->limits ?? [],
                'trial_days'       => $plan->trial_days,
                'is_active'        => $plan->is_active,
                'is_featured'      => $plan->is_featured,
                'sort_order'       => $plan->sort_order,
                'module_ids'       => $plan->modules->pluck('id')->toArray(),
            ],
            'available_modules' => $this->availableModules(),
        ]);
    }

    public function update(UpdatePlanRequest $request, Plan $plan): RedirectResponse
    {
        $data      = $request->validated();
        $prices    = $data['prices']     ?? null;
        $moduleIds = $data['module_ids'] ?? null;
        unset($data['prices'], $data['module_ids']);

        $plan->update($data);

        if ($prices !== null) {
            $this->syncPrices($plan, $prices);
        }

        if ($moduleIds !== null) {
            $plan->modules()->sync($moduleIds);
        }

        return redirect()
            ->route('staff.staff.plans.index')
            ->with('success', 'Plan updated successfully.');
    }

    // ─── Helpers ────────────────────────────────────────────────────────────

    private function availableModules(): array
    {
        return Module::active()
            ->main()
            ->orderBy('name', 'asc')
            ->get(['id', 'name', 'slug'])
            ->toArray();
    }

    /**
     * Upsert plan_prices rows from a keyed array: ['monthly' => 25000, 'termly' => 80000, ...]
     */
    private function syncPrices(Plan $plan, array $prices): void
    {
        foreach ($prices as $cycle => $amount) {
            if ($amount === null || $amount === '') {
                continue;
            }
            $plan->prices()->updateOrCreate(
                ['billing_cycle' => $cycle],
                ['amount'        => (float) $amount],
            );
        }
    }

    public function destroy(Plan $plan): RedirectResponse
    {
        $plan->deleteOrFail();

        return redirect()
            ->route('staff.staff.plans.index')
            ->with('success', 'Plan archived successfully.');
    }

    public function restore(Plan $plan): RedirectResponse
    {
        $plan->restore();

        return redirect()
            ->route('staff.staff.plans.index')
            ->with('success', 'Plan restored successfully.');
    }
}
