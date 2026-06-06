<?php

declare(strict_types=1);

namespace VentNet\XInvoice\Response;

/**
 * The unified validation result returned by every validation-capable endpoint.
 */
final class ValidationResult
{
    /**
     * @param array<int, ValidationError> $errors
     */
    public function __construct(
        public readonly bool $valid,
        public readonly array $errors,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $errors = [];

        if (isset($data['errors']) && is_array($data['errors'])) {
            foreach ($data['errors'] as $error) {
                if (is_array($error)) {
                    /** @var array<string, mixed> $error */
                    $errors[] = ValidationError::fromArray($error);
                }
            }
        }

        return new self(
            valid: (bool) ($data['valid'] ?? false),
            errors: $errors,
        );
    }

    public function isValid(): bool
    {
        return $this->valid;
    }

    public function hasErrors(): bool
    {
        return $this->errors !== [];
    }

    /**
     * @return array<int, ValidationError>
     */
    public function errors(): array
    {
        return $this->errors;
    }

    /**
     * Only the blocking findings (fatal or error severity).
     *
     * @return array<int, ValidationError>
     */
    public function blockingErrors(): array
    {
        return array_values(array_filter(
            $this->errors,
            static fn (ValidationError $error): bool => $error->isBlocking(),
        ));
    }
}
