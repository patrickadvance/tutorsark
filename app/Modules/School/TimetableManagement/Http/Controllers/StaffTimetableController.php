<?php

namespace App\Modules\School\TimetableManagement\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\School\SessionManagement\Models\Term;
use App\Modules\School\StaffManagement\Models\StaffProfile;
use App\Modules\School\TimetableManagement\Models\Timetable;
use App\Modules\School\TimetableManagement\Models\TimetableEntry;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class StaffTimetableController extends Controller
{
    use AuthorizesRequests;

    /**
     * List all active staff so an admin can drill into each person's schedule.
     */
    public function index(): Response
    {
        $this->authorize('viewAny', Timetable::class);

        $today = now()->toDateString();

        $currentTerm = Term::where('start_date', '<=', $today)
            ->where('end_date', '>=', $today)
            ->first();

        // One query: entry counts per user for the current term
        $entryCounts = $currentTerm
            ? TimetableEntry::whereHas('timetable', fn ($q) => $q->where('term_id', $currentTerm->id))
                ->join('subject_allocations', 'timetable_entries.subject_allocation_id', '=', 'subject_allocations.id')
                ->selectRaw('subject_allocations.teacher_id, COUNT(*) as cnt')
                ->groupBy('subject_allocations.teacher_id')
                ->pluck('cnt', 'subject_allocations.teacher_id')
            : collect();

        $staff = StaffProfile::with('user')
            ->active()
            ->orderBy('id')
            ->get()
            ->map(fn (StaffProfile $s) => [
                'uuid'         => $s->uuid,
                'name'         => $s->user->name,
                'entriesCount' => $entryCounts->get($s->user_id, 0),
            ]);

        return Inertia::render('school/modules/timetable-management/staff/Index', [
            'staff'       => $staff,
            'currentTerm' => $currentTerm ? ['uuid' => $currentTerm->uuid, 'name' => $currentTerm->name] : null,
        ]);
    }

    /**
     * Show a single staff member's weekly timetable for a chosen term.
     */
    public function show(Request $request, StaffProfile $staff): Response
    {
        $this->authorize('viewAny', Timetable::class);

        $staff->load('user');

        $today = now()->toDateString();

        // All terms ordered most-recent-first for the term selector
        $terms = Term::orderByDesc('start_date')
            ->get(['id', 'uuid', 'name', 'start_date', 'end_date']);

        $termUuid = $request->query('term');

        $term = $termUuid
            ? $terms->firstWhere('uuid', $termUuid)
            : ($terms->first(fn ($t) => $t->start_date <= $today && $t->end_date >= $today) ?? $terms->first());

        $entries = collect();

        if ($term) {
            $entries = TimetableEntry::whereHas(
                'timetable', fn ($q) => $q->where('term_id', $term->id)
            )
                ->whereHas('subjectAllocation', fn ($q) => $q->where('teacher_id', $staff->user_id))
                ->with([
                    'period',
                    'subjectAllocation.subject',
                    'timetable.academicClass',
                    'classRoom',
                ])
                ->orderBy('day_of_week')
                ->get()
                ->map(fn (TimetableEntry $e) => [
                    'uuid'        => $e->uuid,
                    'day_of_week' => $e->day_of_week,
                    'period'      => [
                        'uuid'       => $e->period->uuid,
                        'name'       => $e->period->name,
                        'start_time' => $e->period->start_time,
                        'end_time'   => $e->period->end_time,
                        'is_break'   => $e->period->is_break,
                    ],
                    'subject'       => [
                        'name' => $e->subjectAllocation->subject->name,
                        'code' => $e->subjectAllocation->subject->code,
                    ],
                    'academicClass' => [
                        'uuid' => $e->timetable->academicClass->uuid,
                        'name' => $e->timetable->academicClass->name,
                    ],
                    'classRoom'     => $e->classRoom
                        ? ['uuid' => $e->classRoom->uuid, 'name' => $e->classRoom->name]
                        : null,
                ]);
        }

        $workingDays = config('school.attendance.working_days', [1, 2, 3, 4, 5]);

        return Inertia::render('school/modules/timetable-management/staff/Show', [
            'staff'       => ['uuid' => $staff->uuid, 'name' => $staff->user->name],
            'entries'     => $entries,
            'terms'       => $terms->map(fn ($t) => ['uuid' => $t->uuid, 'name' => $t->name])->values(),
            'currentTerm' => $term ? ['uuid' => $term->uuid, 'name' => $term->name] : null,
            'workingDays' => $workingDays,
        ]);
    }

    /**
     * Download a staff member's timetable for a chosen term as a PDF.
     */
    public function download(Request $request, StaffProfile $staff): HttpResponse
    {
        $this->authorize('viewAny', Timetable::class);

        $staff->load('user');

        $today = now()->toDateString();

        $terms = Term::orderByDesc('start_date')
            ->get(['id', 'uuid', 'name', 'start_date', 'end_date']);

        $termUuid = $request->query('term');

        $term = $termUuid
            ? $terms->firstWhere('uuid', $termUuid)
            : ($terms->first(fn ($t) => $t->start_date <= $today && $t->end_date >= $today) ?? $terms->first());

        $entries = collect();

        if ($term) {
            $entries = TimetableEntry::whereHas(
                'timetable', fn ($q) => $q->where('term_id', $term->id)
            )
                ->whereHas('subjectAllocation', fn ($q) => $q->where('teacher_id', $staff->user_id))
                ->with([
                    'period',
                    'subjectAllocation.subject',
                    'timetable.academicClass',
                    'classRoom',
                ])
                ->orderBy('day_of_week')
                ->get();
        }

        $workingDays = config('school.attendance.working_days', [1, 2, 3, 4, 5]);

        $dayLabels = [1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday', 7 => 'Sunday'];
        $days = array_map(fn ($iso) => ['iso' => $iso, 'label' => $dayLabels[$iso] ?? "Day {$iso}"], $workingDays);

        // Build unique time slots from entries, sorted by start_time
        $seen  = [];
        $slots = [];
        foreach ($entries as $e) {
            $uuid = $e->period->uuid;
            if (! isset($seen[$uuid])) {
                $seen[$uuid] = true;
                $slots[] = [
                    'key'        => $uuid,
                    'name'       => $e->period->name,
                    'start_time' => $e->period->start_time,
                    'end_time'   => $e->period->end_time,
                    'is_break'   => false,
                ];
            }
        }
        usort($slots, fn ($a, $b) => strcmp($a['start_time'], $b['start_time']));

        $entryMap = [];
        foreach ($entries as $e) {
            $mapKey = $e->period->uuid . '_' . $e->day_of_week;
            $entryMap[$mapKey] = [
                'subjectCode' => $e->subjectAllocation?->subject?->code ?? '—',
                'subjectName' => $e->subjectAllocation?->subject?->name ?? '',
                'detail'      => $e->timetable?->academicClass?->name ?? '',
                'room'        => $e->classRoom?->name ?? '',
            ];
        }

        $termName = $term?->name ?? '';
        $subtitle = $term?->session?->name ?? '';

        $html = view('school.timetable-pdf', [
            'schoolName' => tenant('name') ?? config('app.name'),
            'title'      => $staff->user->name . ' — ' . $termName . ' Timetable',
            'subtitle'   => $subtitle,
            'days'       => $days,
            'slots'      => $slots,
            'entryMap'   => $entryMap,
        ])->render();

        $options = new Options();
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isRemoteEnabled', false);

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();

        $filename = Str::slug($staff->user->name . '-' . $termName . '-timetable') . '.pdf';

        return response($dompdf->output(), 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }
}
