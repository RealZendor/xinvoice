<?php

declare(strict_types=1);

namespace VentNet\XInvoice\Tests;

use VentNet\XInvoice\Exception\PollingTimeoutException;
use VentNet\XInvoice\PollOptions;

final class SystemAndPollingTest extends TestCase
{
    public function testPingReturnsTrueOnSuccess(): void
    {
        $this->queueRaw(200, 'OK', 'text/plain');

        self::assertTrue($this->client()->ping());
        self::assertStringEndsWith('/ping', (string) $this->mockClient->getLastRequest()->getUri());
    }

    public function testReadinessParsesChecks(): void
    {
        $this->queueJson(200, [
            'status' => 'ready',
            'checks' => ['xsd' => true, 'java_binary_available' => true],
        ]);

        $readiness = $this->client()->readiness();

        self::assertTrue($readiness->isReady());
        self::assertTrue($readiness->checks['xsd']);
    }

    public function testGenerateAndWaitPollsUntilTerminal(): void
    {
        // 1) async queued response from generate()
        $this->queueJson(202, [
            'status' => 'queued',
            'invoice_id' => 'id-poll',
            'invoice_number' => 'RE-2026-001',
            'processing_mode' => 'async',
            'next_poll_after_seconds' => 1,
        ]);
        // 2) first poll still processing
        $this->queueJson(200, [
            'status' => 'processing',
            'invoice_id' => 'id-poll',
            'invoice_number' => 'RE-2026-001',
            'processing_mode' => 'async',
            'next_poll_after_seconds' => 1,
        ]);
        // 3) second poll terminal
        $this->queueJson(200, [
            'status' => 'generated',
            'invoice_id' => 'id-poll',
            'invoice_number' => 'RE-2026-001',
            'processing_mode' => 'async',
            'validation' => ['valid' => true, 'errors' => []],
            'xml' => '<Invoice/>',
        ]);

        $slept = [];
        $options = new PollOptions(
            maxAttempts: 5,
            intervalSeconds: 1,
            respectServerHint: true,
            sleeper: static function (int $seconds) use (&$slept): void {
                $slept[] = $seconds;
            },
        );

        $resource = $this->client()->generateAndWait(['invoice_number' => 'RE-2026-001'], $options);

        self::assertTrue($resource->isGenerated());
        self::assertSame([1, 1], $slept);
    }

    public function testGenerateAndWaitTimesOut(): void
    {
        $this->queueJson(202, [
            'status' => 'queued',
            'invoice_id' => 'id-timeout',
            'invoice_number' => 'RE-2026-001',
            'processing_mode' => 'async',
        ]);
        $this->mockClient->setDefaultResponse(
            $this->psr17->createResponse(200)->withBody(
                $this->psr17->createStream(json_encode([
                    'status' => 'processing',
                    'invoice_id' => 'id-timeout',
                    'invoice_number' => 'RE-2026-001',
                    'processing_mode' => 'async',
                ], JSON_THROW_ON_ERROR)),
            ),
        );

        $options = new PollOptions(maxAttempts: 2, intervalSeconds: 0, sleeper: static fn (int $s) => null);

        $this->expectException(PollingTimeoutException::class);
        $this->client()->generateAndWait(['invoice_number' => 'RE-2026-001'], $options);
    }
}
