<?php

namespace App\Http\Controllers\School\Api\Widgets\Admin;

use App\Modules\School\FinanceManagement\Enums\InvoiceStatus;
use App\Modules\School\FinanceManagement\Models\Invoice;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Returns fee invoice status counts and the total amount collected,
 * optionally scoped to a specific term via ?term_id=.
 *
 * Gate: fee-invoices.view
 */
class FeeCollectionByTermWidget
{
    public function __invoke(Request $request): JsonResponse
    {
        abort_if(
            ! $request->user()->can('invoices.view'),
            403,
        );

        $query = Invoice::where('type', 'school_fee');

        if ($termId = $request->query('term_id')) {
            $query->where('term_id', $termId);
        }

        $rawCounts = $query
            ->selectRaw('status, COUNT(*) as count')
            ->groupBy('status')
            ->pluck('count', 'status')
            ->all();

        $statuses = collect(InvoiceStatus::cases())->map(fn ($case) => [
            'status'  => $case->value,
            'label'   => $case->label(),
            'count'   => (int) ($rawCounts[$case->value] ?? 0),
            'variant' => $case->badgeVariant(),
        ])->values();

        $total = array_sum(array_column($statuses->toArray(), 'count'));

        return response()->json([
            'statuses' => $statuses,
            'total'    => $total,
        ]);
    }
}
