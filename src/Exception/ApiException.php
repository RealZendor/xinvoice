<?php

declare(strict_types=1);

namespace VentNet\XInvoice\Exception;

use RuntimeException;
use Throwable;

/**
 * Base class for every error response returned by the API. Carries the HTTP
 * status code, the decoded response body and the raw body string.
 */
class ApiException extends RuntimeException implements XInvoiceException
{
    /**
     * @param array<string, mixed> $body
     */
    public function __construct(
        string $message,
        private readonly int $statusCode,
        private readonly array $body = [],
        private readonly string $rawBody = '',
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, $statusCode, $previous);
    }

    /**
     * Build the most specific exception for a given HTTP status code.
     *
     * @param array<string, mixed> $body
     */
    public static function fromStatus(int $statusCode, array $body, string $rawBody): self
    {
        $message = self::extractMessage($body, $statusCode);

        return match ($statusCode) {
            401 => new AuthenticationException($message, $statusCode, $body, $rawBody),
            402 => new PaymentRequiredException($message, $statusCode, $body, $rawBody),
            404 => new NotFoundException($message, $statusCode, $body, $rawBody),
            422 => new RequestValidationException($message, $statusCode, $body, $rawBody),
            429 => new RateLimitException($message, $statusCode, $body, $rawBody),
            default => $statusCode >= 500
                ? new ServerException($message, $statusCode, $body, $rawBody)
                : new self($message, $statusCode, $body, $rawBody),
        };
    }

    public function getStatusCode(): int
    {
        return $this->statusCode;
    }

    /**
     * Decoded JSON response body.
     *
     * @return array<string, mixed>
     */
    public function getBody(): array
    {
        return $this->body;
    }

    public function getRawBody(): string
    {
        return $this->rawBody;
    }

    /**
     * @param array<string, mixed> $body
     */
    private static function extractMessage(array $body, int $statusCode): string
    {
        if (isset($body['message']) && is_string($body['message']) && $body['message'] !== '') {
            return $body['message'];
        }

        return sprintf('XInvoice API request failed with HTTP status %d.', $statusCode);
    }
}
