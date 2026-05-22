<?php

namespace App\Modules\School\FormManagement\Http\Controllers;

use App\Enums\MorphAlias;
use App\Http\Controllers\Controller;
use App\Modules\Universal\FormManagement\Actions\CreateForm;
use App\Modules\Universal\FormManagement\Enums\FormStatus;
use App\Modules\Universal\FormManagement\Https\Requests\StoreFormRequest;
use App\Modules\Universal\FormManagement\Models\Form;
use App\Modules\Universal\FormManagement\Models\InputType;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SchoolFormController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Form::class);

        $tenant = tenant();
        $query = Form::with('creator')->withCount(['fields', 'submissions'])
            ->where('formable_type', MorphAlias::School->value)
            ->where('formable_id', $tenant->getKey());

        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('title', 'like', '%' . $request->search . '%')
                  ->orWhere('description', 'like', '%' . $request->search . '%');
            });
        }

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        $sortField     = $request->get('sort', 'created_at');
        $sortDirection = $request->get('direction', 'desc');
        $query->orderBy($sortField, $sortDirection);

        $forms    = $query->paginate(15)->withQueryString();
        $statuses = collect(FormStatus::cases())->map(fn ($s) => ['value' => $s->value, 'label' => $s->label()]);

        return Inertia::render('school/modules/form-management/forms/Index', [
            'forms'    => $forms,
            'statuses' => $statuses,
            'filters'  => $request->only(['search', 'status', 'sort', 'direction']),
        ]);
    }

    public function create(): Response
    {
        $this->authorize('create', Form::class);

        return Inertia::render('school/modules/form-management/forms/Form', [
            'inputTypes'        => InputType::active()->get(),
            'availableSettings' => Form::getAvailableSettings(),
        ]);
    }

    public function store(StoreFormRequest $request, CreateForm $action): RedirectResponse
    {
        $this->authorize('create', Form::class);

        $action->handle(tenant(), $request->validated());

        return redirect()->route('school.form-management.forms.index')
            ->with('success', 'Form created successfully.');
    }
}
