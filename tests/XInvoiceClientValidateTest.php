<?php

declare(strict_types=1);

namespace VentNet\XInvoice\Tests;

final class XInvoiceClientValidateTest extends TestCase
{
    public function testValidateJsonReturnsResult(): void
    {
        $this->queueJson(200, [
            'status' => 'success',
            'input' => 'json',
            'invoice_number' => 'RE-2026-VAL-001',
            'document_format' => 'xrechnung_ubl',
            'validation' => ['valid' => true, 'errors' => []],
            'xml' => '<Invoice/>',
        ]);

        $response = $this->client()->validate(['invoice_number' => 'RE-2026-VAL-001']);

        self::assertTrue($response->isValid());
        self::assertSame('json', $response->input);
        self::assertSame('application/json', $this->mockClient->getLastRequest()->getHeaderLine('Content-Type'));
    }

    public function testValidateXmlSendsRawBody(): void
    {
        $this->queueJson(200, [
            'status' => 'failed',
            'input' => 'xml',
            'document_format' => 'xrechnung_ubl',
            'validation' => [
                'valid' => false,
                'errors' => [['source' => 'xml', 'message' => 'Premature end of data']],
            ],
        ]);

        $response = $this->client()->validateXml('<Invoice>broken');

        self::assertFalse($response->isValid());
        self::assertCount(1, $response->validation()->errors());

        $request = $this->mockClient->getLastRequest();
        self::assertSame('application/xml', $request->getHeaderLine('Content-Type'));
        self::assertSame('<Invoice>broken', (string) $request->getBody());
    }

    public function testValidatePdfSendsPdfContentType(): void
    {
        $this->queueJson(200, [
            'status' => 'success',
            'input' => 'pdf',
            'document_format' => 'zugferd',
            'validation' => ['valid' => true, 'errors' => []],
            'xml' => '<rsm:CrossIndustryInvoice/>',
        ]);

        $response = $this->client()->validatePdf('%PDF-1.7 binary');

        self::assertTrue($response->isValid());
        self::assertSame('application/pdf', $this->mockClient->getLastRequest()->getHeaderLine('Content-Type'));
    }

    public function testValidatePdfBase64SendsJsonEnvelope(): void
    {
        $this->queueJson(200, [
            'status' => 'success',
            'input' => 'pdf',
            'document_format' => 'zugferd',
            'validation' => ['valid' => true, 'errors' => []],
        ]);

        $this->client()->validatePdfBase64('JVBERi0xLjcK');

        $request = $this->mockClient->getLastRequest();
        self::assertSame('application/json', $request->getHeaderLine('Content-Type'));
        self::assertStringContainsString('pdf_base64', (string) $request->getBody());
    }
}
