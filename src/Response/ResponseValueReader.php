<?php

declare(strict_types=1);

namespace VentNet\XInvoice\Response;

use VentNet\XInvoice\Enum\DocumentFormat;
use VentNet\XInvoice\Enum\DocumentProfile;
use VentNet\XInvoice\Enum\InvoiceStatus;
use VentNet\XInvoice\Enum\ProcessingMode;

/**
 * Type-safe readers for decoded API response arrays.
 *
 * @internal
 */
final class ResponseValueReader
{
    /**
     * @param array<string, mixed> $data
     */
    public static function string(array $data, string $key): string
    {
        return isset($data[$key]) && is_string($data[$key]) ? $data[$key] : '';
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function nullableString(array $data, string $key): ?string
    {
        return isset($data[$key]) && is_string($data[$key]) ? $data[$key] : null;
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function nullableInt(array $data, string $key): ?int
    {
        return isset($data[$key]) && is_int($data[$key]) ? $data[$key] : null;
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function bool(array $data, string $key): bool
    {
        return (bool) ($data[$key] ?? false);
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function status(array $data, string $key): ?InvoiceStatus
    {
        return isset($data[$key]) && is_string($data[$key])
            ? InvoiceStatus::tryFrom($data[$key])
            : null;
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function processingMode(array $data, string $key): ?ProcessingMode
    {
        return isset($data[$key]) && is_string($data[$key])
            ? ProcessingMode::tryFrom($data[$key])
            : null;
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function documentFormat(array $data, string $key): ?DocumentFormat
    {
        return isset($data[$key]) && is_string($data[$key])
            ? DocumentFormat::tryFrom($data[$key])
            : null;
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function documentProfile(array $data, string $key): ?DocumentProfile
    {
        return isset($data[$key]) && is_string($data[$key])
            ? DocumentProfile::tryFrom($data[$key])
            : null;
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function validation(array $data, string $key): ?ValidationResult
    {
        if (! isset($data[$key]) || ! is_array($data[$key])) {
            return null;
        }

        /** @var array<string, mixed> $validation */
        $validation = $data[$key];

        return ValidationResult::fromArray($validation);
    }

    /**
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public static function arrayValue(array $data, string $key): array
    {
        if (! isset($data[$key]) || ! is_array($data[$key])) {
            return [];
        }

        /** @var array<string, mixed> $value */
        $value = $data[$key];

        return $value;
    }
}
