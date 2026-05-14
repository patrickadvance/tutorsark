<?php

namespace App\Modules\Universal\SupportManagement\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Universal\SupportManagement\Http\Requests\StoreTicketCategoryRequest;
use App\Modules\Universal\SupportManagement\Http\Requests\UpdateTicketCategoryRequest;
use App\Modules\Universal\SupportManagement\Models\TicketCategory;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class TicketCategoryController extends Controller
{
    public function index(): Response
    {
        $this->authorize('viewAny', TicketCategory::class);

        $categories = TicketCategory::orderBy('sort_order')
            ->orderBy('name')
            ->withCount('tickets')
            ->paginate(20);

        return Inertia::render('staff/support/ticket-categories/Index', [
            'categories' => $categories,
        ]);
    }

    public function store(StoreTicketCategoryRequest $request): RedirectResponse
    {
        $this->authorize('create', TicketCategory::class);

        TicketCategory::create($request->validated());

        return back()->with('success', 'Category created.');
    }

    public function update(UpdateTicketCategoryRequest $request, TicketCategory $ticketCategory): RedirectResponse
    {
        $this->authorize('update', $ticketCategory);

        $ticketCategory->update($request->validated());

        return back()->with('success', 'Category updated.');
    }

    public function destroy(TicketCategory $ticketCategory): RedirectResponse
    {
        $this->authorize('delete', $ticketCategory);

        if ($ticketCategory->tickets()->exists()) {
            return back()->with('error', 'Cannot delete a category that has tickets assigned to it.');
        }

        $ticketCategory->delete();

        return back()->with('success', 'Category deleted.');
    }
}
