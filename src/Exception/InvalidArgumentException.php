<?php

declare(strict_types=1);

namespace VentNet\XInvoice\Exception;

use InvalidArgumentException as BaseInvalidArgumentException;

/**
 * Thrown when a builder or client method receives invalid input (e.g. a
 * malformed JSON string or an unsupported argument type).
 */
final class InvalidArgumentException extends BaseInvalidArgumentException implements XInvoiceException
{
}
