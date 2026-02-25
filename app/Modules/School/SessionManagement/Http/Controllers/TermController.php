<?php

namespace App\Modules\School\SessionManagement\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\School\SessionManagement\Actions\CreateTerm;
use App\Modules\School\SessionManagement\Actions\UpdateTerm;
use App\Modules\School\SessionManagement\Http\Requests\StoreTermRequest;
use App\Modules\School\SessionManagement\Http\Requests\UpdateTermRequest;
use App\Modules\School\SessionManagement\Models\Term;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;

class TermController extends Controller
{
    use AuthorizesRequests;

    public function store(StoreTermRequest $request, CreateTerm $action): RedirectResponse
    {
        $this->authorize('create', Term::class);

        $action->handle($request->validated());

        return redirect()->back()->with('success', 'Term created successfully.');
    }

    public function update(
        UpdateTermRequest $request,
        Term              $term,
        UpdateTerm        $action
    ): RedirectResponse {
        $this->authorize('update', $term);

        $action->handle($term, $request->validated());

        return redirect()->back()->with('success', 'Term updated successfully.');
    }

    public function destroy(Term $term): RedirectResponse
    {
        $this->authorize('delete', $term);

        if ($term->is_current) {
            return back()->with('error', 'Cannot delete the current term.');
        }

        $term->delete();

        return redirect()->back()->with('success', 'Term deleted successfully.');
    }

    public function setCurrent(Term $term): RedirectResponse
    {
        $this->authorize('activate', $term);

        $term->makeCurrent();

        return back()->with('success', "\u201c{$term->name}\u201d is now the current term.");
    }
}
