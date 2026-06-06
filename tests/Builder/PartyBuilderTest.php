<?php

declare(strict_types=1);

namespace VentNet\XInvoice\Tests\Builder;

use PHPUnit\Framework\TestCase;
use VentNet\XInvoice\Builder\PartyBuilder;

final class PartyBuilderTest extends TestCase
{
    public function testStandaloneUsageWithNormalSetters(): void
    {
        $party = new PartyBuilder();
        $party->name('Muster GmbH');
        $party->companySupplement('Abteilung Faktura');
        $party->taxNumber('201/113/40209');
        $party->email('seller@example.com');
        $party->address('Musterstr. 1', '12345', 'Berlin', 'DE');

        $data = $party->toArray();

        self::assertSame('Muster GmbH', $data['name']);
        self::assertSame('Abteilung Faktura', $data['company_supplement']);
        self::assertSame('201/113/40209', $data['tax_number']);
        self::assertSame('Musterstr. 1', $data['street']);
        self::assertSame('DE', $data['country_code']);
    }

    public function testFromArray(): void
    {
        $party = PartyBuilder::fromArray(['name' => 'Kunde GmbH', 'city' => 'Hamburg']);

        self::assertSame('Kunde GmbH', $party->toArray()['name']);
        self::assertSame('Hamburg', $party->toArray()['city']);
    }

    public function testNullValuesAreOmitted(): void
    {
        $party = (new PartyBuilder())->name('A')->vatId(null);

        self::assertArrayNotHasKey('vat_id', $party->toArray());
    }
}
