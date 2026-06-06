<?php

declare(strict_types=1);

namespace VentNet\XInvoice\Enum;

/**
 * Severity of a single validation finding.
 *
 * Note: `warning` and `information` findings are reported but do not switch
 * the overall `validation.valid` flag to false on their own.
 */
enum ValidationSeverity: string
{
    case FATAL = 'fatal';
    case ERROR = 'error';
    case WARNING = 'warning';
    case INFORMATION = 'information';

    /**
     * Whether this severity is considered blocking (fatal or error).
     */
    public function isBlocking(): bool
    {
        return $this === self::FATAL || $this === self::ERROR;
    }
}
