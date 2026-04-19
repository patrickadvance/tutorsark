<?php

declare(strict_types=1);

namespace App\Http\Controllers\School\Api\Guardian;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\School\FeesManagement\Enums\FeeInvoiceStatus;
use App\Modules\School\FeesManagement\Models\FeeInvoice;
use App\Modules\School\SessionManagement\Models\AcademicSession;
use App\Modules\School\StudentManagement\Models\AcademicStudent;
use App\Modules\School\StudentManagement\Models\Guardian;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardWidgetController extends Controller
{
    private function user(Request $request): User
    {
        /** @var User $user */
        $user = $request->user();

        return $user;
    }

    /** Active academic session + current term */
    public function sessionInfo(Request $request): JsonResponse
    {
        $session = AcademicSession::active()->first();
        $term    = $session?->currentTerm()->first();

        return response()->json([
            'session_name' => $session?->name,
            'session_year' => $session?->year,
            'session_code' => $session?->code,
            'term_name'    => $term?->name,
            'term_start'   => $term ? Carbon::parse($term->start_date)->format('d M Y') : null,
            'term_end'     => $term ? Carbon::parse($term->end_date)->format('d M Y') : null,
            'term_status'  => $term?->status?->value,
        ]);
    }

    /** Active wards (enrolled students) linked to this guardian */
    public function myWards(Request $request): JsonResponse
    {
        $user = $this->user($request);

        $wardUserIds = Guardian::where('guardian_id', $user->id)->pluck('student_id');

        $wards = AcademicStudent::whereIn('user_id', $wardUserIds)
            ->where('is_active', true)
            ->with(['user', 'academicClass'])
            ->get()
            ->map(fn ($s) => [
                'uuid'  => $s->uuid,
                'name'  => $s->user?->name,
                'class' => $s->academicClass?->name,
            ])
            ->values();

        return response()->json($wards);
    }

    /** Fee invoice status counts for all wards */
    public function feeSummary(Request $request): JsonResponse
    {
        $user = $this->user($request);

        $wardUserIds = Guardian::where('guardian_id', $user->id)->pluck('student_id');

        $counts = FeeInvoice::whereIn('user_id', $wardUserIds)
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return response()->json([
            'pending'   => (int) ($counts[FeeInvoiceStatus::PENDING->value]   ?? 0),
            'partial'   => (int) ($counts[FeeInvoiceStatus::PARTIAL->value]   ?? 0),
            'paid'      => (int) ($counts[FeeInvoiceStatus::PAID->value]      ?? 0),
            'cancelled' => (int) ($counts[FeeInvoiceStatus::CANCELLED->value] ?? 0),
        ]);
    }

    /** Quick-access links for the guardian portal */
    public function accessLinks(Request $request): JsonResponse
    {
        $links = [
            ['title' => 'My Profile',      'href' => '/settings/profile',             'icon' => 'UserCircle'   ],
            ['title' => 'Appearance',      'href' => '/settings/appearance',          'icon' => 'Palette'      ],
            ['title' => 'Admission Application', 'href' => '/admissions/apply',             'icon' => 'ClipboardList'],
            ['title' => 'Track Admission', 'href' => '/admissions/track',             'icon' => 'FileSearch'   ],
            ['title' => 'Track Submission',      'href' => '/submissions/track',            'icon' => 'ListChecks'   ],
            ['title' => 'Students',        'href' => '/student-management/students',  'icon' => 'GraduationCap'],
            ['title' => 'Fee Invoices',    'href' => '/fees-management/fee-invoices', 'icon' => 'FileCheck2'   ],
            ['title' => 'Student Fees',    'href' => '/fees-management/student-fees', 'icon' => 'Receipt'      ],
        ];

        return response()->json($links);
    }
}
