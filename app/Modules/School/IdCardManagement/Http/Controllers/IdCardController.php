<?php

namespace App\Modules\School\IdCardManagement\Http\Controllers;

use App\Enums\MorphAlias;
use App\Http\Controllers\Controller;
use App\Modules\School\IdCardManagement\Actions\IssueIdCard;
use App\Modules\School\IdCardManagement\Enums\IdCardStatus;
use App\Modules\School\IdCardManagement\Http\Requests\ChangeIdCardStatusRequest;
use App\Modules\School\IdCardManagement\Http\Requests\IssueIdCardRequest;
use App\Modules\School\IdCardManagement\Http\Requests\UpdateIdCardRequest;
use App\Modules\School\IdCardManagement\Models\IdCard;
use App\Modules\School\StaffManagement\Models\StaffProfile;
use App\Modules\School\StudentManagement\Models\AcademicStudent;
use BaconQrCode\Renderer\GDLibRenderer;
use BaconQrCode\Writer;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class IdCardController extends Controller
{
    use AuthorizesRequests;

    /**
     * List all issued ID cards.
     */
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', IdCard::class);

        $query = IdCard::with([
            'identifiable' => function (MorphTo $morphTo) {
                $morphTo->constrain([
                    StaffProfile::class    => fn ($q) => $q->with('user'),
                    AcademicStudent::class => fn ($q) => $q->with(['user', 'studentProfile']),
                ]);
            },
            'statusChangedBy',
            'academicSession',
        ]);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('card_number', 'like', "%{$search}%")
                  ->orWhere('rfid_uid', 'like', "%{$search}%")
                  ->orWhereHasMorph('identifiable', [StaffProfile::class, AcademicStudent::class], function ($m) use ($search) {
                      $m->whereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%"));
                  });
            });
        }

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        if ($request->filled('type') && $request->type !== 'all') {
            $map = ['staff' => MorphAlias::StaffProfile->value, 'student' => MorphAlias::AcademicStudent->value];
            if (isset($map[$request->type])) {
                $query->where('identifiable_type', $map[$request->type]);
            }
        }

        if ($request->filled('rfid') && $request->rfid === 'none') {
            $query->whereNull('rfid_uid');
        }

        $query->orderBy('created_at', 'desc');

        $stats = [
            'total'    => IdCard::count(),
            'active'   => IdCard::where('status', IdCardStatus::ACTIVE)->count(),
            'no_rfid'  => IdCard::whereNull('rfid_uid')->count(),
            'staff'    => IdCard::where('identifiable_type', MorphAlias::StaffProfile->value)->count(),
            'students' => IdCard::where('identifiable_type', MorphAlias::AcademicStudent->value)->count(),
        ];

        $idCards = $query->paginate(20)->withQueryString()->through(function (IdCard $card) {
            $identifiable = $card->identifiable;
            $isStaff = $identifiable instanceof StaffProfile;
            return [
                'uuid'             => $card->uuid,
                'card_number'      => $card->card_number,
                'rfid_uid'         => $card->rfid_uid,
                'issued_at'        => $card->issued_at?->format('d M Y'),
                'session_code'     => $card->academicSession?->code,
                'is_active'        => $card->is_active,
                'status'           => $card->status?->value,
                'status_label'     => $card->status?->label(),
                'status_variant'   => $card->status?->badgeVariant(),
                'status_at'        => $card->status_at?->format('d M Y, H:i'),
                'status_by_name'   => $card->statusChangedBy?->name,
                'holder_name'      => $identifiable?->user?->name ?? '—',
                'holder_type'      => $isStaff ? 'Staff' : 'Student',
                'holder_number'    => $isStaff
                    ? ($identifiable?->staff_number ?? '—')
                    : ($identifiable?->studentProfile?->admission_number ?? '—'),
                'holder_uuid'      => $identifiable?->uuid,
                'download_url'     => route('school.id-card-management.id-cards.download', $card->uuid),
            ];
        });

        return Inertia::render('school/modules/id-card-management/Index', [
            'idCards'  => $idCards,
            'stats'    => $stats,
            'statuses' => IdCardStatus::options(),
            'filters'  => $request->only(['search', 'status', 'type', 'rfid']),
        ]);
    }

    /**
     * Issue an ID card to a staff profile.
     */
    public function issueForStaff(IssueIdCardRequest $request, StaffProfile $staff, IssueIdCard $action): RedirectResponse
    {
        $this->authorize('create', IdCard::class);

        if ($staff->idCard()->where('status', IdCardStatus::ACTIVE->value)->exists()) {
            return redirect()->back()->with('error', 'This staff member already has an active ID card. Change its status before issuing a new one.');
        }

        $idCard = $action->handle($staff, $request->validated());

        return redirect()->back()->with('success', "ID card {$idCard->card_number} issued successfully.");
    }

    /**
     * Issue an ID card to a student enrollment (AcademicStudent).
     */
    public function issueForStudent(IssueIdCardRequest $request, AcademicStudent $student, IssueIdCard $action): RedirectResponse
    {
        $this->authorize('create', IdCard::class);

        if ($student->idCard()->where('status', IdCardStatus::ACTIVE->value)->exists()) {
            return redirect()->back()->with('error', 'This student already has an active ID card. Change its status before issuing a new one.');
        }

        $student->loadMissing('academicClass');
        $data = array_merge($request->validated(), [
            'academic_session_id' => $student->academicClass?->academic_session_id,
        ]);

        $idCard = $action->handle($student, $data);

        return redirect()->back()->with('success', "ID card {$idCard->card_number} issued successfully.");
    }

    /**
     * Update card details (RFID UID).
     */
    public function update(UpdateIdCardRequest $request, IdCard $idCard): RedirectResponse
    {
        $this->authorize('update', $idCard);

        $idCard->update($request->validated());

        return redirect()->back()->with('success', 'ID card updated successfully.');
    }

    /**
     * Change the status of an ID card (revoke, mark lost, re-activate, etc.).
     */
    public function changeStatus(ChangeIdCardStatusRequest $request, IdCard $idCard): RedirectResponse
    {
        $this->authorize('revoke', $idCard);

        $status = IdCardStatus::from($request->validated('status'));
        $reason = $request->validated('reason');

        $idCard->changeStatus($status, reason: $reason);

        return redirect()->back()->with('success', 'ID card status updated to ' . $status->label() . '.');
    }

    /**
     * Download the PDF for any ID card (staff or student).
     */
    public function download(IdCard $idCard): \Illuminate\Http\Response
    {
        $this->authorize('view', $idCard);

        $isStaff = $idCard->identifiable_type === MorphAlias::StaffProfile->value;

        if ($isStaff) {
            $idCard->load('identifiable.user.profile', 'identifiable.primaryDepartment');
            $identifiable = $idCard->identifiable;
            $holder = [
                'name'         => $identifiable?->user?->name ?? '—',
                'number'       => $identifiable?->staff_number ?? '—',
                'detail'       => $identifiable?->primaryDepartment?->name ?? '—',
                'detail_label' => 'Dept',
                'extra'        => $identifiable?->employment_type?->value ?? '',
                'type'         => 'Staff',
                'photo'        => $this->avatarToBase64($identifiable?->user?->profile?->avatar),
            ];
        } else {
            $idCard->load([
                'identifiable.user.profile',
                'identifiable.studentProfile',
                'identifiable.academicClass.session',
                'academicSession',
            ]);
            $identifiable = $idCard->identifiable;
            $holder = [
                'name'         => $identifiable?->user?->name ?? '—',
                'number'       => $identifiable?->studentProfile?->admission_number ?? '—',
                'detail'       => $identifiable?->academicClass?->name ?? '—',
                'detail_label' => 'Class',
                'extra'        => $identifiable?->academicClass?->session?->code ?? '',
                'type'         => 'Student',
                'photo'        => $this->avatarToBase64($identifiable?->user?->profile?->avatar),
            ];
        }

        $html = view('school.id-card-pdf', [
            'holder' => $holder,
            'card'   => $idCard,
            'school' => [
                'name'    => tenant('name') ?? config('app.name'),
                'address' => tenant('address') ?? '',
                'phone'   => tenant('phone') ?? '',
                'logo'    => $this->avatarToBase64(tenant()?->logo),
            ],
            'qrCode' => $this->generateQrCode($idCard->card_number),
        ])->render();

        $options = new Options();
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isRemoteEnabled', false);

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper([0, 0, 152.87, 242.65], 'portrait');
        $dompdf->render();

        $filename = Str::slug($holder['name'] . '-id-card') . '.pdf';

        return response($dompdf->output(), 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }

    /**
     * Fetch an avatar URL and return it as a base64 data URI for inline PDF embedding.
     * Returns null when no avatar is available or it cannot be fetched.
     */
    private function avatarToBase64(?string $url): ?string
    {
        if (! $url) {
            return null;
        }

        try {
            // Extract only the path from the URL
            $path = parse_url($url, PHP_URL_PATH);

            if (! $path) {
                return null;
            }

            // Convert /storage/... to relative storage path
            $relativePath = str_replace('/storage/', '', $path);

            // Absolute filesystem path
            $storagePath = storage_path('app/public/' . $relativePath);

            if (! file_exists($storagePath) || ! is_file($storagePath)) {
                return null;
            }

            $data = file_get_contents($storagePath);

            if ($data === false) {
                return null;
            }

            $mime = mime_content_type($storagePath) ?: 'image/jpeg';

            return 'data:' . $mime . ';base64,' . base64_encode($data);
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Generate a QR code SVG as a base64 data URI.
     */
    private function generateQrCode(string $data): string
    {
        $renderer = new GDLibRenderer(160, 0);

        $writer = new Writer($renderer);

        $svg = $writer->writeString($data);

        return 'data:image/svg+xml;base64,' . base64_encode($svg);
    }
}
