<?php

namespace App\Modules\School\ResultManagement\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\School\ResultManagement\Enums\TraitCategory;
use App\Modules\School\ResultManagement\Models\StudentTrait;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class StudentTraitController extends Controller
{
    public function index(): Response
    {
        $traits = StudentTrait::orderBy('category')->orderBy('position')->get();

        return Inertia::render('school/modules/result-management/student-traits/Index', [
            'traits'     => $traits->map(fn (StudentTrait $t) => [
                'uuid'      => $t->uuid,
                'name'      => $t->name,
                'category'  => $t->category->value,
                'position'  => $t->position,
                'is_active' => $t->is_active,
                'is_system' => $t->is_system,
            ]),
            'categories' => collect(TraitCategory::cases())->map(fn (TraitCategory $c) => [
                'value' => $c->value,
                'label' => $c->label(),
            ]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name'      => ['required', 'string', 'max:100'],
            'category'  => ['required', 'string', 'in:affective,cognitive,psychomotor'],
            'position'  => ['nullable', 'integer', 'min:0'],
            'is_active' => ['boolean'],
        ]);

        StudentTrait::create([
            'name'      => $data['name'],
            'category'  => $data['category'],
            'position'  => $data['position'] ?? 0,
            'is_active' => $data['is_active'] ?? true,
        ]);

        return back()->with('success', 'Trait created successfully.');
    }

    public function update(Request $request, StudentTrait $student_trait): RedirectResponse
    {
        abort_if($student_trait->is_system, 403, 'System traits cannot be modified.');

        $data = $request->validate([
            'name'      => ['required', 'string', 'max:100'],
            'category'  => ['required', 'string', 'in:affective,cognitive,psychomotor'],
            'position'  => ['nullable', 'integer', 'min:0'],
            'is_active' => ['boolean'],
        ]);

        $student_trait->update($data);

        return back()->with('success', 'Trait updated successfully.');
    }

    public function destroy(StudentTrait $student_trait): RedirectResponse
    {
        abort_if($student_trait->is_system, 403, 'System traits cannot be deleted.');

        abort_if(
            $student_trait->ratings()->exists(),
            422,
            'Cannot delete a trait that already has recorded ratings.'
        );

        $student_trait->delete();

        return back()->with('success', 'Trait deleted successfully.');
    }
}
