<?php

declare(strict_types=1);

namespace VentNet\XInvoice\Response;

use VentNet\XInvoice\Enum\DocumentFormat;

/**
 * Result of `POST /v1/invoices/validate` for JSON, XML or PDF input.
 *
 * The HTTP response is always 200 for accepted validation requests, even when
 * `validation.valid` is false, so inspect {@see self::validation()} for findings.
 */
final class ValidationResponse
{
    /**
     * @param array<string, mixed> $raw
     */
    public function __construct(
        public readonly string $status,
        public readonly string $input,
        public readonly ?string $invoiceNumber,
        public readonly ?DocumentFormat $documentFormat,
        public readonly ValidationResult $validation,
        public readonly ?string $xml,
        public readonly ?string $pdfBase64,
        private readonly array $raw = [],
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            status: ResponseValueReader::string($data, 'status'),
            input: ResponseValueReader::string($data, 'input'),
            invoiceNumber: ResponseValueReader::nullableString($data, 'invoice_number'),
            documentFormat: ResponseValueReader::documentFormat($data, 'document_format'),
            validation: ResponseValueReader::validation($data, 'validation') ?? new ValidationResult(false, []),
            xml: ResponseValueReader::nullableString($data, 'xml'),
            pdfBase64: ResponseValueReader::nullableString($data, 'pdf_base64'),
            raw: $data,
        );
    }

    public function isValid(): bool
    {
        return $this->validation->isValid();
    }

    public function validation(): ValidationResult
    {
        return $this->validation;
    }

    /**
     * @return array<string, mixed>
     */
    public function raw(): array
    {
        return $this->raw;
    }
}
