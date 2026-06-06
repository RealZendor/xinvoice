<?php

declare(strict_types=1);

namespace VentNet\XInvoice\Exception;

use Throwable;

/**
 * Thrown on HTTP 429 when too many requests were sent for the current API key or IP.
 */
final class RateLimitException extends ApiException
{
    private ?int $retryAfter = null;

    /**
     * @param array<string, mixed> $body
     */
    public function __construct(
        string $message,
        int $statusCode,
        array $body = [],
        string $rawBody = '',
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, $statusCode, $body, $rawBody, $previous);
    }

    public function withRetryAfter(?int $seconds): self
    {
        $this->retryAfter = $seconds;

        return $this;
    }

    /**
     * Number of seconds to wait before retrying, taken from the `Retry-After`
     * response header when present.
     */
    public function getRetryAfter(): ?int
    {
        return $this->retryAfter;
    }
}
