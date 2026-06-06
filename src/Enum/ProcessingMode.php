<?php

declare(strict_types=1);

namespace VentNet\XInvoice\Enum;

/**
 * Whether an invoice was processed synchronously or queued asynchronously.
 */
enum ProcessingMode: string
{
    case ASYNC = 'async';
    case SYNC = 'sync';
}
