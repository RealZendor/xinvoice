# Changelog

All notable changes to `ventnet/xinvoice-client` are documented here.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/)
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Added

- `InvoiceTypeCode` enum for commercial invoices, credit notes and corrected invoices.
- `PrecedingInvoiceReferenceBuilder` for EN16931 BG-3 references.
- `InvoiceBuilder::addPrecedingInvoiceReference()` and
  `InvoiceBuilder::precedingInvoiceReference()` with array/JSON round-trip support
  through `preceding_invoice_references`.
- `VatCategoryCode` enum with the invoice-wide VAT categories supported by the API.
- `InvoiceBuilder::taxCategory()`, `taxExemptionReason()` and
  `taxExemptionReasonCode()` for invoice-wide tax treatments such as reverse charge.

### Changed

- `InvoiceBuilder::invoiceTypeCode()` now accepts `InvoiceTypeCode` values while
  remaining compatible with strings and `null`.

## [1.3.0] - 2026-08-08

### Added

- `AllowanceBuilder` for document-level allowances (EN16931 BG-20).
- `InvoiceBuilder::addAllowance()` accepting a builder, array or closure.
- `InvoiceBuilder::prepaidAmount()` for already paid amounts (EN16931 BT-113).
- `InvoiceBuilder::fromArray()` / `fromJson()` round-trip support for `allowances`
  and `prepaid_amount`.

## [1.2.0] - 2026-06-07

### Added

- Initial release of the XInvoice API client.
- `XInvoiceClient` covering all v1 endpoints: generate (async/sync), validate
  (JSON/XML/PDF), get, list, download PDF, ping and readiness.
- Fluent `InvoiceBuilder`, `PartyBuilder` and `LineBuilder` with array/JSON input.
- Typed response objects, enums and a full exception hierarchy mapped to HTTP status codes.
- `generateAndWait()` polling helper for the asynchronous default flow.
