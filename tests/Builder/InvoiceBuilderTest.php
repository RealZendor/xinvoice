<?php

declare(strict_types=1);

namespace VentNet\XInvoice\Tests\Builder;

use PHPUnit\Framework\TestCase;
use VentNet\XInvoice\Builder\InvoiceBuilder;
use VentNet\XInvoice\Builder\LineBuilder;
use VentNet\XInvoice\Builder\PartyBuilder;
use VentNet\XInvoice\Enum\DocumentFormat;

final class InvoiceBuilderTest extends TestCase
{
    public function testBuildsPayloadStepByStepWithClosures(): void
    {
        $invoice = (new InvoiceBuilder())
            ->documentFormat(DocumentFormat::XRECHNUNG_UBL)
            ->invoiceNumber('RE-2026-001')
            ->issueDate('2026-04-07')
            ->dueDate('2026-04-21')
            ->currency('EUR')
            ->seller(static fn (PartyBuilder $s) => $s
                ->name('Muster GmbH')
                ->vatId('DE123456789')
                ->address('Musterstr. 1', '12345', 'Berlin', 'DE'))
            ->buyer(static fn (PartyBuilder $b) => $b
                ->name('Kunde GmbH')
                ->address('Hauptstr. 5', '54321', 'Hamburg', 'DE'))
            ->addInvoiceItem(static fn (LineBuilder $l) => $l
                ->name('Webentwicklung')
                ->quantity(10)
                ->unit('HUR')
                ->price(100)
                ->taxRate(19));

        $payload = $invoice->toArray();

        self::assertSame('xrechnung_ubl', $payload['document_format']);
        self::assertSame('RE-2026-001', $payload['invoice_number']);
        self::assertSame('Muster GmbH', $payload['seller']['name']);
        self::assertSame('Berlin', $payload['seller']['city']);
        self::assertSame('Kunde GmbH', $payload['buyer']['name']);
        self::assertCount(1, $payload['items']);
        self::assertSame('HUR', $payload['items'][0]['unit_code']);
        self::assertSame(19, $payload['items'][0]['tax_rate']);
    }

    public function testAcceptsStandalonePartyBuilder(): void
    {
        $seller = new PartyBuilder();
        $seller->name('Muster GmbH');
        $seller->vatId('DE123456789');
        $seller->street('Musterstr. 1');
        $seller->postalCode('12345');
        $seller->city('Berlin');
        $seller->countryCode('DE');

        $invoice = (new InvoiceBuilder())->seller($seller);

        self::assertSame('Muster GmbH', $invoice->toArray()['seller']['name']);
        self::assertSame('DE123456789', $invoice->toArray()['seller']['vat_id']);
    }

    public function testAcceptsArraysForPartiesAndItems(): void
    {
        $invoice = (new InvoiceBuilder())
            ->seller(['name' => 'Muster GmbH', 'vat_id' => 'DE123456789'])
            ->addInvoiceItem(['name' => 'Beratung', 'quantity' => 1, 'unit_code' => 'HUR', 'price' => 100, 'tax_rate' => 19]);

        $payload = $invoice->toArray();

        self::assertSame('Muster GmbH', $payload['seller']['name']);
        self::assertSame('Beratung', $payload['items'][0]['name']);
    }

    public function testFromArrayRoundTrip(): void
    {
        $data = [
            'invoice_number' => 'RE-2026-009',
            'currency' => 'EUR',
            'seller' => ['name' => 'A GmbH', 'vat_id' => 'DE1'],
            'buyer' => ['name' => 'B GmbH'],
            'items' => [
                ['name' => 'Item', 'quantity' => 2, 'unit_code' => 'C62', 'price' => 5, 'tax_rate' => 19],
            ],
        ];

        $payload = InvoiceBuilder::fromArray($data)->toArray();

        self::assertSame('RE-2026-009', $payload['invoice_number']);
        self::assertSame('A GmbH', $payload['seller']['name']);
        self::assertSame('B GmbH', $payload['buyer']['name']);
        self::assertCount(1, $payload['items']);
    }

    public function testFromJsonAndAddMoreItems(): void
    {
        $json = '{"invoice_number":"RE-1","currency":"EUR","items":[{"name":"One","quantity":1,"unit_code":"C62","price":1,"tax_rate":19}]}';

        $invoice = InvoiceBuilder::fromJson($json)
            ->addInvoiceItem(['name' => 'Two', 'quantity' => 2, 'unit_code' => 'C62', 'price' => 2, 'tax_rate' => 19]);

        $payload = $invoice->toArray();

        self::assertCount(2, $payload['items']);
        self::assertSame('Two', $payload['items'][1]['name']);
    }

    public function testNullOptionalFieldsAreOmitted(): void
    {
        $payload = (new InvoiceBuilder())
            ->invoiceNumber('RE-2026-010')
            ->buyerReference(null)
            ->deliveryDate(null)
            ->toArray();

        self::assertArrayNotHasKey('buyer_reference', $payload);
        self::assertArrayNotHasKey('delivery_date', $payload);
    }

    public function testLogoUrlSetsBranding(): void
    {
        $payload = (new InvoiceBuilder())->logoUrl('https://example.com/logo.png')->toArray();

        self::assertSame('https://example.com/logo.png', $payload['branding']['logo_url']);
    }

    public function testToJsonProducesValidJson(): void
    {
        $json = (new InvoiceBuilder())->invoiceNumber('RE-2026-011')->currency('EUR')->toJson();

        self::assertJson($json);
        self::assertStringContainsString('RE-2026-011', $json);
    }
}
