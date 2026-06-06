<?php

declare(strict_types=1);

namespace VentNet\XInvoice\Exception;

/**
 * Thrown on HTTP 401 when the bearer token is missing or invalid.
 */
final class AuthenticationException extends ApiException
{
}
