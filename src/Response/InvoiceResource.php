<?php

declare(strict_types=1);

namespace VentNet\XInvoice\Response;

use VentNet\XInvoice\Enum\DocumentFormat;
use VentNet\XInvoice\Enum\DocumentProfile;
use VentNet\XInvoice\Enum\InvoiceStatus;
use VentNet\XInvoice\Enum\ProcessingMode;

/**
 * Result of `GET /v1/invoices/{id}`. Represents a stored invoice in either a
 * pending state (queued/processing) or a terminal state (generated/failed).
 */
final class InvoiceResource
{
    /**
     * @param array<string, mixed> $requestPayload
     * @param array<string, mixed> $raw
     */
    public function __construct(
        public readonly InvoiceStatus $status,
        public readonly string $invoiceId,
        public readonly string $invoiceNumber,
        public readonly ?ProcessingMode $processingMode,
        public readonly ?DocumentFormat $documentFormat,
        public readonly ?DocumentProfile $documentProfile,
        public readonly array $requestPayload,
        public readonly ?ValidationResult $validation,
        public readonly ?string $xml,
        public readonly ?string $pdfBase64,
        public readonly ?string $queuedAt,
        public readonly ?string $startedAt,
        public readonly ?string $finishedAt,
        public readonly ?string $createdAt,
        public readonly ?string $updatedAt,
        public readonly ?string $processingError,
        public readonly ?int $nextPollAfterSeconds,
        private readonly array $raw = [],
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            status: ResponseValueReader::status($data, 'status') ?? InvoiceStatus::QUEUED,
            invoiceId: ResponseValueReader::string($data, 'invoice_id'),
            invoiceNumber: ResponseValueReader::string($data, 'invoice_number'),
            processingMode: ResponseValueReader::processingMode($data, 'processing_mode'),
            documentFormat: ResponseValueReader::documentFormat($data, 'document_format'),
            documentProfile: ResponseValueReader::documentProfile($data, 'document_profile'),
            requestPayload: ResponseValueReader::arrayValue($data, 'request_payload'),
            validation: ResponseValueReader::validation($data, 'validation'),
            xml: ResponseValueReader::nullableString($data, 'xml'),
            pdfBase64: ResponseValueReader::nullableString($data, 'pdf_base64'),
            queuedAt: ResponseValueReader::nullableString($data, 'queued_at'),
            startedAt: ResponseValueReader::nullableString($data, 'started_at'),
            finishedAt: ResponseValueReader::nullableString($data, 'finished_at'),
            createdAt: ResponseValueReader::nullableString($data, 'created_at'),
            updatedAt: ResponseValueReader::nullableString($data, 'updated_at'),
            processingError: ResponseValueReader::nullableString($data, 'processing_error'),
            nextPollAfterSeconds: ResponseValueReader::nullableInt($data, 'next_poll_after_seconds'),
            raw: $data,
        );
    }

    public function isPending(): bool
    {
        return $this->status->isPending();
    }

    public function isTerminal(): bool
    {
        return $this->status->isTerminal();
    }

    public function isGenerated(): bool
    {
        return $this->status === InvoiceStatus::GENERATED;
    }

    public function isFailed(): bool
    {
        return $this->status === InvoiceStatus::FAILED;
    }

    /**
     * @return array<string, mixed>
     */
    public function raw(): array
    {
        return $this->raw;
    }
}
