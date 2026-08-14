<?php

declare(strict_types=1);

namespace VentNet\XInvoice\Tests;

use VentNet\XInvoice\Builder\InvoiceBuilder;
use VentNet\XInvoice\Enum\InvoiceTypeCode;
use VentNet\XInvoice\Exception\RequestValidationException;

final class XInvoiceClientGenerateTest extends TestCase
{
    public function testAsyncGenerateReturnsQueuedResult(): void
    {
        $this->queueJson(202, [
            'status' => 'queued',
            'invoice_id' => '6c590ad5-e8c8-4f43-9c58-62fbbe993c15',
            'invoice_number' => 'RE-2026-001',
            'processing_mode' => 'async',
            'poll_url' => 'https://api.xinvoice.net/v1/invoices/6c590ad5-e8c8-4f43-9c58-62fbbe993c15',
            'next_poll_after_seconds' => 2,
        ]);

        $result = $this->client()->generate($this->invoice());

        self::assertTrue($result->isQueued());
        self::assertSame('6c590ad5-e8c8-4f43-9c58-62fbbe993c15', $result->invoiceId);
        self::assertSame(2, $result->nextPollAfterSeconds);

        $request = $this->mockClient->getLastRequest();
        self::assertSame('POST', $request->getMethod());
        self::assertSame('Bearer xr_test.secret', $request->getHeaderLine('Authorization'));
        self::assertFalse($request->hasHeader('Prefer'));
    }

    public function testGenerateSendsPrecedingInvoiceReferencesInRequestBody(): void
    {
        $this->queueJson(202, [
            'status' => 'queued',
            'invoice_id' => 'id-correction',
            'invoice_number' => 'RE-2026-002',
            'processing_mode' => 'async',
        ]);

        $invoice = $this->invoice()
            ->invoiceNumber('RE-2026-002')
            ->invoiceTypeCode(InvoiceTypeCode::CORRECTED_INVOICE)
            ->precedingInvoiceReference('RE-2026-001', '2026-04-07')
            ->addPrecedingInvoiceReference(['invoice_number' => 'RE-2025-100']);

        $this->client()->generate($invoice);

        /** @var array<string, mixed> $body */
        $body = json_decode(
            (string) $this->mockClient->getLastRequest()->getBody(),
            true,
            512,
            JSON_THROW_ON_ERROR,
        );

        self::assertSame('384', $body['invoice_type_code']);
        self::assertSame([
            ['invoice_number' => 'RE-2026-001', 'issue_date' => '2026-04-07'],
            ['invoice_number' => 'RE-2025-100'],
        ], $body['preceding_invoice_references']);
        self::assertArrayNotHasKey('preceding_invoice_reference', $body);
    }

    public function testSyncGenerateSetsPreferHeaderAndReturnsGenerated(): void
    {
        $this->queueJson(201, [
            'status' => 'generated',
            'invoice_id' => 'id-1',
            'invoice_number' => 'RE-2026-001',
            'processing_mode' => 'sync',
            'document_format' => 'xrechnung_ubl',
            'validation' => ['valid' => true, 'errors' => []],
            'xml' => '<Invoice/>',
        ]);

        $result = $this->client()->generate($this->invoice(), sync: true);

        self::assertTrue($result->isGenerated());
        self::assertNotNull($result->validation);
        self::assertTrue($result->validation->isValid());
        self::assertSame('respond-sync', $this->mockClient->getLastRequest()->getHeaderLine('Prefer'));
    }

    public function testSyncValidationFailureIsReturnedNotThrown(): void
    {
        $this->queueJson(422, [
            'status' => 'failed',
            'invoice_id' => 'id-2',
            'invoice_number' => 'RE-2026-001',
            'processing_mode' => 'sync',
            'validation' => [
                'valid' => false,
                'errors' => [
                    ['source' => 'schematron', 'message' => '[BR-DE-15] ...', 'code' => 'BR-DE-15', 'severity' => 'fatal'],
                ],
            ],
        ]);

        $result = $this->client()->generate($this->invoice(), sync: true);

        self::assertTrue($result->isFailed());
        self::assertNotNull($result->validation);
        self::assertFalse($result->validation->isValid());
        self::assertCount(1, $result->validation->blockingErrors());
    }

    public function testRequestValidationErrorThrows(): void
    {
        $this->queueJson(422, [
            'message' => 'The invoice number field is required.',
            'errors' => ['invoice_number' => ['The invoice number field is required.']],
        ]);

        try {
            $this->client()->generate(['currency' => 'EUR']);
            self::fail('Expected RequestValidationException.');
        } catch (RequestValidationException $exception) {
            self::assertSame(422, $exception->getStatusCode());
            self::assertArrayHasKey('invoice_number', $exception->getErrors());
        }
    }

    private function invoice(): InvoiceBuilder
    {
        return (new InvoiceBuilder())
            ->invoiceNumber('RE-2026-001')
            ->issueDate('2026-04-07')
            ->dueDate('2026-04-21')
            ->currency('EUR')
            ->seller(['name' => 'Muster GmbH', 'vat_id' => 'DE123456789'])
            ->buyer(['name' => 'Kunde GmbH'])
            ->addInvoiceItem(['name' => 'X', 'quantity' => 1, 'unit_code' => 'C62', 'price' => 1, 'tax_rate' => 19]);
    }
}
