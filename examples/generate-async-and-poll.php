<?php

declare(strict_types=1);

/**
 * Generate asynchronously (the API default) and poll until the invoice is ready.
 *
 * Run with:  API_KEY=xr_xxx.yyy php examples/generate-async-and-poll.php
 */

require __DIR__ . '/../vendor/autoload.php';

use VentNet\XInvoice\Builder\InvoiceBuilder;
use VentNet\XInvoice\PollOptions;
use VentNet\XInvoice\XInvoiceClient;

$apiKey = getenv('API_KEY') ?: 'xr_your-key-id.your-secret';

$client = XInvoiceClient::create($apiKey);

$invoice = InvoiceBuilder::fromArray(
    [
        'document_format' => 'zugferd',
        'invoice_number' => 'RE-2026-002',
        'issue_date' => '2026-04-07',
        'due_date' => '2026-04-21',
        'currency' => 'EUR',
        'seller' => [
            'name' => 'Muster GmbH',
            'tax_number' => '201/113/40209',
            'street' => 'Musterstr. 1',
            'postal_code' => '12345',
            'city' => 'Berlin',
            'country_code' => 'DE',
        ],
        'buyer' => [
            'name' => 'Kunde GmbH',
            'street' => 'Hauptstr. 5',
            'postal_code' => '54321',
            'city' => 'Hamburg',
            'country_code' => 'DE',
        ],
        'items' => [
            [
                'name' => 'Beratung',
                'quantity' => 1,
                'unit_code' => 'HUR',
                'price' => 100,
                'tax_rate' => 19,
            ],
        ],
    ],
);

$resource = $client->generateAndWait(
    $invoice,
    new PollOptions(maxAttempts: 30, intervalSeconds: 2),
);

echo "Final status: {$resource->status->value}\n";

if ($resource->isGenerated()) {
    $pdf = $client->downloadPdf($resource->invoiceId);
    file_put_contents(__DIR__ . '/invoice.pdf', $pdf);
    echo "PDF written to examples/invoice.pdf\n";
}
