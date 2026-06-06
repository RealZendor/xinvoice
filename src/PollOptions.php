<?php

declare(strict_types=1);

namespace VentNet\XInvoice;

use Closure;

/**
 * Options controlling the polling loop of {@see XInvoiceClient::generateAndWait()}.
 */
final class PollOptions
{
    /**
     * @param int $maxAttempts Maximum number of poll requests before giving up.
     * @param int $intervalSeconds Fallback wait between polls when the server gives no hint.
     * @param bool $respectServerHint Whether to honour the API's `next_poll_after_seconds`.
     * @param (Closure(int): void)|null $sleeper Custom sleep implementation (seconds). Defaults to sleep().
     */
    public function __construct(
        public readonly int $maxAttempts = 20,
        public readonly int $intervalSeconds = 2,
        public readonly bool $respectServerHint = true,
        public readonly ?Closure $sleeper = null,
    ) {
    }

    public function sleep(int $seconds): void
    {
        if ($seconds <= 0) {
            return;
        }

        if ($this->sleeper !== null) {
            ($this->sleeper)($seconds);

            return;
        }

        sleep($seconds);
    }
}
