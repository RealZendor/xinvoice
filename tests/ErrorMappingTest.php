<?php

declare(strict_types=1);

namespace VentNet\XInvoice\Tests;

use VentNet\XInvoice\Exception\AuthenticationException;
use VentNet\XInvoice\Exception\PaymentRequiredException;
use VentNet\XInvoice\Exception\RateLimitException;
use VentNet\XInvoice\Exception\ServerException;

final class ErrorMappingTest extends TestCase
{
    public function testUnauthorizedMapsToAuthenticationException(): void
    {
        $this->queueJson(401, ['message' => 'Missing bearer token.']);

        $this->expectException(AuthenticationException::class);
        $this->expectExceptionMessage('Missing bearer token.');
        $this->client()->listInvoices();
    }

    public function testPaymentRequiredMapsToPaymentRequiredException(): void
    {
        $this->queueJson(402, ['message' => 'Billing status is not active.']);

        $this->expectException(PaymentRequiredException::class);
        $this->client()->listInvoices();
    }

    public function testRateLimitCarriesRetryAfter(): void
    {
        $this->queueJson(429, ['message' => 'Too Many Attempts.'], ['Retry-After' => '17']);

        try {
            $this->client()->listInvoices();
            self::fail('Expected RateLimitException.');
        } catch (RateLimitException $exception) {
            self::assertSame(17, $exception->getRetryAfter());
        }
    }

    public function testServerErrorMapsToServerException(): void
    {
        $this->queueJson(500, ['message' => 'Boom.']);

        $this->expectException(ServerException::class);
        $this->client()->listInvoices();
    }
}
