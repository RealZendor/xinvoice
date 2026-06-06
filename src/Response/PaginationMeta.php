<?php

declare(strict_types=1);

namespace VentNet\XInvoice\Response;

/**
 * Pagination metadata for a list response.
 */
final class PaginationMeta
{
    public function __construct(
        public readonly int $currentPage,
        public readonly int $perPage,
        public readonly int $lastPage,
        public readonly int $total,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            currentPage: self::int($data, 'current_page'),
            perPage: self::int($data, 'per_page'),
            lastPage: self::int($data, 'last_page'),
            total: self::int($data, 'total'),
        );
    }

    public function hasMorePages(): bool
    {
        return $this->currentPage < $this->lastPage;
    }

    /**
     * @param array<string, mixed> $data
     */
    private static function int(array $data, string $key): int
    {
        return isset($data[$key]) && is_numeric($data[$key]) ? (int) $data[$key] : 0;
    }
}
