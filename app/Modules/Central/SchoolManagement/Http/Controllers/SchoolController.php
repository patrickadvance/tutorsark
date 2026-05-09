<?php

namespace App\Modules\Central\SchoolManagement\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\School;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SchoolController extends Controller
{
    public function index(Request $request): Response
    {
        $query = School::with(['subscription.plan:id,name,slug'])
            ->withCount('users')
            ->withTrashed();

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('name',    'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status') && $request->input('status') !== 'all') {
            $status = $request->input('status');
            if ($status === 'trashed') {
                $query->whereNotNull('deleted_at');
            } elseif ($status === 'active') {
                $query->whereNull('deleted_at')->where('status', 'active');
            } elseif ($status === 'inactive') {
                $query->whereNull('deleted_at')->where('status', '!=', 'active');
            }
        }

        if ($request->filled('plan_id')) {
            $planId = $request->input('plan_id');
            $query->whereHas('subscription', fn ($q) => $q->where('plan_id', $planId));
        }

        $sortField     = $request->get('sort', 'created_at');
        $sortDirection = $request->get('direction', 'desc');
        $query->orderBy($sortField, $sortDirection);

        $schools = $query->paginate(20)->withQueryString()
            ->through(fn (School $school) => [
                'id'         => $school->id,
                'uuid'       => $school->uuid,
                'name'       => $school->name,
                'email'      => $school->email,
                'phone'      => $school->phone,
                'address'    => $school->address,
                'logo'       => $school->logo,
                'status'     => $school->status,
                'users_count' => $school->users_count,
                'deleted_at' => $school->deleted_at?->toISOString(),
                'created_at' => $school->created_at->toISOString(),
                'subscription' => $school->subscription ? [
                    'status'       => $school->subscription->status->value,
                    'status_label' => $school->subscription->status->label(),
                    'status_variant' => $school->subscription->status->badgeVariant(),
                    'plan'         => $school->subscription->plan
                        ? ['id' => $school->subscription->plan->id, 'name' => $school->subscription->plan->name]
                        : null,
                    'ends_at'      => $school->subscription->ends_at?->toISOString(),
                ] : null,
            ]);

        return Inertia::render('staff/schools/Index', [
            'schools' => $schools,
            'filters' => $request->only(['search', 'status', 'plan_id', 'sort', 'direction']),
        ]);
    }

    public function show(School $school): Response
    {
        $school->loadMissing([
            'subscription.plan',
            'subscription.invoices',
            'domains',
        ]);

        $school->loadCount('users');

        $subscription = $school->subscription;
        $invoiceCount     = $subscription?->invoices?->count() ?? 0;
        $paidCount        = $subscription?->invoices?->filter(fn ($i) => $i->status->value === 'paid')->count() ?? 0;
        $totalPaid        = $subscription?->invoices?->filter(fn ($i) => $i->status->value === 'paid')->sum(fn ($i) => (float) $i->total) ?? 0;
        $currency         = $subscription?->currency ?? 'NGN';
        $recentInvoices   = $subscription?->invoices?->sortByDesc('created_at')->take(5) ?? collect();

        $admin = $school->school_admin_id
            ? \App\Models\User::withoutSchoolScope()->select(['id', 'name', 'email'])->find($school->school_admin_id)
            : null;

        $stats = [
            'academic_sessions' => 0,
            'terms'             => 0,
            'academic_classes'  => 0,
            'class_arms'        => 0,
            'class_rooms'       => 0,
            'departments'       => 0,
            'staff'             => 0,
            'students'          => 0,
            'subjects'          => 0,
            'guardians'         => 0,
            'fee_structures'    => 0,
            'school_classes'    => 0,
        ];

        try {
            tenancy()->initialize($school);
            $stats = [
                'academic_sessions' => \App\Modules\School\SessionManagement\Models\AcademicSession::count(),
                'terms'             => \App\Modules\School\SessionManagement\Models\Term::count(),
                'academic_classes'  => \App\Modules\School\ClassManagement\Models\AcademicClass::count(),
                'class_arms'        => \App\Modules\School\ClassManagement\Models\ClassArm::count(),
                'class_rooms'       => \App\Modules\School\ClassManagement\Models\ClassRoom::count(),
                'departments'       => \App\Modules\School\StaffManagement\Models\Department::count(),
                'staff'             => \App\Modules\School\StaffManagement\Models\StaffProfile::count(),
                'students'          => \App\Modules\School\StudentManagement\Models\StudentProfile::count(),
                'subjects'          => \App\Modules\School\SubjectManagement\Models\Subject::count(),
                'guardians'         => \App\Modules\School\StudentManagement\Models\Guardian::count(),
                'fee_structures'    => \App\Modules\School\FeesManagement\Models\FeeStructure::count(),
                'school_classes'    => \App\Modules\School\ClassManagement\Models\SchoolClass::count(),
            ];
        } catch (\Throwable) {
            // If tenancy cannot be initialized (e.g. DB not yet created), fall back to zeros
        } finally {
            tenancy()->end();
        }

        $daysRemaining = null;
        if ($subscription) {
            if ($subscription->status->value === 'trial' && $subscription->trial_ends_at) {
                $daysRemaining = (int) now()->diffInDays($subscription->trial_ends_at, false);
            } elseif ($subscription->ends_at) {
                $daysRemaining = (int) now()->diffInDays($subscription->ends_at, false);
            }
        }

        return Inertia::render('staff/schools/Show', [
            'school' => [
                'id'            => $school->id,
                'uuid'          => $school->uuid,
                'name'          => $school->name,
                'email'         => $school->email,
                'phone'         => $school->phone,
                'address'       => $school->address,
                'logo'          => $school->logo,
                'status'        => $school->status,
                'motto'         => $school->motto,
                'divisions'     => $school->school_divisions ?? [],
                'users_count'   => $school->users_count,
                'deleted_at'    => $school->deleted_at?->toISOString(),
                'created_at'    => $school->created_at->toISOString(),
                'updated_at'    => $school->updated_at->toISOString(),
                'domains'       => $school->domains->map(fn ($d) => [
                    'domain' => $d->domain,
                    'url'    => 'https://' . $d->domain,
                ])->values(),
                'admin' => $admin ? [
                    'id'    => $admin->id,
                    'name'  => $admin->name,
                    'email' => $admin->email,
                ] : null,
                'subscription' => $subscription ? [
                    'id'              => $subscription->id,
                    'uuid'            => $subscription->uuid,
                    'status'          => $subscription->status->value,
                    'status_label'    => $subscription->status->label(),
                    'status_variant'  => $subscription->status->badgeVariant(),
                    'billing_cycle'   => $subscription->billing_cycle->value,
                    'amount'          => (float) $subscription->amount,
                    'currency'        => $subscription->currency,
                    'starts_at'       => $subscription->starts_at?->toISOString(),
                    'ends_at'         => $subscription->ends_at?->toISOString(),
                    'trial_ends_at'        => $subscription->trial_ends_at?->toISOString(),
                    'grace_period_ends_at' => $subscription->grace_period_ends_at?->toISOString(),
                    'days_remaining'       => $daysRemaining,
                    'invoice_count'   => $invoiceCount,
                    'paid_count'      => $paidCount,
                    'total_paid'      => $totalPaid,
                    'plan'            => $subscription->plan ? [
                        'id'     => $subscription->plan->id,
                        'name'   => $subscription->plan->name,
                        'slug'   => $subscription->plan->slug,
                        'limits' => $subscription->plan->limits,
                    ] : null,
                    'recent_invoices' => $recentInvoices->map(fn ($inv) => [
                        'id'             => $inv->id,
                        'invoice_number' => $inv->invoice_number,
                        'status'         => $inv->status->value,
                        'status_label'   => $inv->status->label(),
                        'status_variant' => $inv->status->badgeVariant(),
                        'charge_type'       => $inv->charge_type->value,
                        'charge_type_label' => $inv->charge_type->label(),
                        'total'          => (float) $inv->total,
                        'currency'       => $inv->currency,
                        'due_date'       => $inv->due_date?->toISOString(),
                        'created_at'     => $inv->created_at->toISOString(),
                    ])->values(),
                ] : null,
                'stats' => $stats,
            ],
        ]);
    }

    public function restore(School $school): \Illuminate\Http\RedirectResponse
    {
        $school->withTrashed()->where('id', $school->id)->restore();

        return back()->with('success', 'School restored successfully.');
    }
}
