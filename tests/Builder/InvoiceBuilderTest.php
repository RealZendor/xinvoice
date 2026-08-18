<?php

declare(strict_types=1);

namespace VentNet\XInvoice\Tests\Builder;

use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use VentNet\XInvoice\Builder\AllowanceBuilder;
use VentNet\XInvoice\Builder\InvoiceBuilder;
use VentNet\XInvoice\Builder\LineBuilder;
use VentNet\XInvoice\Builder\PartyBuilder;
use VentNet\XInvoice\Builder\PrecedingInvoiceReferenceBuilder;
use VentNet\XInvoice\Enum\DocumentFormat;
use VentNet\XInvoice\Enum\InvoiceTypeCode;
use VentNet\XInvoice\Enum\VatCategoryCode;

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

    public function testInvoiceTypeCodeAcceptsEnumStringAndNull(): void
    {
        self::assertSame('380', InvoiceTypeCode::COMMERCIAL_INVOICE->value);
        self::assertSame('381', InvoiceTypeCode::CREDIT_NOTE->value);
        self::assertSame('384', InvoiceTypeCode::CORRECTED_INVOICE->value);

        $enumPayload = (new InvoiceBuilder())
            ->invoiceTypeCode(InvoiceTypeCode::CREDIT_NOTE)
            ->toArray();
        $stringPayload = (new InvoiceBuilder())
            ->invoiceTypeCode('380')
            ->toArray();
        $nullPayload = (new InvoiceBuilder())
            ->invoiceTypeCode(InvoiceTypeCode::CORRECTED_INVOICE)
            ->invoiceTypeCode(null)
            ->toArray();

        self::assertSame('381', $enumPayload['invoice_type_code']);
        self::assertSame('380', $stringPayload['invoice_type_code']);
        self::assertArrayNotHasKey('invoice_type_code', $nullPayload);
    }

    public function testReverseChargeFieldsAcceptTypedCategoryAndCanBeCleared(): void
    {
        $payload = (new InvoiceBuilder())
            ->taxCategory(VatCategoryCode::REVERSE_CHARGE)
            ->taxExemptionReason('Steuerschuldnerschaft des Leistungsempfängers')
            ->taxExemptionReasonCode('VATEX-EU-AE')
            ->toArray();

        self::assertSame('AE', $payload['tax_category']);
        self::assertSame(
            'Steuerschuldnerschaft des Leistungsempfängers',
            $payload['tax_exemption_reason'],
        );
        self::assertSame('VATEX-EU-AE', $payload['tax_exemption_reason_code']);

        $stringPayload = (new InvoiceBuilder())
            ->taxCategory('S')
            ->toArray();
        self::assertSame('S', $stringPayload['tax_category']);

        $roundTrip = InvoiceBuilder::fromArray([
            'tax_category' => 'AE',
            'tax_exemption_reason' => 'Reverse charge',
            'tax_exemption_reason_code' => 'VATEX-EU-AE',
        ])->toArray();
        self::assertSame('AE', $roundTrip['tax_category']);
        self::assertSame('Reverse charge', $roundTrip['tax_exemption_reason']);
        self::assertSame('VATEX-EU-AE', $roundTrip['tax_exemption_reason_code']);

        $cleared = (new InvoiceBuilder())
            ->taxCategory(VatCategoryCode::REVERSE_CHARGE)
            ->taxExemptionReason('Reverse charge')
            ->taxExemptionReasonCode('VATEX-EU-AE')
            ->taxCategory(null)
            ->taxExemptionReason(null)
            ->taxExemptionReasonCode(null)
            ->toArray();

        self::assertArrayNotHasKey('tax_category', $cleared);
        self::assertArrayNotHasKey('tax_exemption_reason', $cleared);
        self::assertArrayNotHasKey('tax_exemption_reason_code', $cleared);
    }

    public function testPrecedingInvoiceReferencesAcceptAllInputForms(): void
    {
        $reference = (new PrecedingInvoiceReferenceBuilder())
            ->invoiceNumber('RE-2026-001')
            ->issueDate(new DateTimeImmutable('2026-01-02 13:14:15'));

        $payload = (new InvoiceBuilder())
            ->addPrecedingInvoiceReference($reference)
            ->addPrecedingInvoiceReference([
                'invoice_number' => 'RE-2026-002',
                'issue_date' => null,
            ])
            ->addPrecedingInvoiceReference(static function (PrecedingInvoiceReferenceBuilder $builder): void {
                $builder
                    ->invoiceNumber('RE-2026-003')
                    ->issueDate('2026-03-04');
            })
            ->precedingInvoiceReference(
                'RE-2026-004',
                new DateTimeImmutable('2026-04-05 16:17:18'),
            )
            ->toArray();

        self::assertSame([
            ['invoice_number' => 'RE-2026-001', 'issue_date' => '2026-01-02'],
            ['invoice_number' => 'RE-2026-002'],
            ['invoice_number' => 'RE-2026-003', 'issue_date' => '2026-03-04'],
            ['invoice_number' => 'RE-2026-004', 'issue_date' => '2026-04-05'],
        ], $payload['preceding_invoice_references']);
    }

    public function testFromArrayAndJsonRoundTripPrecedingInvoiceReferences(): void
    {
        $data = [
            'invoice_number' => 'RE-CORRECTION',
            'invoice_type_code' => '384',
            'preceding_invoice_references' => [
                ['invoice_number' => 'RE-ORIGINAL', 'issue_date' => '2026-01-02'],
                ['invoice_number' => 'RE-OLDER'],
            ],
            'items' => [],
        ];

        self::assertEquals($data, InvoiceBuilder::fromArray($data)->toArray());
        self::assertEquals(
            $data,
            InvoiceBuilder::fromJson(json_encode($data, JSON_THROW_ON_ERROR))->toArray(),
        );
    }

    public function testLogoUrlSetsBranding(): void
    {
        $payload = (new InvoiceBuilder())->logoUrl('https://example.com/logo.png')->toArray();

        self::assertSame('https://example.com/logo.png', $payload['branding']['logo_url']);
    }

    public function testLetterheadDropsExistingLogo(): void
    {
        $payload = (new InvoiceBuilder())
            ->logoUrl('https://example.com/logo.png')
            ->letterheadUrl('https://example.com/letterhead.pdf')
            ->toArray();

        self::assertArrayNotHasKey('logo_url', $payload['branding']);
        self::assertSame('https://example.com/letterhead.pdf', $payload['branding']['letterhead_pdf_url']);
    }

    public function testLogoIsIgnoredWhenLetterheadPresent(): void
    {
        $payload = (new InvoiceBuilder())
            ->letterheadUrl('https://example.com/letterhead.pdf')
            ->logoUrl('https://example.com/logo.png')
            ->toArray();

        self::assertArrayNotHasKey('logo_url', $payload['branding']);
        self::assertSame('https://example.com/letterhead.pdf', $payload['branding']['letterhead_pdf_url']);
    }

    public function testLetterheadUrlAndBase64AreMutuallyExclusive(): void
    {
        $payload = (new InvoiceBuilder())
            ->letterheadUrl('https://example.com/letterhead.pdf')
            ->letterheadPdfBase64(base64_encode('%PDF-1.4 test'))
            ->toArray();

        self::assertArrayNotHasKey('letterhead_pdf_url', $payload['branding']);
        self::assertSame(base64_encode('%PDF-1.4 test'), $payload['branding']['letterhead_pdf_base64']);
    }

    public function testLetterheadPdfEncodesBinaryContent(): void
    {
        $payload = (new InvoiceBuilder())->letterheadPdf('%PDF-1.4 binary')->toArray();

        self::assertSame(base64_encode('%PDF-1.4 binary'), $payload['branding']['letterhead_pdf_base64']);
    }

    public function testLetterheadMarginsAreStored(): void
    {
        $payload = (new InvoiceBuilder())->letterheadMargins(45, 20, 30, 20)->toArray();

        self::assertSame(
            ['top' => 45.0, 'right' => 20.0, 'bottom' => 30.0, 'left' => 20.0],
            $payload['branding']['letterhead_margins'],
        );
    }

    public function testPrintSellerAddressSetsTopLevelFlag(): void
    {
        $payload = (new InvoiceBuilder())->printSellerAddress()->toArray();

        self::assertTrue($payload['print_seller_address']);
    }

    public function testAllowancesAndPrepaidAmount(): void
    {
        $payload = (new InvoiceBuilder())
            ->addAllowance(static fn (AllowanceBuilder $a) => $a
                ->reason('Nachlass')
                ->amount(100)
                ->taxRate(19)
                ->baseAmount(1000)
                ->percentage(10))
            ->addAllowance([
                'reason' => 'Materialrabatt',
                'amount' => 20,
                'tax_rate' => 7,
            ])
            ->prepaidAmount(500)
            ->toArray();

        self::assertCount(2, $payload['allowances']);
        self::assertSame('Nachlass', $payload['allowances'][0]['reason']);
        self::assertSame(19, $payload['allowances'][0]['tax_rate']);
        self::assertSame('Materialrabatt', $payload['allowances'][1]['reason']);
        self::assertSame(500, $payload['prepaid_amount']);
    }

    public function testFromArrayRoundTripsAllowances(): void
    {
        $data = [
            'invoice_number' => 'RE-ALLOW',
            'prepaid_amount' => 50,
            'allowances' => [
                ['reason' => 'Rabatt', 'amount' => 10, 'tax_rate' => 19],
            ],
            'items' => [],
        ];

        $payload = InvoiceBuilder::fromArray($data)->toArray();

        self::assertSame(50, $payload['prepaid_amount']);
        self::assertSame('Rabatt', $payload['allowances'][0]['reason']);
        self::assertSame(10, $payload['allowances'][0]['amount']);
    }

    public function testToJsonProducesValidJson(): void
    {
        $json = (new InvoiceBuilder())->invoiceNumber('RE-2026-011')->currency('EUR')->toJson();

        self::assertJson($json);
        self::assertStringContainsString('RE-2026-011', $json);
    }
}
