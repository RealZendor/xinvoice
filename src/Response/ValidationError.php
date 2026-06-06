<?php

declare(strict_types=1);

namespace VentNet\XInvoice\Response;

use VentNet\XInvoice\Enum\ValidationSeverity;

/**
 * A single validation finding returned by the API.
 */
final class ValidationError
{
    /**
     * @param array<string, mixed> $raw
     */
    public function __construct(
        public readonly string $source,
        public readonly string $message,
        public readonly ?string $code,
        public readonly ?string $location,
        public readonly ?ValidationSeverity $severity,
        private readonly array $raw = [],
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $severity = isset($data['severity']) && is_string($data['severity'])
            ? ValidationSeverity::tryFrom($data['severity'])
            : null;

        return new self(
            source: isset($data['source']) && is_string($data['source']) ? $data['source'] : '',
            message: isset($data['message']) && is_string($data['message']) ? $data['message'] : '',
            code: isset($data['code']) && is_string($data['code']) ? $data['code'] : null,
            location: isset($data['location']) && is_string($data['location']) ? $data['location'] : null,
            severity: $severity,
            raw: $data,
        );
    }

    /**
     * Whether this finding is blocking (fatal or error severity).
     */
    public function isBlocking(): bool
    {
        return $this->severity !== null && $this->severity->isBlocking();
    }

    /**
     * @return array<string, mixed>
     */
    public function raw(): array
    {
        return $this->raw;
    }
}
