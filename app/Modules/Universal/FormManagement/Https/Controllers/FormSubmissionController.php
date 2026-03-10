<?php

namespace App\Modules\Universal\FormManagement\Https\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Universal\FormManagement\Actions\CreateFormSubmission;
use App\Modules\Universal\FormManagement\Enums\SubmissionStatus;
use App\Modules\Universal\FormManagement\Https\Requests\StoreFormSubmissionRequest;
use Illuminate\Validation\Rules\Enum;
use App\Modules\Universal\FormManagement\Models\Form;
use App\Modules\Universal\FormManagement\Models\FormSubmission;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FormSubmissionController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request, Form $form): Response
    {
        $this->authorize('viewAny', FormSubmission::class);

        $query = $form->submissions()->with(['form', 'applicant']);

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        if ($request->filled('search')) {
            $query->where(function ($q) use ($request) {
                $q->where('reference_code', 'like', '%' . $request->search . '%')
                  ->orWhereHas('applicant', function ($q) use ($request) {
                      $q->where('name', 'like', '%' . $request->search . '%')
                        ->orWhere('email', 'like', '%' . $request->search . '%');
                  });
            });
        }

        $submissions = $query->orderByDesc('submitted_at')->paginate(15)->withQueryString();
        $statuses = collect(SubmissionStatus::cases())->map(fn ($s) => ['value' => $s->value, 'label' => $s->label()]);

        $stats = [
            'total'    => $form->submissions()->count(),
            'by_status' => $form->submissions()->selectRaw('status, COUNT(*) as count')
                ->groupBy('status')
                ->pluck('count', 'status')
                ->toArray(),
        ];

        return Inertia::render('school/modules/form-management/submissions/Index', [
            'form'        => $form,
            'submissions' => $submissions,
            'statuses'    => $statuses,
            'stats'       => $stats,
            'filters'     => $request->only(['status', 'search']),
        ]);
    }

    public function trackIndex(Request $request): Response
    {
        $submission   = null;
        $statusChanges = null;
        $notFound     = false;

        if ($request->filled('reference_code')) {
            $found = FormSubmission::where('reference_code', $request->input('reference_code'))
                ->with(['form', 'statusChanges'])
                ->first();

            if ($found) {
                $statusChanges = $found->statusChanges->map(fn ($change) => [
                    'from_status' => $change->from_status
                        ? SubmissionStatus::tryFrom($change->from_status)?->label() ?? $change->from_status
                        : null,
                    'to_status'  => SubmissionStatus::tryFrom($change->to_status)?->label() ?? $change->to_status,
                    'reason'     => $change->reason,
                    'changed_at' => $change->changed_at,
                ]);

                $submission = [
                    'reference_code' => $found->reference_code,
                    'status'         => $found->status->value,
                    'status_label'   => $found->status->label(),
                    'status_color'   => $found->status->color(),
                    'submitted_at'   => $found->submitted_at,
                    'form_title'     => $found->form?->title,
                ];
            } else {
                $notFound = true;
            }
        }

        return Inertia::render('school/modules/form-management/submissions/Track', [
            'submission'    => $submission,
            'statusChanges' => $statusChanges,
            'notFound'      => $notFound,
            'queriedCode'   => $request->input('reference_code', ''),
        ]);
    }

    public function store(StoreFormSubmissionRequest $request, Form $form, CreateFormSubmission $action): RedirectResponse
    {
        if (! $form->is_active || ! $form->isOpen()) {
            return back()->with('error', 'This form is not currently accepting submissions.');
        }

        $user = Auth::user();

        if ($form->requires_authentication && ! $user) {
            return back()->with('error', 'You must be logged in to submit this form.');
        }

        if (! $form->allow_multiple_submissions && $user) {
            $existing = FormSubmission::where('form_id', $form->id)
                ->where('submitted_by', $user->id)
                ->exists();

            if ($existing) {
                return back()->with('error', 'You have already submitted this form.');
            }
        }

        $validated = $request->validated();

        $submission = $action->handle($form, $user, $validated['responses'], [
            'metadata' => $validated['metadata'] ?? [],
        ]);

        session(['reference_code' => $submission->reference_code]);

        return back()->with('success', 'Your submission has been received.');
    }

    public function show(FormSubmission $formSubmission): Response
    {
        $this->authorize('view', $formSubmission);

        $formSubmission->load(['form', 'applicant', 'responses.field.inputType', 'statusChanges.changedBy', 'reviews.reviewer']);

        return Inertia::render('school/modules/form-management/submissions/Show', [
            'submission' => $formSubmission,
            'statuses'   => collect(SubmissionStatus::cases())->map(fn ($s) => [
                'value'       => $s->value,
                'label'       => $s->label(),
                'variant'     => $s->color(),
                'destructive' => $s === SubmissionStatus::REJECTED,
            ]),
        ]);
    }

    public function storeReview(Request $request, FormSubmission $formSubmission): RedirectResponse
    {
        $this->authorize('view', $formSubmission);

        $request->validate([
            'rating'  => ['required', 'integer', 'min:1', 'max:5'],
            'message' => ['required', 'string', 'max:2000'],
        ]);

        $formSubmission->reviews()->create([
            'rating'      => $request->rating,
            'message'     => $request->message,
            'reviewer_id' => Auth::id(),
        ]);

        return back()->with('success', 'Review added successfully.');
    }

    public function exportCsv(FormSubmission $formSubmission): StreamedResponse
    {
        $this->authorize('view', $formSubmission);

        $formSubmission->load(['form', 'applicant', 'responses.field']);

        $filename = 'submission-' . $formSubmission->reference_code . '.csv';

        return response()->stream(function () use ($formSubmission) {
            $handle = fopen('php://output', 'w');

            fputcsv($handle, ['Reference Code', $formSubmission->reference_code]);
            fputcsv($handle, ['Form', $formSubmission->form?->title ?? 'N/A']);
            fputcsv($handle, ['Applicant', $formSubmission->applicant?->name ?? 'Anonymous']);
            fputcsv($handle, ['Status', $formSubmission->status->label()]);
            fputcsv($handle, ['Submitted At', $formSubmission->submitted_at?->format('Y-m-d H:i:s') ?? '']);
            fputcsv($handle, []);
            fputcsv($handle, ['Field', 'Value']);

            foreach ($formSubmission->responses as $response) {
                fputcsv($handle, [
                    $response->field?->label ?? 'Unknown Field',
                    $response->value ?? '',
                ]);
            }

            fclose($handle);
        }, 200, [
            'Content-Type'        => 'text/csv',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }

    public function downloadFile(Request $request, FormSubmission $formSubmission): mixed
    {
        $this->authorize('view', $formSubmission);

        $request->validate([
            'response' => ['required', 'string'],
            'file'     => ['nullable', 'integer', 'min:0'],
        ]);

        $response = $formSubmission->responses()
            ->where('uuid', $request->response)
            ->firstOrFail();

        $value        = $response->value;
        $originalName = null;
        $mimeType     = null;

        // Decode JSON-encoded file metadata written by CreateFormSubmission
        $decoded = json_decode($value, true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
            $index    = max(0, (int) $request->input('file', 0));
            $fileData = $decoded[$index] ?? $decoded[0] ?? null;

            if (! $fileData || ! isset($fileData['path'])) {
                abort(404, 'File not found.');
            }

            $value        = $fileData['path'];
            $originalName = $fileData['original_name'] ?? null;
            $mimeType     = $fileData['mime_type'] ?? null;
        }

        if (! $value || ! Storage::exists($value)) {
            abort(404, 'File not found.');
        }

        return Storage::download(
            $value,
            $originalName ?? basename($value),
            $mimeType ? ['Content-Type' => $mimeType] : []
        );
    }

    public function changeStatus(Request $request, FormSubmission $formSubmission): RedirectResponse
    {
        $this->authorize('update', $formSubmission);

        $request->validate([
            'status' => ['required', new Enum(SubmissionStatus::class)],
            'reason' => ['nullable', 'string', 'max:1000'],
        ]);

        $formSubmission->changeStatus(SubmissionStatus::from($request->status), Auth::user(), $request->reason);

        return back()->with('success', 'Submission status updated successfully.');
    }

    public function bulkUpdate(Request $request, Form $form): RedirectResponse
    {
        $this->authorize('update', FormSubmission::class);

        $request->validate([
            'submission_ids' => 'required|array|min:1',
            'submission_ids.*' => 'string',
            'status' => 'required|string|in:' . implode(',', array_column(SubmissionStatus::cases(), 'value')),
            'status_reason' => 'nullable|string|max:1000',
        ]);

        $submissions = $form->submissions()
            ->whereIn('uuid', $request->submission_ids)
            ->get();

        $updatedCount = 0;
        $newStatus = SubmissionStatus::from($request->status);

        foreach ($submissions as $submission) {
            $submission->changeStatus(
                newStatus: $newStatus,
                changedBy: Auth::user(),
                reason: $request->status_reason,
            );
            $updatedCount++;
        }

        return back()->with('success', "Successfully updated {$updatedCount} submission(s).");
    }

}
