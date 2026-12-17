<?php

namespace App\Contracts;

use App\Models\SalesInvoice;

/**
 * Contract for integrating the external ZATCA Phase 1 & Phase 2 verification engine.
 */
interface ZatcaProcessorInterface
{
    /**
     * Process or verify a sales invoice for ZATCA compliance.
     *
     * @return array{
     *     zatca_status: string,
     *     zatca_uuid: string,
     *     zatca_hash: string,
     *     zatca_qr_payload: string,
     *     tax_category: string
     * }
     */
    public function verifyInvoice(SalesInvoice $invoice): array;
}
