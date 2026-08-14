<?php

declare(strict_types=1);

namespace VentNet\XInvoice\Enum;

/**
 * UNTDID 1001 invoice type code.
 */
enum InvoiceTypeCode: string
{
    /** Commercial invoice (standard invoice). */
    case COMMERCIAL_INVOICE = '380';

    /** Credit note. */
    case CREDIT_NOTE = '381';

    /** Corrected invoice. */
    case CORRECTED_INVOICE = '384';
}
