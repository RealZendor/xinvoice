<?php

declare(strict_types=1);

namespace VentNet\XInvoice\Tests;

use VentNet\XInvoice\Enum\InvoiceStatus;
use VentNet\XInvoice\Exception\NotFoundException;
use VentNet\XInvoice\Query\ListInvoicesQuery;

final class XInvoiceClientRetrievalTest extends TestCase
{
    public function testGetInvoiceReturnsTerminalResource(): void
    {
        $this->queueJson(200, [
            'status' => 'generated',
            'invoice_id' => 'id-1',
            'invoice_number' => 'RE-2026-001',
            'processing_mode' => 'async',
            'document_format' => 'xrechnung_ubl',
            'request_payload' => ['invoice_number' => 'RE-2026-001'],
            'validation' => ['valid' => true, 'errors' => []],
            'xml' => '<Invoice/>',
        ]);

        $resource = $this->client()->getInvoice('id-1');

        self::assertTrue($resource->isGenerated());
        self::assertSame(InvoiceStatus::GENERATED, $resource->status);
        self::assertSame('RE-2026-001', $resource->requestPayload['invoice_number']);
    }

    public function testGetInvoiceWithPdfAddsQueryParam(): void
    {
        $this->queueJson(200, [
            'status' => 'generated',
            'invoice_id' => 'id-1',
            'invoice_number' => 'RE-2026-001',
            'processing_mode' => 'async',
        ]);

        $this->client()->getInvoice('id-1', includePdf: true);

        self::assertStringContainsString(
            'include_pdf_data=1',
            (string) $this->mockClient->getLastRequest()->getUri(),
        );
    }

    public function testListInvoicesParsesPagination(): void
    {
        $this->queueJson(200, [
            'data' => [
                ['invoice_id' => 'id-1', 'invoice_number' => 'RE-1', 'status' => 'generated', 'processing_mode' => 'async', 'validation_valid' => true, 'pdf_available' => true],
                ['invoice_id' => 'id-2', 'invoice_number' => 'RE-2', 'status' => 'queued', 'processing_mode' => 'async', 'validation_valid' => false, 'pdf_available' => false],
            ],
            'meta' => ['current_page' => 1, 'per_page' => 10, 'last_page' => 2, 'total' => 12],
        ]);

        $list = $this->client()->listInvoices(ListInvoicesQuery::create()->status(InvoiceStatus::GENERATED)->perPage(10));

        self::assertCount(2, $list);
        self::assertSame('RE-1', $list->all()[0]->invoiceNumber);
        self::assertTrue($list->meta->hasMorePages());
        self::assertSame(12, $list->meta->total);

        $uri = (string) $this->mockClient->getLastRequest()->getUri();
        self::assertStringContainsString('status=generated', $uri);
        self::assertStringContainsString('per_page=10', $uri);
    }

    public function testListInvoicesIsIterable(): void
    {
        $this->queueJson(200, [
            'data' => [
                ['invoice_id' => 'id-1', 'invoice_number' => 'RE-1', 'status' => 'generated'],
            ],
            'meta' => ['current_page' => 1, 'per_page' => 15, 'last_page' => 1, 'total' => 1],
        ]);

        $numbers = [];
        foreach ($this->client()->listInvoices() as $summary) {
            $numbers[] = $summary->invoiceNumber;
        }

        self::assertSame(['RE-1'], $numbers);
    }

    public function testDownloadPdfReturnsRawBytes(): void
    {
        $this->queueRaw(200, '%PDF-1.7 raw bytes', 'application/pdf');

        $bytes = $this->client()->downloadPdf('id-1');

        self::assertSame('%PDF-1.7 raw bytes', $bytes);
    }

    public function testDownloadPdfThrowsNotFound(): void
    {
        $this->queueJson(404, ['message' => 'Invoice PDF not found.']);

        $this->expectException(NotFoundException::class);
        $this->client()->downloadPdf('missing');
    }
}
