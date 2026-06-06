<?php

declare(strict_types=1);

namespace VentNet\XInvoice\Builder;

use DateTimeInterface;
use JsonSerializable;
use VentNet\XInvoice\Internal\Normalizer;

/**
 * Fluent builder for a single invoice line item.
 *
 * Can be used standalone, through a closure, or created from an array via
 * {@see LineBuilder::fromArray()}.
 */
final class LineBuilder implements JsonSerializable
{
    /** @var array<string, mixed> */
    private array $data = [];

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $line = new self();
        $line->data = $data;

        return $line;
    }

    public function name(string $name): self
    {
        $this->data['name'] = $name;

        return $this;
    }

    public function description(?string $description): self
    {
        $this->data['description'] = $description;

        return $this;
    }

    public function quantity(float|int $quantity): self
    {
        $this->data['quantity'] = $quantity;

        return $this;
    }

    /**
     * UN/ECE Recommendation 20 unit code (e.g. `HUR` for hours, `C62` for pieces).
     */
    public function unitCode(string $unitCode): self
    {
        $this->data['unit_code'] = $unitCode;

        return $this;
    }

    /**
     * Alias of {@see self::unitCode()}.
     */
    public function unit(string $unitCode): self
    {
        return $this->unitCode($unitCode);
    }

    /**
     * Net unit price.
     */
    public function price(float|int $price): self
    {
        $this->data['price'] = $price;

        return $this;
    }

    /**
     * VAT rate in percent (e.g. 19 or 7).
     */
    public function taxRate(float|int $taxRate): self
    {
        $this->data['tax_rate'] = $taxRate;

        return $this;
    }

    public function servicePeriodStart(DateTimeInterface|string|null $start): self
    {
        $this->data['service_period_start'] = $start === null ? null : Normalizer::date($start);

        return $this;
    }

    public function servicePeriodEnd(DateTimeInterface|string|null $end): self
    {
        $this->data['service_period_end'] = $end === null ? null : Normalizer::date($end);

        return $this;
    }

    /**
     * Convenience setter for both ends of the service period.
     */
    public function servicePeriod(DateTimeInterface|string $start, DateTimeInterface|string $end): self
    {
        return $this
            ->servicePeriodStart($start)
            ->servicePeriodEnd($end);
    }

    /**
     * Set an arbitrary field directly.
     */
    public function set(string $key, mixed $value): self
    {
        $this->data[$key] = $value;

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
