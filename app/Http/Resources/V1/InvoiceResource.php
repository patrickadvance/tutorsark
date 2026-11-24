<?php

namespace App\Http\Resources\V1;

use App\Modules\School\FinanceManagement\Models\Invoice;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Invoice
 */
class InvoiceResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'uuid' => $this->uuid,
            'invoice_number' => $this->invoice_number,
            'type' => $this->type,
            'status' => $this->status,
            'billed_to' => $this->whenLoaded('user', fn () => $this->user?->name),
            'subtotal' => (float) $this->subtotal,
            'discount_total' => (float) $this->discount_total,
            'total' => (float) $this->total,
            'balance' => (float) $this->balance,
            'created_at' => $this->created_at?->toISOString(),
            'items' => $this->whenLoaded('invoiceItems', fn () => $this->invoiceItems->map(fn ($item) => [
                'title' => $item->title,
                'category' => $item->category,
                'quantity' => $item->quantity,
                'unit_amount' => (float) $item->unit_amount,
                'discount_amount' => (float) $item->discount_amount,
                'total_amount' => (float) $item->total_amount,
                'is_waived' => (bool) $item->is_waived,
            ])->values()),
        ];
    }
}
