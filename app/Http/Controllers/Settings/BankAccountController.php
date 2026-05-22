<?php

namespace App\Http\Controllers\Settings;

use App\Enums\MorphAlias;
use App\Http\Controllers\Controller;
use App\Models\BankAccount;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class BankAccountController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request): Response
    {
        $accounts = BankAccount::query()->where('owner_type', MorphAlias::User->value)
            ->where('owner_id', $request->user()->id)
            ->orderByDesc('created_at')
            ->get(['uuid', 'bank_name', 'account_name', 'account_number', 'is_active', 'created_at']);

        return Inertia::render('settings/BankAccounts', [
            'accounts' => $accounts,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', BankAccount::class);

        $validated = $request->validate([
            'bank_name'      => ['required', 'string', 'max:255'],
            'account_name'   => ['required', 'string', 'max:255'],
            'account_number' => ['required', 'string', 'max:50'],
        ]);

        BankAccount::create([
            'owner_type'     => MorphAlias::User->value,
            'owner_id'       => $request->user()->id,
            'bank_name'      => $validated['bank_name'],
            'account_name'   => $validated['account_name'],
            'account_number' => $validated['account_number'],
        ]);

        return redirect()->back()->with('success', 'Bank account added.');
    }

    public function deactivate(Request $request, BankAccount $bankAccount): RedirectResponse
    {
        $this->authorize('deactivate', $bankAccount);

        $bankAccount->update(['is_active' => false]);

        return redirect()->back()->with('success', 'Bank account deactivated.');
    }
}
