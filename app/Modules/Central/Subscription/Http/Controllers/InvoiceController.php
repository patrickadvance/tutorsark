<?php

namespace App\Modules\Central\Subscription\Http\Controllers;

use App\Enums\ChargeType;
use App\Enums\InvoiceStatus;
use App\Http\Controllers\Controller;
use App\Models\SubscriptionInvoice;
use App\Modules\Central\Subscription\Http\Requests\UpdateInvoiceRequest;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class InvoiceController extends Controller
{
    public function index(): Response
    {
        $invoices = SubscriptionInvoice::with(['school:id,name', 'subscription:id,uuid'])
            ->latest()
            ->paginate(25)
            ->through(fn(SubscriptionInvoice $inv) => [
                'id'                    => $inv->id,
                'uuid'                  => $inv->uuid,
                'invoice_number'        => $inv->invoice_number,
                'school'                => ['id' => $inv->school_id, 'name' => $inv->school->name ?? '—'],
                'subscription_id'       => $inv->subscription_id,
                'status'                => $inv->status->value,
                'status_label'          => $inv->status->label(),
                'status_color'          => $inv->status->color(),
                'charge_type'           => $inv->charge_type->value,
                'charge_type_label'     => $inv->charge_type->label(),
                'academic_session_uuid' => $inv->academic_session_uuid,
                'class_arms'            => $inv->class_arms,
                'subtotal'              => (float) $inv->subtotal,
                'discount'              => (float) $inv->discount,
                'total'                 => (float) $inv->total,
                'currency'              => $inv->currency,
                'due_date'              => $inv->due_date?->toISOString(),
                'paid_at'               => $inv->paid_at?->toISOString(),
                'created_at'            => $inv->created_at->toISOString(),
            ]);

        return Inertia::render('staff/subscription/invoices/Index', [
            'invoices'    => $invoices,
            'statuses'    => collect(InvoiceStatus::cases())->map(fn($s) => [
                'value' => $s->value,
                'label' => $s->label(),
            ]),
            'chargeTypes' => collect(ChargeType::cases())->map(fn($c) => [
                'value' => $c->value,
                'label' => $c->label(),
            ]),
        ]);
    }

    public function show(SubscriptionInvoice $invoice): Response
    {
        $invoice->load(['school', 'subscription.plan', 'recordedBy:id,name']);

        return Inertia::render('staff/subscription/invoices/Show', [
            'invoice' => [
                'id'                    => $invoice->id,
                'uuid'                  => $invoice->uuid,
                'invoice_number'        => $invoice->invoice_number,
                'school'                => ['id' => $invoice->school_id, 'name' => $invoice->school->name],
                'subscription'          => [
                    'id'   => $invoice->subscription_id,
                    'uuid' => $invoice->subscription->uuid,
                    'plan' => $invoice->subscription->plan->name ?? '—',
                ],
                'status'                => $invoice->status->value,
                'status_label'          => $invoice->status->label(),
                'status_color'          => $invoice->status->color(),
                'charge_type'           => $invoice->charge_type->value,
                'charge_type_label'     => $invoice->charge_type->label(),
                'academic_session_uuid' => $invoice->academic_session_uuid,
                'class_arms'            => $invoice->class_arms,
                'subtotal'              => (float) $invoice->subtotal,
                'discount'              => (float) $invoice->discount,
                'total'                 => (float) $invoice->total,
                'currency'              => $invoice->currency,
                'due_date'              => $invoice->due_date?->toISOString(),
                'paid_at'               => $invoice->paid_at?->toISOString(),
                'payment_method'        => $invoice->payment_method,
                'payment_reference'     => $invoice->payment_reference,
                'notes'                 => $invoice->notes,
                'recorded_by'           => $invoice->recordedBy?->name,
                'created_at'            => $invoice->created_at->toISOString(),
            ],
        ]);
    }

    public function update(UpdateInvoiceRequest $request, SubscriptionInvoice $invoice): RedirectResponse
    {
        $data = $request->validated();

        // Auto-set paid_at when marked as paid
        if (isset($data['status']) && $data['status'] === InvoiceStatus::PAID->value && ! $invoice->paid_at) {
            $data['paid_at'] = now();
        }

        // Recompute total if subtotal or discount changed
        if (isset($data['subtotal']) || isset($data['discount'])) {
            $subtotal      = $data['subtotal'] ?? (float) $invoice->subtotal;
            $discount      = $data['discount'] ?? (float) $invoice->discount;
            $data['total'] = $subtotal - $discount;
        }

        $invoice->update($data);

        return back()->with('success', 'Invoice updated successfully.');
    }
}
