<?php

namespace App\Http\Controllers\School;

use App\Enums\PortalEnum;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        /** @var PortalEnum|null $portal */
        $portal = $request->attributes->get('active_portal');

        return match ($portal) {
            PortalEnum::TEACHER  => $this->teacher($request),
            PortalEnum::STUDENT  => $this->student($request),
            PortalEnum::GUARDIAN => $this->guardian($request),
            default              => $this->admin($request),
        };
    }

    private function admin(Request $request): Response
    {
        $user = $request->user();

        $isAdmin      = $user->hasAnyRole(['school-admin', 'admin']);
        $isBursar     = $user->hasRole('bursar');
        $isDivHead    = $user->hasRole('division-head');
        $isClassTeach = $user->hasAnyRole(['class-teacher', 'assistant-class-teacher']);

        $widgets = [];

        // Row 1 — full-width overview
        if ($isAdmin || $isDivHead) {
            $widgets[] = 'overview';
        }

        // Row 2 — full-width quick access links
        $widgets[] = 'access_links';

        // Row 3 — paired half-width stat cards: session + admissions
        if ($isAdmin || $isDivHead) {
            $widgets[] = 'session_info';
        }
        if ($isAdmin) {
            $widgets[] = 'admissions';
        }

        // Row 3 — paired half-width stat cards: fees + attendance today
        if ($isAdmin || $isBursar) {
            $widgets[] = 'fees';
        }
        if ($isAdmin || $isDivHead || $isClassTeach) {
            $widgets[] = 'attendance_today';
        }

        // Rows 4+ — full-width chart / list widgets
        if ($isAdmin || $isBursar) {
            $widgets[] = 'fee_collection_chart';
        }
        if ($isAdmin || $isDivHead || $isClassTeach) {
            $widgets[] = 'attendance_trend';
        }
        if ($isAdmin || $isDivHead) {
            $widgets[] = 'enrollment_by_class';
        }
        if ($isAdmin) {
            $widgets[] = 'recent_applications';
        }

        return Inertia::render('school/dashboards/Admin', [
            'userName' => $user->name,
            'widgets'  => $widgets,
        ]);
    }

    private function teacher(Request $request): Response
    {
        $user = $request->user();

        $isClassRole = $user->hasAnyRole(['class-teacher', 'assistant-class-teacher', 'division-head']);

        // Everyone in the teacher portal sees access links and session info
        $widgets = ['access_links', 'session_info'];

        // Class management roles: add class list + attendance widgets
        if ($isClassRole) {
            $widgets[] = 'my_classes';
            $widgets[] = 'attendance_today';
            $widgets[] = 'attendance_trend';
        }

        return Inertia::render('school/dashboards/Teacher', [
            'userName' => $user->name,
            'widgets'  => $widgets,
        ]);
    }

    private function student(Request $request): Response
    {
        $widgets = [
            'access_links',
            'session_info',
            'my_results',
            'attendance_summary',
        ];

        return Inertia::render('school/dashboards/Student', [
            'userName' => $request->user()->name,
            'widgets'  => $widgets,
        ]);
    }

    private function guardian(Request $request): Response
    {
        $widgets = [
            'access_links',
            'session_info',
            'my_wards',
            'fee_summary',
        ];

        return Inertia::render('school/dashboards/Guardian', [
            'userName' => $request->user()->name,
            'widgets'  => $widgets,
        ]);
    }
}
