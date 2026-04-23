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
        return Inertia::render('school/dashboards/Admin', [
            'userName' => $request->user()->name,
        ]);
    }

    private function teacher(Request $request): Response
    {
        return Inertia::render('school/dashboards/Teacher', [
            'userName' => $request->user()->name,
        ]);
    }

    private function student(Request $request): Response
    {
        return Inertia::render('school/dashboards/Student', [
            'userName' => $request->user()->name,
        ]);
    }

    private function guardian(Request $request): Response
    {
        return Inertia::render('school/dashboards/Guardian', [
            'userName' => $request->user()->name,
        ]);
    }
}
