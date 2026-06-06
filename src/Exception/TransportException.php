<?php

declare(strict_types=1);

namespace VentNet\XInvoice\Exception;

use RuntimeException;
use Throwable;

/**
 * Thrown when the underlying PSR-18 HTTP client fails to send a request
 * (connection refused, DNS failure, timeout, …) before any response is received.
 */
final class TransportException extends RuntimeException implements XInvoiceException
{
    public function __construct(string $message, int $code = 0, ?Throwable $previous = null)
    {
        parent::__construct($message, $code, $previous);
    }
}
