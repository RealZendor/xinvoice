<?php

declare(strict_types=1);

namespace VentNet\XInvoice\Response;

use VentNet\XInvoice\Enum\DocumentFormat;
use VentNet\XInvoice\Enum\DocumentProfile;
use VentNet\XInvoice\Enum\InvoiceStatus;
use VentNet\XInvoice\Enum\ProcessingMode;

/**
 * A single invoice summary entry from `GET /v1/invoices`.
 */
final class InvoiceSummary
{
    /**
     * @param array<string, mixed> $raw
     */
    public function __construct(
        public readonly string $invoiceId,
        public readonly string $invoiceNumber,
        public readonly InvoiceStatus $status,
        public readonly ?ProcessingMode $processingMode,
        public readonly ?DocumentFormat $documentFormat,
        public readonly ?DocumentProfile $documentProfile,
        public readonly bool $pdfAvailable,
        public readonly bool $validationValid,
        public readonly ?string $queuedAt,
        public readonly ?string $startedAt,
        public readonly ?string $finishedAt,
        public readonly ?string $createdAt,
        public readonly ?string $updatedAt,
        private readonly array $raw = [],
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            invoiceId: ResponseValueReader::string($data, 'invoice_id'),
            invoiceNumber: ResponseValueReader::string($data, 'invoice_number'),
            status: ResponseValueReader::status($data, 'status') ?? InvoiceStatus::QUEUED,
            processingMode: ResponseValueReader::processingMode($data, 'processing_mode'),
            documentFormat: ResponseValueReader::documentFormat($data, 'document_format'),
            documentProfile: ResponseValueReader::documentProfile($data, 'document_profile'),
            pdfAvailable: ResponseValueReader::bool($data, 'pdf_available'),
            validationValid: ResponseValueReader::bool($data, 'validation_valid'),
            queuedAt: ResponseValueReader::nullableString($data, 'queued_at'),
            startedAt: ResponseValueReader::nullableString($data, 'started_at'),
            finishedAt: ResponseValueReader::nullableString($data, 'finished_at'),
            createdAt: ResponseValueReader::nullableString($data, 'created_at'),
            updatedAt: ResponseValueReader::nullableString($data, 'updated_at'),
            raw: $data,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function raw(): array
    {
        return $this->raw;
    }
}
