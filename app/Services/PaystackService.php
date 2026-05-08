<?php

namespace App\Services;

use App\Enums\InvoicePaymentStatus;
use App\Models\InvoicePayment;
use App\Models\SubscriptionInvoice;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class PaystackService
{
    private string $secretKey;
    private const BASE_URL = 'https://api.paystack.co';

    public function __construct()
    {
        $this->secretKey = config('services.paystack.secret');
    }

    /**
     * Initialize a Paystack transaction for the given invoice.
     * Creates a pending InvoicePayment record and returns the Paystack access_code + reference.
     *
     * @return array{access_code: string, reference: string, authorization_url: string, payment_id: int}
     */
    public function initializeTransaction(SubscriptionInvoice $invoice, string $email): array
    {
        $reference = 'SUB-' . strtoupper(Str::random(16));

        $response = Http::withToken($this->secretKey)
            ->post(self::BASE_URL . '/transaction/initialize', [
                'email'     => $email,
                'amount'    => (int) ($invoice->total * 100), // kobo
                'reference' => $reference,
                'currency'  => $invoice->currency,
                'metadata'  => [
                    'invoice_id'     => $invoice->id,
                    'invoice_number' => $invoice->invoice_number,
                    'school_id'      => $invoice->school_id,
                ],
            ]);

        if (! $response->successful() || ! $response->json('status')) {
            throw new \RuntimeException($response->json('message', 'Paystack initialization failed.'));
        }

        $data = $response->json('data');

        $payment = InvoicePayment::create([
            'invoice_id' => $invoice->id,
            'amount'     => $invoice->total,
            'currency'   => $invoice->currency,
            'status'     => InvoicePaymentStatus::PENDING,
            'reference'  => $reference,
        ]);

        return [
            'access_code'       => $data['access_code'],
            'reference'         => $reference,
            'authorization_url' => $data['authorization_url'],
            'payment_id'        => $payment->id,
        ];
    }

    /**
     * Verify a Paystack transaction by reference and update the InvoicePayment record.
     * Returns the InvoicePayment (already updated) or throws on failure.
     */
    public function verifyAndRecord(string $reference): InvoicePayment
    {
        $response = Http::withToken($this->secretKey)
            ->get(self::BASE_URL . '/transaction/verify/' . rawurlencode($reference));

        if (! $response->successful()) {
            throw new \RuntimeException($response->json('message', 'Paystack verification failed.'));
        }

        $data = $response->json('data', []);

        $payment = InvoicePayment::query()->where('reference', $reference)->firstOrFail();

        $status = ($data['status'] ?? '') === 'success' ? InvoicePaymentStatus::SUCCESS : InvoicePaymentStatus::FAILED;

        $payment->update([
            'status'        => $status,
            'channel'       => $data['channel'] ?? null,
            'paystack_data' => $data,
            'paid_at'       => $status === InvoicePaymentStatus::SUCCESS ? now() : null,
        ]);

        return $payment->fresh();
    }

    /**
     * Validate an incoming Paystack webhook request signature.
     */
    public function isValidWebhook(string $signature, string $body): bool
    {
        $expected = hash_hmac('sha512', $body, $this->secretKey);

        return hash_equals($expected, $signature);
    }
}
