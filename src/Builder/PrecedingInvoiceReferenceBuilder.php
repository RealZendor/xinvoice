<?php

declare(strict_types=1);

namespace VentNet\XInvoice\Builder;

use DateTimeInterface;
use JsonSerializable;
use VentNet\XInvoice\Internal\Normalizer;

/**
 * Fluent builder for a preceding invoice reference (EN16931 BG-3).
 */
final class PrecedingInvoiceReferenceBuilder implements JsonSerializable
{
    /** @var array<string, mixed> */
    private array $data = [];

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $reference = new self();
        $reference->data = $data;

        return $reference;
    }

    public function invoiceNumber(string $invoiceNumber): self
    {
        $this->data['invoice_number'] = $invoiceNumber;

        return $this;
    }

    public function issueDate(DateTimeInterface|string|null $issueDate): self
    {
        $this->data['issue_date'] = $issueDate === null ? null : Normalizer::date($issueDate);

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return Normalizer::withoutNull($this->data);
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
