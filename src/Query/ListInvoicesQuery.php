<?php

declare(strict_types=1);

namespace VentNet\XInvoice\Query;

use DateTimeInterface;
use VentNet\XInvoice\Enum\InvoiceStatus;
use VentNet\XInvoice\Internal\Normalizer;

/**
 * Fluent filter/pagination builder for `GET /v1/invoices`.
 */
final class ListInvoicesQuery
{
    /** @var array<string, scalar> */
    private array $params = [];

    public static function create(): self
    {
        return new self();
    }

    /**
     * @param array<string, mixed> $params
     */
    public static function fromArray(array $params): self
    {
        $query = new self();

        foreach ($params as $key => $value) {
            if (is_scalar($value)) {
                $query->params[$key] = $value;
            }
        }

        return $query;
    }

    public function status(InvoiceStatus|string $status): self
    {
        $this->params['status'] = Normalizer::enumValue($status);

        return $this;
    }

    public function invoiceNumber(string $invoiceNumber): self
    {
        $this->params['invoice_number'] = $invoiceNumber;

        return $this;
    }

    public function createdFrom(DateTimeInterface|string $date): self
    {
        $this->params['created_from'] = Normalizer::date($date);

        return $this;
    }

    public function createdTo(DateTimeInterface|string $date): self
    {
        $this->params['created_to'] = Normalizer::date($date);

        return $this;
    }

    public function perPage(int $perPage): self
    {
        $this->params['per_page'] = $perPage;

        return $this;
    }

    public function page(int $page): self
    {
        $this->params['page'] = $page;

        return $this;
    }

    /**
     * @return array<string, scalar>
     */
    public function toArray(): array
    {
        return $this->params;
    }
}
