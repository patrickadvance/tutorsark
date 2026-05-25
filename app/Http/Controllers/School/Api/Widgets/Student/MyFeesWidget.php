<?php

declare(strict_types=1);

namespace App\Http\Controllers\School\Api\Widgets\Student;

use App\Http\Controllers\Controller;
use App\Modules\School\PaymentManagement\Models\Invoice;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MyFeesWidget extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $user = $request->user();

        $invoices = Invoice::where('user_id', $user->id)
            ->where('type', 'school_fee')
            ->with(['term:id,name'])
            ->latest()
            ->take(5)
            ->get()
            ->map(fn ($inv) => [
                'uuid'     => $inv->uuid,
                'term'     => $inv->term?->name,
                'status'   => $inv->status?->value,
                'due_date' => $inv->due_date?->toDateString(),
            ]);

        $outstandingCount = Invoice::where('user_id', $user->id)
            ->where('type', 'school_fee')
            ->whereIn('status', ['pending', 'partial'])
            ->count();

        return response()->json([
            'invoices'          => $invoices,
            'outstanding_count' => $outstandingCount,
        ]);
    }
}
