<?php

namespace App\Modules\School\TimetableManagement\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\School\ClassManagement\Models\AcademicClass;
use App\Modules\School\ClassManagement\Models\ClassRoom;
use App\Modules\School\SessionManagement\Models\Term;
use App\Modules\School\SubjectManagement\Models\SubjectAllocation;
use App\Modules\School\TimetableManagement\Models\Period;
use App\Modules\School\TimetableManagement\Models\Timetable;
use App\Modules\School\TimetableManagement\Models\TimetableEntry;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class TimetableController extends Controller
{
    use AuthorizesRequests;

    /**
     * Get-or-create a timetable for the given class + term, then render the grid.
     */
    public function showForClass(AcademicClass $academicClass, Term $term): Response
    {
        $this->authorize('create', Timetable::class);

        $timetable = Timetable::firstOrCreate(
            ['academic_class_id' => $academicClass->id, 'term_id' => $term->id],
            ['status' => 'draft']
        );

        $terms = Term::where('academic_session_id', $academicClass->academic_session_id)
            ->orderBy('position')
            ->get()
            ->map(fn (Term $t) => ['uuid' => $t->uuid, 'name' => $t->name]);

        return $this->renderShow($timetable, $terms);
    }

    /**
     * Show the weekly timetable grid.
     */
    public function show(Timetable $timetable): Response
    {
        $this->authorize('view', $timetable);

        return $this->renderShow($timetable, collect());
    }

    // ─────────────────────────────────────────────────────────────────────────

    private function renderShow(Timetable $timetable, $terms): Response
    {
        $timetable->load(['academicClass.schoolClass.division', 'academicClass.session', 'term']);

        $academicClass = $timetable->academicClass;
        $division      = $academicClass->schoolClass?->division;

        // Periods for this class's division
        $periods = Period::when(
            $division,
            fn ($q) => $q->where('division_id', $division->id),
            fn ($q) => $q->whereNull('division_id')
        )
            ->orderBy('start_time')
            ->get()
            ->map(fn (Period $p) => [
                'uuid'       => $p->uuid,
                'name'       => $p->name,
                'start_time' => $p->start_time,
                'end_time'   => $p->end_time,
                'is_break'   => $p->is_break,
            ]);

        // All entries for this timetable
        $entries = TimetableEntry::where('timetable_id', $timetable->id)
            ->with(['period', 'subjectAllocation.subject', 'subjectAllocation.teacher', 'classRoom'])
            ->get()
            ->map(fn (TimetableEntry $e) => [
                'uuid'        => $e->uuid,
                'day_of_week' => $e->day_of_week,
                'notes'       => $e->notes,
                'period_uuid' => $e->period->uuid,
                'subjectAllocation' => $e->subjectAllocation ? [
                    'uuid'    => $e->subjectAllocation->uuid,
                    'subject' => [
                        'name' => $e->subjectAllocation->subject->name,
                        'code' => $e->subjectAllocation->subject->code,
                    ],
                    'teacher' => $e->subjectAllocation->teacher
                        ? ['name' => $e->subjectAllocation->teacher->name]
                        : null,
                ] : null,
                'classRoom' => $e->classRoom
                    ? ['uuid' => $e->classRoom->uuid, 'name' => $e->classRoom->name]
                    : null,
            ]);

        // Subject allocations for this class (dropdown options)
        $allocations = SubjectAllocation::where('academic_class_id', $academicClass->id)
            ->with(['subject', 'teacher'])
            ->get()
            ->map(fn ($a) => [
                'uuid'    => $a->uuid,
                'label'   => $a->subject->code.' — '.$a->subject->name.($a->teacher ? ' ('.$a->teacher->name.')' : ''),
                'subject' => ['name' => $a->subject->name, 'code' => $a->subject->code],
                'teacher' => $a->teacher ? ['name' => $a->teacher->name] : null,
            ]);

        // All classrooms
        $classrooms = ClassRoom::orderBy('name')
            ->get(['uuid', 'name'])
            ->map(fn ($r) => ['uuid' => $r->uuid, 'name' => $r->name]);

        $workingDays = config('school.attendance.working_days', [1, 2, 3, 4, 5]);

        $canEdit = Auth::user()->can('update', $timetable);

        return Inertia::render('school/modules/timetable-management/timetables/Show', [
            'timetable' => [
                'uuid'         => $timetable->uuid,
                'status'       => $timetable->status,
                'published_at' => $timetable->published_at?->format('d M Y'),
            ],
            'academicClass' => [
                'uuid'     => $academicClass->uuid,
                'name'     => $academicClass->name,
                'division' => $division ? ['uuid' => $division->uuid, 'name' => $division->name] : null,
                'session'  => $academicClass->session
                    ? ['uuid' => $academicClass->session->uuid, 'name' => $academicClass->session->name]
                    : null,
            ],
            'term'        => ['uuid' => $timetable->term->uuid, 'name' => $timetable->term->name],
            'periods'     => $periods,
            'entries'     => $entries,
            'allocations' => $allocations,
            'classrooms'  => $classrooms,
            'workingDays' => $workingDays,
            'canEdit'     => $canEdit,
            'terms'       => $terms,
        ]);
    }

    /**
     * Download the timetable for a class + term as a PDF.
     */
    public function download(AcademicClass $academicClass, Term $term): HttpResponse
    {
        $this->authorize('viewAny', Timetable::class);

        $timetable = Timetable::where('academic_class_id', $academicClass->id)
            ->where('term_id', $term->id)
            ->first();

        $academicClass->load(['schoolClass.division', 'session']);
        $division = $academicClass->schoolClass?->division;

        $periods = Period::when(
            $division,
            fn ($q) => $q->where('division_id', $division->id),
            fn ($q) => $q->whereNull('division_id')
        )
            ->orderBy('start_time')
            ->get();

        $workingDays = config('school.attendance.working_days', [1, 2, 3, 4, 5]);

        $dayLabels = [1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday', 7 => 'Sunday'];
        $days = array_map(fn ($iso) => ['iso' => $iso, 'label' => $dayLabels[$iso] ?? "Day {$iso}"], $workingDays);

        $slots = $periods->map(fn (Period $p) => [
            'key'        => $p->uuid,
            'name'       => $p->name,
            'start_time' => $p->start_time,
            'end_time'   => $p->end_time,
            'is_break'   => (bool) $p->is_break,
        ])->values()->toArray();

        $entryMap = [];

        if ($timetable) {
            TimetableEntry::where('timetable_id', $timetable->id)
                ->with(['period', 'subjectAllocation.subject', 'subjectAllocation.teacher', 'classRoom'])
                ->get()
                ->each(function (TimetableEntry $e) use (&$entryMap) {
                    $mapKey = $e->period->uuid . '_' . $e->day_of_week;
                    $entryMap[$mapKey] = [
                        'subjectCode' => $e->subjectAllocation?->subject?->code ?? '—',
                        'subjectName' => $e->subjectAllocation?->subject?->name ?? '',
                        'detail'      => $e->subjectAllocation?->teacher?->name ?? '',
                        'room'        => $e->classRoom?->name ?? '',
                    ];
                });
        }

        $sessionName  = $academicClass->session?->name ?? '';
        $divisionName = $division?->name ?? '';
        $subtitle     = collect([$sessionName, $divisionName])->filter()->implode(' · ');

        $html = view('school.timetable-pdf', [
            'schoolName' => tenant('name') ?? config('app.name'),
            'title'      => $academicClass->name . ' — ' . $term->name . ' Timetable',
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

        $filename = Str::slug($academicClass->name . '-' . $term->name . '-timetable') . '.pdf';

        return response($dompdf->output(), 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }

    /**
     * Publish the timetable (draft → published).
     */
    public function publish(Timetable $timetable): RedirectResponse
    {
        $this->authorize('update', $timetable);

        $timetable->update([
            'status'       => 'published',
            'published_by' => Auth::id(),
            'published_at' => now(),
        ]);

        return redirect()->back()->with('success', 'Timetable published successfully.');
    }
}
