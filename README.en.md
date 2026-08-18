# XInvoice API Client for PHP

[Deutsch](README.md) | **English**

[![CI](https://github.com/RealZendor/xinvoice/actions/workflows/ci.yml/badge.svg)](https://github.com/RealZendor/xinvoice/actions/workflows/ci.yml)
[![Packagist](https://img.shields.io/packagist/v/ventnet/xinvoice-client.svg)](https://packagist.org/packages/ventnet/xinvoice-client)
[![License](https://img.shields.io/badge/license-MIT-blue.svg)](LICENSE)

A convenient PHP client for the [XInvoice API](https://www.xinvoice.net) (`www.xinvoice.net`).
Create, validate and manage **XRechnung** (UBL and CII) as well as **ZUGFeRD / Factur-X**
e-invoices directly from your own software.

The target audience are developers of invoicing software who need to produce
e-invoices compliant with **EN 16931** without having to implement the XML,
Schematron and PDF/A details themselves.

- Fluent builder for assembling the payload step by step (`addInvoiceItem()`,
  `addAllowance()`, `addPrecedingInvoiceReference()`)
- Input as a builder, **array** or **JSON**, as you prefer
- Framework-independent via PSR-18 / PSR-17 (runs in Laravel, Symfony, plain PHP)
- Typed response objects, enums and a complete exception hierarchy
- Polling helper for the asynchronous default flow

Full API reference: <https://xinvoice-doc.vent.net/>

## Installation

```bash
composer require ventnet/xinvoice-client
```

In addition, a PSR-18 HTTP client and a PSR-17 factory implementation are
required. If you don't have one in your project yet, install e.g.:

```bash
composer require guzzlehttp/guzzle nyholm/psr7
```

The client discovers installed implementations automatically (via
`php-http/discovery`). Alternatively, they can be injected explicitly.

## Requirements

- PHP 8.1 or newer
- An API key in the format `xr_<keyId>.<secret>` (sign up at
  [www.xinvoice.net](https://www.xinvoice.net))
- An account with an active billing status for production use

## Quick start

```php
use VentNet\XInvoice\XInvoiceClient;
use VentNet\XInvoice\Builder\InvoiceBuilder;
use VentNet\XInvoice\Builder\PartyBuilder;
use VentNet\XInvoice\Builder\LineBuilder;
use VentNet\XInvoice\Enum\DocumentFormat;

$client = XInvoiceClient::create('xr_your-key-id.your-secret');

$invoice = (new InvoiceBuilder())
    ->documentFormat(DocumentFormat::XRECHNUNG_UBL)
    ->invoiceNumber('RE-2026-001')
    ->issueDate('2026-04-07')
    ->dueDate('2026-04-21')
    ->buyerReference('04011000-12345-03')
    ->currency('EUR')
    ->seller(fn (PartyBuilder $s) => $s
        ->name('Muster GmbH')
        ->vatId('DE123456789')
        ->address('Musterstr. 1', '12345', 'Berlin', 'DE'))
    ->buyer(fn (PartyBuilder $b) => $b
        ->name('Kunde GmbH')
        ->address('Hauptstr. 5', '54321', 'Hamburg', 'DE'))
    ->addInvoiceItem(fn (LineBuilder $l) => $l
        ->name('Web development')
        ->quantity(10)->unit('HUR')->price(100)->taxRate(19));

$result = $client->generate($invoice, sync: true);

if ($result->isGenerated()) {
    echo $result->xml;
}
```

## Building the payload

There are three interchangeable and combinable approaches.

### 1. Step by step with the builder

```php
$invoice = (new InvoiceBuilder())
    ->invoiceNumber('RE-2026-001')
    ->currency('EUR')
    ->addInvoiceItem(fn (LineBuilder $l) => $l->name('Item 1')->quantity(2)->unit('C62')->price(50)->taxRate(19))
    ->addInvoiceItem(['name' => 'Item 2', 'quantity' => 1, 'unit_code' => 'C62', 'price' => 10, 'tax_rate' => 19]);
```

### 2. From an array

```php
$invoice = InvoiceBuilder::fromArray([
    'invoice_number' => 'RE-2026-001',
    'currency' => 'EUR',
    'seller' => ['name' => 'Muster GmbH', 'vat_id' => 'DE123456789', /* ... */],
    'buyer' => ['name' => 'Kunde GmbH', /* ... */],
    'items' => [['name' => 'Consulting', 'quantity' => 1, 'unit_code' => 'HUR', 'price' => 100, 'tax_rate' => 19]],
]);

// and then keep adding to it:
$invoice->addInvoiceItem(['name' => 'Extra', 'quantity' => 1, 'unit_code' => 'C62', 'price' => 5, 'tax_rate' => 19]);
```

### 3. From JSON

```php
$invoice = InvoiceBuilder::fromJson($jsonString);
```

### Creating party objects independently

`PartyBuilder` can also be assembled on its own and assigned afterwards:

```php
$seller = new PartyBuilder();
$seller->name('Muster GmbH');
$seller->vatId('DE123456789');
$seller->address('Musterstr. 1', '12345', 'Berlin', 'DE');
$seller->email('seller@example.com');

$invoice->seller($seller);
```

Arrays, closures and pre-built builders can be mixed freely in `seller()`,
`buyer()` and `addInvoiceItem()`.

### Reverse charge

For an invoice that is fully subject to reverse charge, send VAT category `AE`
together with the machine-readable exemption reason. All invoice lines and
document-level allowances must use a tax rate of `0`, and both seller and buyer
must provide a VAT identifier.

```php
use VentNet\XInvoice\Enum\VatCategoryCode;

$invoice
    ->taxCategory(VatCategoryCode::REVERSE_CHARGE)
    ->taxExemptionReason('Reverse charge')
    ->taxExemptionReasonCode('VATEX-EU-AE');
```

The API applies `AE` to invoice lines (BT-151), document-level allowances
(BT-95), and the VAT breakdown (BT-118). Set a human-readable invoice note
separately with `invoiceNote()`.

### Invoice types and preceding invoices

Typed UNTDID 1001 codes are available for credit notes and corrected invoices.
Preceding invoice references (EN16931 BG-3) can be added as a builder, array or
closure:

```php
use VentNet\XInvoice\Builder\PrecedingInvoiceReferenceBuilder;
use VentNet\XInvoice\Enum\InvoiceTypeCode;

$invoice
    ->invoiceTypeCode(InvoiceTypeCode::CORRECTED_INVOICE)
    ->addPrecedingInvoiceReference(
        fn (PrecedingInvoiceReferenceBuilder $reference) => $reference
            ->invoiceNumber('INV-2026-001')
            ->issueDate('2026-04-07'),
    )
    ->precedingInvoiceReference('INV-2025-100');
```

`invoiceTypeCode()` continues to accept strings and `null`. For array and JSON
payloads, the field is named exactly `preceding_invoice_references`:

```php
'preceding_invoice_references' => [
    ['invoice_number' => 'INV-2026-001', 'issue_date' => '2026-04-07'],
    ['invoice_number' => 'INV-2025-100'],
],
```

## Generating invoices

```php
// Asynchronous (API default): returns a "queued" response with a poll URL immediately
$result = $client->generate($invoice);
$result->isQueued();        // true
$result->invoiceId;         // for retrieving / polling later

// Force synchronous (header "Prefer: respond-sync")
$result = $client->generate($invoice, sync: true);
```

A **synchronous** request with blocking validation errors does *not* throw an
exception but returns a `GenerateResult` with `isFailed() === true`:

```php
$result = $client->generate($invoice, sync: true);

if ($result->isFailed()) {
    foreach ($result->validation->errors() as $error) {
        echo "[{$error->code}] {$error->message}\n";
    }
}
```

### Generate asynchronously and poll automatically

```php
use VentNet\XInvoice\PollOptions;

$resource = $client->generateAndWait($invoice, new PollOptions(maxAttempts: 30, intervalSeconds: 2));

if ($resource->isGenerated()) {
    $pdf = $client->downloadPdf($resource->invoiceId); // only for ZUGFeRD
}
```

## Validating (without storing)

```php
$client->validate($invoice);                    // JSON payload
$client->validateXml($xmlString);               // raw XML
$client->validatePdf($pdfBinary);               // raw ZUGFeRD PDF
$client->validatePdfBase64($base64String);      // ZUGFeRD PDF as Base64

$response = $client->validate($invoice);
$response->isValid();
$response->validation()->errors();
```

## Retrieving and listing invoices

```php
use VentNet\XInvoice\Query\ListInvoicesQuery;
use VentNet\XInvoice\Enum\InvoiceStatus;

$resource = $client->getInvoice($invoiceId);
$resource = $client->getInvoice($invoiceId, includePdf: true);

$list = $client->listInvoices(
    ListInvoicesQuery::create()
        ->status(InvoiceStatus::GENERATED)
        ->createdFrom('2026-04-01')
        ->perPage(50)
);

foreach ($list as $summary) {
    echo $summary->invoiceNumber . ' – ' . $summary->status->value . PHP_EOL;
}

$list->meta->total;
$list->meta->hasMorePages();

// Download PDF bytes
file_put_contents('invoice.pdf', $client->downloadPdf($invoiceId));
```

## System endpoints

```php
$client->ping();        // bool – public liveness check
$client->readiness();   // ReadinessResult – validation runtime ready?
```

## Error handling

All errors implement `VentNet\XInvoice\Exception\XInvoiceException`, so they can
be caught collectively.

| HTTP | Exception |
|------|-----------|
| 401  | `AuthenticationException` |
| 402  | `PaymentRequiredException` |
| 404  | `NotFoundException` |
| 422  | `RequestValidationException` (with `getErrors()`) |
| 429  | `RateLimitException` (with `getRetryAfter()`) |
| 5xx  | `ServerException` |
| Network | `TransportException` |

```php
use VentNet\XInvoice\Exception\RequestValidationException;
use VentNet\XInvoice\Exception\RateLimitException;
use VentNet\XInvoice\Exception\XInvoiceException;

try {
    $client->generate($invoice);
} catch (RequestValidationException $e) {
    foreach ($e->getErrors() as $field => $messages) {
        // handle field errors
    }
} catch (RateLimitException $e) {
    sleep($e->getRetryAfter() ?? 5);
} catch (XInvoiceException $e) {
    // all other client errors
}
```

## Configuration

```php
use VentNet\XInvoice\ClientConfig;
use VentNet\XInvoice\Enum\DocumentFormat;

$config = new ClientConfig(
    baseUrl: 'https://api.xinvoice.net/v1',     // overridable, e.g. for local testing
    userAgent: 'my-invoicing-software/2.0',
    defaultDocumentFormat: DocumentFormat::ZUGFERD,
);

$client = XInvoiceClient::create('xr_keyId.secret', $config);
```

Inject your own PSR-18/PSR-17 implementations:

```php
$client = new XInvoiceClient(
    apiKey: 'xr_keyId.secret',
    config: new ClientConfig(),
    httpClient: $myPsr18Client,
    requestFactory: $myPsr17Factory,
    streamFactory: $myPsr17Factory,
);
```

## Examples

Runnable scripts can be found in the [`examples/`](examples/) folder.

## Development

```bash
composer install
composer test     # PHPUnit
composer stan     # PHPStan (level max)
composer cs-fix   # PHP-CS-Fixer
```

## License

MIT – see [LICENSE](LICENSE).
