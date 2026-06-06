<?php

declare(strict_types=1);

namespace VentNet\XInvoice\Exception;

use Throwable;

/**
 * Marker interface implemented by every exception thrown by this library, so
 * consumers can catch all client errors with a single catch block.
 */
interface XInvoiceException extends Throwable
{
}
