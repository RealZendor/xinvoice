<?php

declare(strict_types=1);

namespace VentNet\XInvoice\Exception;

use RuntimeException;

/**
 * Thrown by the polling helper when an asynchronous invoice does not reach a
 * terminal state within the configured number of attempts.
 */
final class PollingTimeoutException extends RuntimeException implements XInvoiceException
{
    public static function forInvoice(string $invoiceId, int $attempts): self
    {
        return new self(sprintf(
            'Invoice %s did not reach a terminal state after %d poll attempt(s).',
            $invoiceId,
            $attempts,
        ));
    }
}
