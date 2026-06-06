<?php

declare(strict_types=1);

namespace VentNet\XInvoice\Tests;

use Http\Mock\Client as MockClient;
use Nyholm\Psr7\Factory\Psr17Factory;
use Nyholm\Psr7\Response;
use PHPUnit\Framework\TestCase as BaseTestCase;
use VentNet\XInvoice\ClientConfig;
use VentNet\XInvoice\XInvoiceClient;

abstract class TestCase extends BaseTestCase
{
    protected MockClient $mockClient;

    protected Psr17Factory $psr17;

    protected function setUp(): void
    {
        parent::setUp();

        $this->psr17 = new Psr17Factory();
        $this->mockClient = new MockClient();
    }

    protected function client(?ClientConfig $config = null): XInvoiceClient
    {
        return new XInvoiceClient(
            apiKey: 'xr_test.secret',
            config: $config ?? new ClientConfig(),
            httpClient: $this->mockClient,
            requestFactory: $this->psr17,
            streamFactory: $this->psr17,
        );
    }

    /**
     * @param array<string, mixed> $body
     * @param array<string, string> $headers
     */
    protected function queueJson(int $status, array $body, array $headers = []): void
    {
        $this->mockClient->addResponse(new Response(
            $status,
            $headers + ['Content-Type' => 'application/json'],
            json_encode($body, JSON_THROW_ON_ERROR),
        ));
    }

    protected function queueRaw(int $status, string $body, string $contentType): void
    {
        $this->mockClient->addResponse(new Response($status, ['Content-Type' => $contentType], $body));
    }
}
