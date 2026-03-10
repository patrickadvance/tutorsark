<?php

namespace App\Modules\Universal\FormManagement\Https\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Universal\FormManagement\Actions\DuplicateForm;
use App\Modules\Universal\FormManagement\Actions\UpdateForm;
use App\Modules\Universal\FormManagement\Enums\FormStatus;
use App\Modules\Universal\FormManagement\Https\Requests\UpdateFormRequest;
use App\Modules\Universal\FormManagement\Models\Form;
use App\Modules\Universal\FormManagement\Models\InputType;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Enum;
use Inertia\Inertia;
use Inertia\Response;

class FormController extends Controller
{
    use AuthorizesRequests;

    public function show(Form $form): Response
    {
        $this->authorize('view', $form);

        $form->load(['creator', 'fields.inputType']);
        $form->loadCount(['fields', 'submissions']);

        $submissionStats = [
            'total'      => $form->submissions()->count(),
            'today'      => $form->submissions()->whereDate('submitted_at', today())->count(),
            'this_week'  => $form->submissions()->whereBetween('submitted_at', [now()->startOfWeek(), now()->endOfWeek()])->count(),
            'this_month' => $form->submissions()->whereMonth('submitted_at', now()->month)->whereYear('submitted_at', now()->year)->count(),
            'by_status'  => $form->submissions()
                ->selectRaw('status, COUNT(*) as count')
                ->groupBy('status')
                ->pluck('count', 'status')
                ->toArray(),
        ];

        return Inertia::render('school/modules/form-management/forms/Show', [
            'form'            => $form,
            'submissionStats' => $submissionStats,
            'statuses'        => collect(FormStatus::cases())->map(fn ($s) => [
                'value'       => $s->value,
                'label'       => $s->label(),
                'variant'     => $s->color(),
                'destructive' => in_array($s, [FormStatus::CLOSED, FormStatus::ARCHIVED]),
            ]),
        ]);
    }

    public function edit(Form $form): Response
    {
        $this->authorize('update', $form);

        $form->load('fields.inputType');

        return Inertia::render('school/modules/form-management/forms/Form', [
            'form'              => $form,
            'inputTypes'        => InputType::active()->get(),
            'availableSettings' => Form::getAvailableSettings(),
        ]);
    }

    public function update(UpdateFormRequest $request, Form $form, UpdateForm $action): RedirectResponse
    {
        $this->authorize('update', $form);

        $action->handle($form, $request->validated());

        return redirect()->route('school.form-management.forms.index')
            ->with('success', 'Form updated successfully.');
    }

    public function destroy(Form $form): RedirectResponse
    {
        $this->authorize('delete', $form);

        if ($form->submissions()->count() > 0) {
            return back()->with('error', 'Cannot delete a form that has submissions.');
        }

        $form->delete();

        return redirect()->route('school.form-management.forms.index')
            ->with('success', 'Form deleted successfully.');
    }

    public function duplicate(Form $form, DuplicateForm $action): RedirectResponse
    {
        $this->authorize('create', Form::class);

        $newForm = $action->handle($form);

        return redirect()->route('school.form-management.forms.show', $newForm)
            ->with('success', 'Form duplicated successfully.');
    }

    public function changeStatus(Request $request, Form $form): RedirectResponse
    {
        $this->authorize('update', $form);

        $request->validate([
            'status' => ['required', new Enum(FormStatus::class)],
            'reason' => ['nullable', 'string', 'max:1000'],
        ]);

        $form->changeStatus(
            FormStatus::from($request->status),
            Auth::user(),
            $request->reason,
        );

        return back()->with('success', 'Form status updated successfully.');
    }

    public function publicShow(string $uuid): Response
    {
        $form = Form::where('uuid', $uuid)
            ->where('is_active', true)
            ->published()
            ->firstOrFail();

        if (! $form->isOpen()) {
            abort(404, 'This form is not currently accepting submissions.');
        }

        $form->load('fields.inputType');

        Inertia::share('reference_code', session('reference_code'));

        return Inertia::render('school/modules/form-management/forms/Public', [
            'form' => $form,
        ]);
    }

}
