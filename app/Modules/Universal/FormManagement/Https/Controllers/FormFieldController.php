<?php

namespace App\Modules\Universal\FormManagement\Https\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Universal\FormManagement\Actions\DuplicateFormField;
use App\Modules\Universal\FormManagement\Actions\SyncFormFields;
use App\Modules\Universal\FormManagement\Https\Requests\FormFieldRequest;
use App\Modules\Universal\FormManagement\Models\Form;
use App\Modules\Universal\FormManagement\Models\FormField;
use App\Modules\Universal\FormManagement\Models\InputType;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class FormFieldController extends Controller
{
    use AuthorizesRequests;

    public function index(Form $form): Response
    {
        $this->authorize('viewAny', FormField::class);

        $fields = $form->fields()->with('inputType')->orderBy('order')->get();

        return Inertia::render('school/modules/form-management/fields/Builder', [
            'form'       => $form,
            'fields'     => $fields,
            'inputTypes' => InputType::active()->get(),
        ]);
    }

    public function sync(Request $request, Form $form, SyncFormFields $action): RedirectResponse
    {
        $this->authorize('update', $form);

        $validated = $request->validate(FormFieldRequest::syncRules());

        $action->handle($form, $validated['fields'] ?? []);

        return back()->with('success', 'Fields saved successfully.');
    }

    public function duplicate(FormField $formField, DuplicateFormField $action): RedirectResponse
    {
        $this->authorize('create', FormField::class);

        $action->handle($formField);

        return redirect()->route('school.form-management.forms.show', $formField->form)
            ->with('success', 'Form field duplicated successfully.');
    }

    public function destroy(FormField $formField): RedirectResponse
    {
        $this->authorize('delete', $formField);

        if ($formField->responses()->count() > 0) {
            return back()->with('error', 'Cannot delete a field that has responses.');
        }

        $form = $formField->form;
        $formField->delete();

        return redirect()->route('school.form-management.forms.show', $form)
            ->with('success', 'Form field deleted successfully.');
    }
}
