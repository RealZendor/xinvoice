<?php

declare(strict_types=1);

namespace VentNet\XInvoice\Exception;

/**
 * Thrown on HTTP 402 when billing is inactive or the monthly request limit is reached.
 */
final class PaymentRequiredException extends ApiException
{
}
