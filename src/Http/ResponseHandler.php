<?php

declare(strict_types=1);

namespace VentNet\XInvoice\Http;

use Psr\Http\Message\ResponseInterface;
use VentNet\XInvoice\Exception\ApiException;
use VentNet\XInvoice\Exception\RateLimitException;

/**
 * Decodes API responses and converts error status codes into typed exceptions.
 *
 * @internal
 */
final class ResponseHandler
{
    /**
     * Decode the JSON body of a response into an associative array.
     *
     * @return array<string, mixed>
     */
    public function decode(ResponseInterface $response): array
    {
        $body = (string) $response->getBody();

        if ($body === '') {
            return [];
        }

        /** @var mixed $decoded */
        $decoded = json_decode($body, true);

        if (! is_array($decoded)) {
            return [];
        }

        /** @var array<string, mixed> $decoded */
        return $decoded;
    }

    /**
     * Throw a typed exception when the response status is an error (>= 400).
     *
     * @param array<string, mixed> $body
     */
    public function throwForStatus(ResponseInterface $response, array $body): void
    {
        $status = $response->getStatusCode();

        if ($status < 400) {
            return;
        }

        $exception = ApiException::fromStatus($status, $body, (string) $response->getBody());

        if ($exception instanceof RateLimitException) {
            throw $exception->withRetryAfter($this->retryAfter($response));
        }

        throw $exception;
    }

    /**
     * Decode the body and throw for any error status in a single step.
     *
     * @return array<string, mixed>
     */
    public function decodeOrThrow(ResponseInterface $response): array
    {
        $body = $this->decode($response);
        $this->throwForStatus($response, $body);

        return $body;
    }

    private function retryAfter(ResponseInterface $response): ?int
    {
        $header = $response->getHeaderLine('Retry-After');

        return is_numeric($header) ? (int) $header : null;
    }
}
