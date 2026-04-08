<?php

namespace App\Modules\School\SubjectManagement\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\School\SubjectManagement\Actions\CreateTextbook;
use App\Modules\School\SubjectManagement\Actions\UpdateTextbook;
use App\Modules\School\SubjectManagement\Http\Requests\StoreTextbookRequest;
use App\Modules\School\SubjectManagement\Http\Requests\UpdateTextbookRequest;
use App\Modules\School\SubjectManagement\Models\Textbook;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class TextbookController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request): InertiaResponse
    {
        $this->authorize('viewAny', Textbook::class);

        $query = Textbook::query();

        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('title', 'like', '%' . $request->search . '%')
                  ->orWhere('author', 'like', '%' . $request->search . '%')
                  ->orWhere('isbn', 'like', '%' . $request->search . '%');
            });
        }

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('is_active', $request->status === 'active');
        }

        $sortField     = $request->get('sort', 'title');
        $sortDirection = $request->get('direction', 'asc');
        $query->orderBy($sortField, $sortDirection);

        $textbooks = $query->paginate(15)->withQueryString();

        return Inertia::render('school/modules/subject-management/textbooks/Index', [
            'textbooks' => $textbooks,
            'filters'   => $request->only(['search', 'status', 'sort', 'direction']),
        ]);
    }

    public function store(StoreTextbookRequest $request, CreateTextbook $action): RedirectResponse
    {
        $this->authorize('create', Textbook::class);

        $textbook = $action->handle(
            $request->validated(),
        );

        return redirect()->back()
            ->with('success', 'Textbook created successfully.');
    }

    public function show(Textbook $textbook): InertiaResponse
    {
        $this->authorize('view', $textbook);

        $allocations = $textbook->allocations()
            ->with(['subject', 'academicClass.session', 'teacher'])
            ->get()
            ->map(fn ($a) => [
                'uuid'          => $a->uuid,
                'academicClassUuid' => $a->academicClass->uuid,
                'subject'       => ['name' => $a->subject->name, 'code' => $a->subject->code],
                'academicClass' => [
                    'uuid'    => $a->academicClass->uuid,
                    'name'    => $a->academicClass->name,
                    'session' => $a->academicClass->session
                        ? ['name' => $a->academicClass->session->name]
                        : null,
                ],
                'teacher' => $a->teacher ? ['name' => $a->teacher->name] : null,
            ]);

        return Inertia::render('school/modules/subject-management/textbooks/Show', [
            'textbook'       => $textbook,
            'allocations'    => $allocations,
            'hasAllocations' => $textbook->allocations()->exists(),
        ]);
    }

    public function update(
        UpdateTextbookRequest $request,
        Textbook              $textbook,
        UpdateTextbook        $action,
    ): RedirectResponse {
        $this->authorize('update', $textbook);

        $data = $request->validated();

        $action->handle($textbook, $data);

        return redirect()->back()->with('success', 'Textbook updated successfully.');
    }

    public function destroy(Textbook $textbook): RedirectResponse
    {
        $this->authorize('delete', $textbook);

        if ($textbook->allocations()->exists()) {
            return redirect()->back()
                ->with('error', 'This textbook cannot be deleted because it is assigned to one or more subject allocations.');
        }

        $textbook->delete();

        return redirect()->route('school.subject-management.textbooks.index')
            ->with('success', 'Textbook deleted successfully.');
    }
}
