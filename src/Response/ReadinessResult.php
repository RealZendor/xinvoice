<?php

declare(strict_types=1);

namespace VentNet\XInvoice\Response;

/**
 * Result of `GET /v1/health/readiness`.
 */
final class ReadinessResult
{
    /**
     * @param array<string, bool> $checks
     * @param array<string, mixed> $raw
     */
    public function __construct(
        public readonly string $status,
        public readonly array $checks,
        private readonly array $raw = [],
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $checks = [];

        if (isset($data['checks']) && is_array($data['checks'])) {
            foreach ($data['checks'] as $name => $value) {
                if (is_string($name)) {
                    $checks[$name] = (bool) $value;
                }
            }
        }

        return new self(
            status: ResponseValueReader::string($data, 'status'),
            checks: $checks,
            raw: $data,
        );
    }

    public function isReady(): bool
    {
        return $this->status === 'ready';
    }

    /**
     * @return array<string, mixed>
     */
    public function raw(): array
    {
        return $this->raw;
    }
}
