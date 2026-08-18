<?php

declare(strict_types=1);

namespace VentNet\XInvoice\Enum;

/**
 * Invoice-wide EN 16931 VAT categories supported by the XInvoice API.
 */
enum VatCategoryCode: string
{
    case STANDARD_RATED = 'S';
    case REVERSE_CHARGE = 'AE';
}
