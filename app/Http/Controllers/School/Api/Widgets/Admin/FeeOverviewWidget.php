<?php

declare(strict_types=1);

namespace App\Http\Controllers\School\Api\Widgets\Admin;

use App\Http\Controllers\Controller;
use App\Modules\School\FeesManagement\Enums\FeeInvoiceStatus;
use App\Modules\School\FeesManagement\Models\FeeInvoice;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FeeOverviewWidget extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        abort_unless($request->user()->can('fee-invoices.view'), 403);

        $query = FeeInvoice::query();

        // Optional session filter: FeeInvoice → term → academic_session_id.
        if ($sessionId = $request->query('session_id')) {
            $query->whereHas('term', fn ($q) => $q->where('academic_session_id', $sessionId));
        }

        $invoices = (clone $query)
            ->selectRaw('status, COUNT(*) as count')
            ->groupBy('status')
            ->get()
            ->keyBy('status');

        $total   = $query->count();
        $paid    = (int) ($invoices[FeeInvoiceStatus::PAID->value]?->count    ?? 0);
        $partial = (int) ($invoices[FeeInvoiceStatus::PARTIAL->value]?->count ?? 0);
        $pending = (int) ($invoices[FeeInvoiceStatus::PENDING->value]?->count ?? 0);

        return response()->json([
            'total'        => $total,
            'paid'         => $paid,
            'partial'      => $partial,
            'pending'      => $pending,
            'paid_percent' => $total > 0 ? round(($paid / $total) * 100) : 0,
        ]);
    }
}
