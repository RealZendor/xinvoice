<?php

declare(strict_types=1);

namespace VentNet\XInvoice\Response;

use ArrayIterator;
use Countable;
use IteratorAggregate;
use Traversable;

/**
 * Paginated list of {@see InvoiceSummary} entries from `GET /v1/invoices`.
 *
 * @implements IteratorAggregate<int, InvoiceSummary>
 */
final class InvoiceList implements IteratorAggregate, Countable
{
    /**
     * @param array<int, InvoiceSummary> $data
     * @param array<string, mixed> $raw
     */
    public function __construct(
        public readonly array $data,
        public readonly PaginationMeta $meta,
        private readonly array $raw = [],
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $items = [];

        if (isset($data['data']) && is_array($data['data'])) {
            foreach ($data['data'] as $item) {
                if (is_array($item)) {
                    /** @var array<string, mixed> $item */
                    $items[] = InvoiceSummary::fromArray($item);
                }
            }
        }

        if (isset($data['meta']) && is_array($data['meta'])) {
            /** @var array<string, mixed> $metaData */
            $metaData = $data['meta'];
            $meta = PaginationMeta::fromArray($metaData);
        } else {
            $meta = new PaginationMeta(1, count($items), 1, count($items));
        }

        return new self($items, $meta, $data);
    }

    /**
     * @return array<int, InvoiceSummary>
     */
    public function all(): array
    {
        return $this->data;
    }

    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->data);
    }

    public function count(): int
    {
        return count($this->data);
    }

    /**
     * @return array<string, mixed>
     */
    public function raw(): array
    {
        return $this->raw;
    }
}
