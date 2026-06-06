<?php

declare(strict_types=1);

namespace VentNet\XInvoice\Enum;

/**
 * ZUGFeRD profile. Only relevant when the document format is ZUGFeRD.
 */
enum DocumentProfile: string
{
    /** ZUGFeRD EN 16931 (Comfort). For B2B. Default for ZUGFeRD. */
    case EN16931 = 'EN16931';

    /** ZUGFeRD with XRECHNUNG 3.0 profile. Accepted for B2G invoicing in Germany. */
    case XRECHNUNG = 'XRECHNUNG';
}
