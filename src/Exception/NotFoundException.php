<?php

declare(strict_types=1);

namespace VentNet\XInvoice\Exception;

/**
 * Thrown on HTTP 404 when an invoice (or its PDF artifact) cannot be found
 * for the authenticated API key.
 */
final class NotFoundException extends ApiException
{
}
