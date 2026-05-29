<?php

namespace App\Modules\School\FinanceManagement\Http\Controllers;

use App\Enums\MorphAlias;
use App\Http\Controllers\Controller;
use App\Models\BankAccount;
use App\Models\School;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SchoolBankAccountController extends Controller
{
    use AuthorizesRequests;

    public function index(): Response
    {
        $this->authorize('viewAny', BankAccount::class);

        $accounts = BankAccount::query()->where('owner_type', MorphAlias::School->value)
            ->where('owner_id', tenancy()->tenant->getKey())
            ->orderByDesc('created_at')
            ->get();

        return Inertia::render('school/modules/finance-management/bank-accounts/Index', [
            'accounts' => $accounts->map(fn ($a) => [
                'uuid'           => $a->uuid,
                'bank_name'      => $a->bank_name,
                'account_name'   => $a->account_name,
                'account_number' => $a->account_number,
                'is_active'      => $a->is_active,
            ]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', BankAccount::class);

        $validated = $request->validate([
            'bank_name'      => ['required', 'string', 'max:255'],
            'account_name'   => ['required', 'string', 'max:255'],
            'account_number' => ['required', 'string', 'max:255'],
        ]);

        BankAccount::create([
            ...$validated,
            'owner_type' => MorphAlias::School->value,
            'owner_id'   => tenancy()->tenant->getKey(),
        ]);

        return redirect()->back()->with('success', 'Bank account added.');
    }

    public function deactivate(BankAccount $bankAccount): RedirectResponse
    {
        $this->authorize('deactivate', $bankAccount);

        $bankAccount->update(['is_active' => false]);

        return redirect()->back()->with('success', 'Bank account deactivated.');
    }
}
