<?php

declare(strict_types=1);

namespace App\Http\Controllers\School\Api\Widgets\Student;

use App\Http\Controllers\Controller;
use App\Modules\School\FeesManagement\Models\FeeInvoice;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MyFeesWidget extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $user = $request->user();

        $invoices = FeeInvoice::where('user_id', $user->id)
            ->with(['term:id,name', 'academicStudent.academicClass:id,name'])
            ->latest()
            ->take(5)
            ->get()
            ->map(fn ($inv) => [
                'uuid'     => $inv->uuid,
                'term'     => $inv->term?->name,
                'class'    => $inv->academicStudent?->academicClass?->name,
                'status'   => $inv->status?->value,
                'due_date' => $inv->due_date?->toDateString(),
            ]);

        $outstandingCount = FeeInvoice::where('user_id', $user->id)
            ->whereIn('status', ['pending', 'partial'])
            ->count();

        return response()->json([
            'invoices'          => $invoices,
            'outstanding_count' => $outstandingCount,
        ]);
    }
}
