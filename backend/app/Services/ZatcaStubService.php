<?php

namespace App\Services;

use App\Contracts\ZatcaProcessorInterface;
use App\Models\SalesInvoice;
use Illuminate\Support\Str;

/**
 * Prototype ZATCA service stub returning simulated verification metadata
 * until the client's production PHP ZATCA Phase 1 & Phase 2 Engine is bound.
 */
class ZatcaStubService implements ZatcaProcessorInterface
{
    public function verifyInvoice(SalesInvoice $invoice): array
    {
        $uuid = (string) Str::uuid();
        $hash = hash('sha256', $invoice->invoice_number.'|'.$invoice->total_amount.'|'.$uuid);
        $qrPayload = base64_encode(json_encode([
            'seller' => config('company.name_en'),
            'vat_number' => config('company.vat_number'),
            'timestamp' => now('Asia/Riyadh')->toIso8601String(),
            'total_amount' => number_format((float) $invoice->total_amount, 2, '.', ''),
            'vat_amount' => number_format((float) $invoice->vat_amount, 2, '.', ''),
            'uuid' => $uuid,
        ], JSON_THROW_ON_ERROR));

        return [
            'zatca_status' => 'verified_mock',
            'zatca_uuid' => $uuid,
            'zatca_hash' => $hash,
            'zatca_qr_payload' => $qrPayload,
            'tax_category' => $invoice->tax_category ?? 'S',
        ];
    }
}
