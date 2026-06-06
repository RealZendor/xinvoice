<?php

declare(strict_types=1);

namespace VentNet\XInvoice\Internal;

use BackedEnum;
use DateTimeInterface;
use VentNet\XInvoice\Exception\InvalidArgumentException;

/**
 * Internal helpers shared by the builders. Not part of the public API.
 *
 * @internal
 */
final class Normalizer
{
    /**
     * Normalize a date input to the `Y-m-d` string the API expects.
     */
    public static function date(DateTimeInterface|string $date): string
    {
        if ($date instanceof DateTimeInterface) {
            return $date->format('Y-m-d');
        }

        return $date;
    }

    /**
     * Resolve a backed enum or its scalar value to the scalar value.
     */
    public static function enumValue(BackedEnum|string $value): string
    {
        if ($value instanceof BackedEnum) {
            /** @var string $backing */
            $backing = $value->value;

            return $backing;
        }

        return $value;
    }

    /**
     * Recursively drop `null` values so optional fields are omitted entirely.
     *
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public static function withoutNull(array $data): array
    {
        $result = [];

        foreach ($data as $key => $value) {
            if ($value === null) {
                continue;
            }

            $result[$key] = is_array($value) ? self::withoutNullList($value) : $value;
        }

        return $result;
    }

    /**
     * @param array<int|string, mixed> $data
     * @return array<int|string, mixed>
     */
    private static function withoutNullList(array $data): array
    {
        $result = [];

        foreach ($data as $key => $value) {
            if ($value === null) {
                continue;
            }

            $result[$key] = is_array($value) ? self::withoutNullList($value) : $value;
        }

        return $result;
    }

    /**
     * Decode a JSON object string into an associative array.
     *
     * @return array<string, mixed>
     */
    public static function decodeJsonObject(string $json): array
    {
        /** @var mixed $decoded */
        $decoded = json_decode($json, true);

        if (! is_array($decoded)) {
            throw new InvalidArgumentException('The provided JSON string does not decode to an object.');
        }

        /** @var array<string, mixed> $decoded */
        return $decoded;
    }
}
