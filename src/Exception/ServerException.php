<?php

declare(strict_types=1);

namespace VentNet\XInvoice\Exception;

/**
 * Thrown on HTTP 5xx when the API fails unexpectedly.
 */
final class ServerException extends ApiException
{
}
