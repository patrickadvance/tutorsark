<?php

namespace App\Modules\School\StudentManagement\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\School\PaymentManagement\Enums\InvoiceType;
use App\Modules\School\PaymentManagement\Models\Invoice;
use App\Modules\School\StudentManagement\Models\AcademicStudent;
use App\Modules\School\SessionManagement\Models\Term;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\View;

class FeeInvoiceDownloadController extends Controller
{
    use AuthorizesRequests;

    public function __invoke(AcademicStudent $academicStudent, Term $term): Response
    {
        $this->authorize('view', $academicStudent);

        $academicStudent->load([
            'user',
            'academicClass.session',
            'academicClass.arm.schoolClass',
        ]);

        $invoice = Invoice::query()
            ->where('user_id', $academicStudent->user_id)
            ->where('term_id', $term->id)
            ->where('type', InvoiceType::SCHOOL_FEE->value)
            ->first();

        $invoiceItems = $invoice
            ? $invoice->invoiceItems()->withoutTrashed()->with('itemable')->get()
            : collect();

        $fmt = fn ($v) => 'NGN ' . number_format((float) $v, 2);

        $fees = $invoiceItems->map(fn ($item) => [
            'fee_type'          => $item->title,
            'is_optional'       => false,
            'is_waived'         => $item->is_waived,
            'discount_reason'   => $item->discount_reason,
            'has_discount'      => (float) $item->discount_amount > 0,
            'formatted_amount'  => $fmt($item->unit_amount),
            'formatted_discount'=> $fmt($item->discount_amount),
            'formatted_net'     => $fmt($item->netAmount()),
        ])->values()->toArray();

        $totalCharged = $invoiceItems->filter(fn ($i) => ! $i->is_waived)
            ->sum(fn ($i) => $i->netAmount());

        $school = tenant();

        $data = [
            'school_name'         => $school?->name ?? config('app.name'),
            'school_address'      => $school?->address ?? null,
            'school_phone'        => $school?->phone ?? null,
            'school_email'        => $school?->email ?? null,
            'student_name'        => $academicStudent->user?->name ?? 'Student',
            'student_email'       => $academicStudent->user?->email ?? null,
            'class_name'          => $academicStudent->academicClass?->name,
            'session_name'        => $academicStudent->academicClass?->session?->name,
            'term_name'           => $term->name,
            'invoice_number'      => $invoice?->invoice_number,
            'invoice_status'      => $invoice?->status?->value ?? 'pending',
            'invoice_status_label'=> $invoice?->status?->label() ?? 'Pending',
            'issued_date'         => $invoice?->created_at?->format('d M Y') ?? now()->format('d M Y'),
            'due_date'            => $invoice?->due_date?->format('d M Y'),
            'notes'               => $invoice?->notes,
            'fees'                => $fees,
            'total_charged'       => $fmt($totalCharged),
        ];

        $html = View::make('pdf.fee-invoice', $data)->render();

        $options = new Options();
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'Helvetica');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        $filename = implode('-', array_filter([
            'invoice',
            $invoice?->invoice_number ? str_replace('/', '-', $invoice->invoice_number) : null,
            str($academicStudent->user?->name ?? 'student')->slug()->toString(),
            str($term->name)->slug()->toString(),
        ])) . '.pdf';

        return response($dompdf->output(), 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }
}
