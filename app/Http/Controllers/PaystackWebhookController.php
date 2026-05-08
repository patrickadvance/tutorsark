<?php

namespace App\Http\Controllers;

use App\Enums\InvoiceStatus;
use App\Models\InvoicePayment;
use App\Services\PaystackService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;

class PaystackWebhookController extends Controller
{
    public function __invoke(Request $request, PaystackService $paystack): Response
    {
        $signature = $request->header('x-paystack-signature', '');
        $body      = $request->getContent();

        if (! $paystack->isValidWebhook($signature, $body)) {
            return response('Unauthorized', 401);
        }

        $event = $request->input('event');
        $data  = $request->input('data', []);

        if ($event === 'charge.success') {
            $this->handleChargeSuccess((array) $data);
        }

        return response('OK', 200);
    }

    private function handleChargeSuccess(array $data): void
    {
        $reference = $data['reference'] ?? null;

        if (! $reference) {
            return;
        }

        $payment = InvoicePayment::query()->where('reference', $reference)->first();

        if (! $payment) {
            Log::warning("Paystack webhook: no InvoicePayment found for reference [{$reference}]");
            return;
        }

        // Idempotent — skip if already recorded as success
        if ($payment->status === 'success') {
            return;
        }

        $payment->update([
            'status'        => 'success',
            'channel'       => $data['channel'] ?? null,
            'paystack_data' => $data,
            'paid_at'       => now(),
        ]);

        $invoice = $payment->invoice;

        if ($invoice && in_array($invoice->status->value, [InvoiceStatus::PENDING->value, InvoiceStatus::OVERDUE->value], true)) {
            $invoice->update([
                'status'  => InvoiceStatus::PAID->value,
                'paid_at' => now(),
            ]);
        }
    }
}
