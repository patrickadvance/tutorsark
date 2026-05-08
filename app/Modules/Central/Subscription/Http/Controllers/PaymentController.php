<?php

namespace App\Modules\Central\Subscription\Http\Controllers;

use App\Enums\InvoicePaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\InvoicePayment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class PaymentController extends Controller
{
    public function index(Request $request): Response
    {
        $query = InvoicePayment::with(['invoice.school', 'createdBy:id,name'])->latest();

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('reference', 'like', "%{$search}%")
                  ->orWhereHas('invoice', fn ($i) =>
                      $i->where('invoice_number', 'like', "%{$search}%")
                        ->orWhereHas('school', fn ($s) =>
                            $s->where('name', 'like', "%{$search}%")
                        )
                  );
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('channel')) {
            $query->where('channel', $request->input('channel'));
        }

        $payments = $query->paginate(25)->withQueryString()
            ->through(fn (InvoicePayment $p) => [
                'id'             => $p->id,
                'reference'      => $p->reference,
                'status'         => $p->status->value,
                'status_label'   => $p->status->label(),
                'status_variant' => $p->status->badgeVariant(),
                'amount'         => (float) $p->amount,
                'currency'       => $p->currency,
                'channel'        => $p->channel,
                'paid_at'        => $p->paid_at?->toISOString(),
                'created_at'     => $p->created_at->toISOString(),
                'invoice'        => [
                    'id'             => $p->invoice_id,
                    'invoice_number' => $p->invoice->invoice_number ?? '—',
                ],
                'school'         => [
                    'id'   => $p->invoice->school_id ?? null,
                    'name' => $p->invoice->school->name ?? '—',
                ],
            ]);

        $channels = DB::table('invoice_payments')
            ->select('channel')
            ->whereNotNull('channel')
            ->distinct()
            ->orderBy('channel')
            ->pluck('channel');

        return Inertia::render('staff/subscription/payments/Index', [
            'payments' => $payments,
            'statuses' => collect(InvoicePaymentStatus::cases())->map(fn (InvoicePaymentStatus $s) => [
                'value' => $s->value,
                'label' => $s->label(),
            ])->values(),
            'channels' => $channels,
            'filters'  => $request->only(['search', 'status', 'channel']),
        ]);
    }

    public function show(InvoicePayment $payment): Response
    {
        $payment->load(['invoice.school', 'invoice.subscription.plan', 'createdBy:id,name']);

        $invoice = $payment->invoice;

        return Inertia::render('staff/subscription/payments/Show', [
            'payment' => [
                'id'            => $payment->id,
                'reference'     => $payment->reference,
                'status'        => $payment->status->value,
                'status_label'  => $payment->status->label(),
                'status_variant' => $payment->status->badgeVariant(),
                'amount'        => (float) $payment->amount,
                'currency'      => $payment->currency,
                'channel'       => $payment->channel,
                'paid_at'       => $payment->paid_at?->toISOString(),
                'paystack_data' => $payment->paystack_data,
                'created_at'    => $payment->created_at->toISOString(),
                'created_by'    => $payment->createdBy?->name,
                'invoice'       => $invoice ? [
                    'id'             => $invoice->id,
                    'invoice_number' => $invoice->invoice_number,
                    'status'         => $invoice->status->value,
                    'status_label'   => $invoice->status->label(),
                    'status_variant' => $invoice->status->badgeVariant(),
                    'subtotal'       => (float) $invoice->subtotal,
                    'discount'       => (float) $invoice->discount,
                    'total'          => (float) $invoice->total,
                    'currency'       => $invoice->currency,
                    'charge_type_label' => $invoice->charge_type->label(),
                    'due_date'       => $invoice->due_date?->toISOString(),
                    'paid_at'        => $invoice->paid_at?->toISOString(),
                ] : null,
                'school'        => $invoice ? [
                    'id'   => $invoice->school_id,
                    'name' => $invoice->school->name ?? '—',
                ] : null,
                'subscription'  => $invoice?->subscription ? [
                    'id'   => $invoice->subscription_id,
                    'uuid' => $invoice->subscription->uuid,
                    'plan' => $invoice->subscription->plan->name ?? '—',
                ] : null,
            ],
        ]);
    }
}
