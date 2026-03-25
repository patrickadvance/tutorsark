<?php

namespace App\Modules\School\DocumentManagement\Http\Controllers;

use App\Enums\FileType;
use App\Enums\DocumentCategory;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreDocumentRequirementRequest;
use App\Http\Requests\UpdateDocumentRequirementRequest;
use App\Models\DocumentRequirement;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DocumentRequirementController extends Controller
{
    use AuthorizesRequests;

    /** Registered model types that support documents. Add new models here. */
    private static function registeredModelTypes(): array
    {
        return [
            [
                'class' => \App\Modules\School\AdmissionManagement\Models\AdmissionApplication::class,
                'label' => 'Admission Applications',
            ],
            
            [
                'class' => \App\Modules\School\StaffManagement\Models\StaffProfile::class,
                'label' => 'Staff',
            ],
            [
                'class' => \App\Modules\School\StudentManagement\Models\StudentProfile::class,
                'label' => 'Students',
            ],
        ];
    }

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', DocumentRequirement::class);

        $modelTypes  = self::registeredModelTypes();
        $currentType = $request->get('type', $modelTypes[0]['class'] ?? null);

        $requirements = DocumentRequirement::query()
            ->when($currentType, fn ($q) => $q->forModel($currentType))
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return Inertia::render('school/modules/document-management/document-requirements/Index', [
            'requirements' => $requirements,
            'modelTypes'   => $modelTypes,
            'currentType'  => $currentType,
            'categories'        => DocumentCategory::options(),
            'fileTypeOptions'   => FileType::groupedOptions(),
        ]);
    }

    public function store(StoreDocumentRequirementRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        DocumentRequirement::create([
            'documentable_type' => $validated['documentable_type'],
            'name'              => $validated['name'],
            'description'       => $validated['description'] ?? null,
            'category'          => $validated['category'],
            'is_required'       => $validated['is_required'] ?? true,
            'allow_multiple'    => $validated['allow_multiple'] ?? false,
            'accepted_types'    => $validated['accepted_types'] ?? null,
            'max_size_kb'       => $validated['max_size_kb'] ?? null,
            'sort_order'        => DocumentRequirement::where('documentable_type', $validated['documentable_type'])->max('sort_order') + 1,
            'is_active'         => true,
        ]);

        return back()->with('success', 'Document requirement created successfully.');
    }

    public function update(UpdateDocumentRequirementRequest $request, DocumentRequirement $requirement): RedirectResponse
    {
        $requirement->update($request->validated());

        return back()->with('success', 'Document requirement updated successfully.');
    }

    public function destroy(DocumentRequirement $requirement): RedirectResponse
    {
        $this->authorize('delete', $requirement);

        // Cascade delete all documents fulfilling this requirement
        $requirement->documents()->each(function (\App\Models\Document $doc) {
            app(\App\Actions\Documents\DeleteDocument::class)->handle($doc);
        });

        $requirement->delete();

        return back()->with('success', 'Document requirement and all associated documents deleted.');
    }
}
