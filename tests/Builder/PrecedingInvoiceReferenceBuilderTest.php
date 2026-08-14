<?php

declare(strict_types=1);

namespace VentNet\XInvoice\Tests\Builder;

use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use VentNet\XInvoice\Builder\PrecedingInvoiceReferenceBuilder;

final class PrecedingInvoiceReferenceBuilderTest extends TestCase
{
    public function testBuildsReferenceAndNormalizesDate(): void
    {
        $reference = (new PrecedingInvoiceReferenceBuilder())
            ->invoiceNumber('RE-2026-001')
            ->issueDate(new DateTimeImmutable('2026-04-07 12:30:00'));

        self::assertSame([
            'invoice_number' => 'RE-2026-001',
            'issue_date' => '2026-04-07',
        ], $reference->toArray());
    }

    public function testFromArrayDropsNullAndIsJsonSerializable(): void
    {
        $reference = PrecedingInvoiceReferenceBuilder::fromArray([
            'invoice_number' => 'RE-2026-002',
            'issue_date' => null,
        ]);

        self::assertSame(['invoice_number' => 'RE-2026-002'], $reference->toArray());
        self::assertSame(
            '{"invoice_number":"RE-2026-002"}',
            json_encode($reference, JSON_THROW_ON_ERROR),
        );
    }
}
