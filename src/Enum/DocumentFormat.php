<?php

declare(strict_types=1);

namespace VentNet\XInvoice\Enum;

/**
 * Output format for invoice generation.
 */
enum DocumentFormat: string
{
    /** XRechnung 3.x UBL 2.1 XML (default). Pure XML, XRECHNUNG profile. */
    case XRECHNUNG_UBL = 'xrechnung_ubl';

    /** XRechnung 3.x CII D16B XML. Pure XML, accepted by German B2G portals (ZRE/OZG-RE). */
    case XRECHNUNG_CII = 'xrechnung_cii';

    /** ZUGFeRD 2.x hybrid PDF/A-3 with embedded CII XML. */
    case ZUGFERD = 'zugferd';
}
