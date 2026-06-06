<?php

declare(strict_types=1);

namespace VentNet\XInvoice;

use VentNet\XInvoice\Enum\DocumentFormat;

/**
 * Immutable client configuration.
 */
final class ClientConfig
{
    public const DEFAULT_BASE_URL = 'https://api.xinvoice.net/v1';

    private string $baseUrl;

    /**
     * @param string $baseUrl Base URL including the API version segment (default: production).
     * @param string $userAgent User-Agent header sent with every request.
     * @param DocumentFormat|null $defaultDocumentFormat Applied to generate/validate payloads that omit it.
     */
    public function __construct(
        string $baseUrl = self::DEFAULT_BASE_URL,
        public readonly string $userAgent = 'ventnet-xinvoice-client/1.0 (+https://www.xinvoice.net)',
        public readonly ?DocumentFormat $defaultDocumentFormat = null,
    ) {
        $this->baseUrl = rtrim($baseUrl, '/');
    }

    public function baseUrl(): string
    {
        return $this->baseUrl;
    }

    /**
     * URL for a path relative to the versioned base URL.
     */
    public function url(string $path): string
    {
        return $this->baseUrl . '/' . ltrim($path, '/');
    }

    /**
     * URL for the public `/ping` endpoint, which lives outside the version segment.
     */
    public function pingUrl(): string
    {
        $root = preg_replace('#/v\d+$#', '', $this->baseUrl) ?? $this->baseUrl;

        return $root . '/ping';
    }
}
