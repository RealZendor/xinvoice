<?php

declare(strict_types=1);

/**
 * Build an invoice step by step and generate it synchronously.
 *
 * Run with:  API_KEY=xr_xxx.yyy php examples/generate-invoice.php
 */

require __DIR__ . '/../vendor/autoload.php';

use VentNet\XInvoice\Builder\InvoiceBuilder;
use VentNet\XInvoice\Builder\LineBuilder;
use VentNet\XInvoice\Builder\PartyBuilder;
use VentNet\XInvoice\Enum\DocumentFormat;
use VentNet\XInvoice\XInvoiceClient;

$apiKey = getenv('API_KEY') ?: 'xr_your-key-id.your-secret';

$client = XInvoiceClient::create($apiKey);

$invoice = (new InvoiceBuilder())
    ->documentFormat(DocumentFormat::XRECHNUNG_UBL)
    ->invoiceNumber('RE-2026-001')
    ->issueDate('2026-04-07')
    ->dueDate('2026-04-21')
    ->buyerReference('04011000-12345-03')
    ->currency('EUR')
    ->seller(
        static fn (PartyBuilder $s) => $s
            ->name('Muster GmbH')
            ->vatId('DE123456789')
            ->address('Musterstr. 1', '12345', 'Berlin', 'DE')
            ->email('seller@example.com'),
    )
    ->buyer(
        static fn (PartyBuilder $b) => $b
            ->name('Kunde GmbH')
            ->address('Hauptstr. 5', '54321', 'Hamburg', 'DE'),
    )
    ->addInvoiceItem(
        static fn (LineBuilder $l) => $l
            ->name('Webentwicklung')
            ->description('Implementierung und Review')
            ->quantity(10)
            ->unit('HUR')
            ->price(100)
            ->taxRate(19),
    );

$result = $client->generate($invoice, sync: true);

if ($result->isGenerated()) {
    echo "Invoice generated: {$result->invoiceId}\n";
    echo $result->xml ?? '';
} elseif ($result->isFailed()) {
    echo "Validation failed:\n";
    foreach ($result->validation?->errors() ?? [] as $error) {
        echo "  - [{$error->code}] {$error->message}\n";
    }
}
