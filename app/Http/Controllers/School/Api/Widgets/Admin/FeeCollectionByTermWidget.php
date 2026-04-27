<?php

namespace App\Http\Controllers\School\Api\Widgets\Admin;

use App\Modules\School\FeesManagement\Enums\FeeInvoiceStatus;
use App\Modules\School\FeesManagement\Models\FeeInvoice;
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
            ! $request->user()->can('fee-invoices.view'),
            403,
        );

        $query = FeeInvoice::query();

        if ($termId = $request->query('term_id')) {
            $query->where('term_id', $termId);
        }

        $rawCounts = $query
            ->selectRaw('status, COUNT(*) as count')
            ->groupBy('status')
            ->pluck('count', 'status')
            ->all();

        $statuses = collect(FeeInvoiceStatus::cases())->map(fn ($case) => [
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
