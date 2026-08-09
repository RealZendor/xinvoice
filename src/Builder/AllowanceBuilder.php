<?php

declare(strict_types=1);

namespace VentNet\XInvoice\Builder;

use JsonSerializable;
use VentNet\XInvoice\Internal\Normalizer;

/**
 * Fluent builder for a document-level allowance (EN16931 BG-20).
 */
final class AllowanceBuilder implements JsonSerializable
{
    /** @var array<string, mixed> */
    private array $data = [];

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $allowance = new self();
        $allowance->data = $data;

        return $allowance;
    }

    public function reason(string $reason): self
    {
        $this->data['reason'] = $reason;

        return $this;
    }

    public function reasonCode(?string $reasonCode): self
    {
        $this->data['reason_code'] = $reasonCode;

        return $this;
    }

    /**
     * Net allowance amount (BT-92).
     */
    public function amount(float|int $amount): self
    {
        $this->data['amount'] = $amount;

        return $this;
    }

    /**
     * VAT percent rate this allowance applies to (BT-96).
     */
    public function taxRate(float|int $taxRate): self
    {
        $this->data['tax_rate'] = $taxRate;

        return $this;
    }

    /**
     * Optional base amount the percentage was calculated from (BT-93).
     */
    public function baseAmount(float|int|null $baseAmount): self
    {
        $this->data['base_amount'] = $baseAmount;

        return $this;
    }

    /**
     * Optional percentage (BT-94).
     */
    public function percentage(float|int|null $percentage): self
    {
        $this->data['percentage'] = $percentage;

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
