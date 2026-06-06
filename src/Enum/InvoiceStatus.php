<?php

declare(strict_types=1);

namespace VentNet\XInvoice\Enum;

/**
 * Lifecycle status of a stored invoice.
 */
enum InvoiceStatus: string
{
    case QUEUED = 'queued';
    case PROCESSING = 'processing';
    case GENERATED = 'generated';
    case FAILED = 'failed';

    /**
     * Whether the status is still being processed (not a terminal state).
     */
    public function isPending(): bool
    {
        return $this === self::QUEUED || $this === self::PROCESSING;
    }

    /**
     * Whether the status is terminal (generated or failed).
     */
    public function isTerminal(): bool
    {
        return ! $this->isPending();
    }
}
