<?php

namespace App\Modules\School\FinanceManagement\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\School\FinanceManagement\Actions\CreateFeeType;
use App\Modules\School\FinanceManagement\Actions\UpdateFeeType;
use App\Modules\School\FinanceManagement\Http\Requests\FeeTypeRequest;
use App\Modules\School\FinanceManagement\Models\FeeType;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class FeeTypeController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', FeeType::class);

        $query = FeeType::withCount('feeStructures');

        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->whereLike('name', '%'.$request->search.'%')
                    ->orWhereLike('code', '%'.$request->search.'%');
            });
        }

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('is_active', $request->status === 'active');
        }

        $query->orderBy('name');

        $feeTypes = $query->paginate(20)->withQueryString();

        return Inertia::render('school/modules/finance-management/fee-types/Index', [
            'feeTypes' => $feeTypes,
            'filters' => $request->only(['search', 'status']),
        ]);
    }

    public function store(FeeTypeRequest $request, CreateFeeType $action): RedirectResponse
    {
        $this->authorize('create', FeeType::class);

        $action->handle($request->validated());

        return redirect()->route('school.finance-management.fee-types.index')
            ->with('success', 'Fee type created successfully.');
    }

    public function update(FeeTypeRequest $request, FeeType $feeType, UpdateFeeType $action): RedirectResponse
    {
        $this->authorize('update', $feeType);

        $action->handle($feeType, $request->validated());

        return redirect()->route('school.finance-management.fee-types.index')
            ->with('success', 'Fee type updated successfully.');
    }

    public function destroy(FeeType $feeType): RedirectResponse
    {
        $this->authorize('delete', $feeType);

        if ($feeType->feeStructures()->exists()) {
            return redirect()->route('school.finance-management.fee-types.index')
                ->with('error', 'This fee type cannot be deleted because it is assigned to one or more fee structures.');
        }

        $feeType->delete();

        return redirect()->route('school.finance-management.fee-types.index')
            ->with('success', 'Fee type deleted.');
    }
}
