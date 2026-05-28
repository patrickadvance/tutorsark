<?php

namespace App\Modules\School\LibraryManagement\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\School\LibraryManagement\Actions\CreateLibrary;
use App\Modules\School\LibraryManagement\Actions\UpdateLibrary;
use App\Modules\School\LibraryManagement\Http\Requests\StoreLibraryRequest;
use App\Modules\School\LibraryManagement\Http\Requests\UpdateLibraryRequest;
use App\Modules\School\LibraryManagement\Models\Library;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class LibraryController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Library::class);

        $query = Library::query();

        if ($request->filled('search')) {
            $search = (string) $request->string('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('location', 'like', "%{$search}%");
            });
        }

        $libraries = $query->with('manager:id,user_id')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('school/modules/library-management/libraries/Index', [
            'libraries' => $libraries,
            'filters'   => $request->only(['search']),
        ]);
    }

    public function store(StoreLibraryRequest $request, CreateLibrary $action): RedirectResponse
    {
        $this->authorize('create', Library::class);

        $action->handle($request->validated());

        return redirect()->back()->with('success', 'Library created successfully.');
    }

    public function show(Library $library): Response
    {
        $this->authorize('view', $library);

        $library->load('manager:id,user_id');

        return Inertia::render('school/modules/library-management/libraries/Show', [
            'library' => $library,
        ]);
    }

    public function update(UpdateLibraryRequest $request, Library $library, UpdateLibrary $action): RedirectResponse
    {
        $this->authorize('update', $library);

        $action->handle($library, $request->validated());

        return redirect()->back()->with('success', 'Library updated successfully.');
    }

    public function destroy(Library $library): RedirectResponse
    {
        $this->authorize('delete', $library);

        $library->delete();

        return redirect()->route('library-management.libraries.index')
            ->with('success', 'Library deleted successfully.');
    }
}
