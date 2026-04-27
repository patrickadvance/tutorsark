<?php

declare(strict_types=1);

namespace App\Http\Controllers\School\Api\Widgets\Guardian;

use App\Http\Controllers\Controller;
use App\Modules\School\FeesManagement\Models\FeeInvoice;
use App\Modules\School\StudentManagement\Models\Guardian;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FeeStatusWidget extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $user = $request->user();

        $wardUserIds = Guardian::where('guardian_id', $user->id)
            ->pluck('student_id');

        if ($wardUserIds->isEmpty()) {
            return response()->json(['invoices' => [], 'outstanding_count' => 0]);
        }

        $invoices = FeeInvoice::whereIn('user_id', $wardUserIds)
            ->with([
                'term:id,name',
                'user:id,name',
                'academicStudent.academicClass:id,name',
            ])
            ->latest()
            ->take(10)
            ->get()
            ->map(fn ($inv) => [
                'uuid'       => $inv->uuid,
                'student'    => $inv->user?->name,
                'class'      => $inv->academicStudent?->academicClass?->name,
                'term'       => $inv->term?->name,
                'status'     => $inv->status?->value,
                'due_date'   => $inv->due_date?->toDateString(),
            ]);

        $outstandingCount = FeeInvoice::whereIn('user_id', $wardUserIds)
            ->whereIn('status', ['pending', 'partial'])
            ->count();

        return response()->json([
            'invoices'          => $invoices,
            'outstanding_count' => $outstandingCount,
        ]);
    }
}
