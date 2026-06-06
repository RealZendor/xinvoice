<?php

declare(strict_types=1);

/**
 * Validate invoice JSON and raw XML without storing anything.
 *
 * Run with:  API_KEY=xr_xxx.yyy php examples/validate.php
 */

require __DIR__ . '/../vendor/autoload.php';

use VentNet\XInvoice\XInvoiceClient;

$apiKey = getenv('API_KEY') ?: 'xr_your-key-id.your-secret';

$client = XInvoiceClient::create($apiKey);

$response = $client->validate(
    [
        'invoice_number' => 'RE-2026-VAL-001',
        'issue_date' => '2026-04-07',
        'due_date' => '2026-04-21',
        'currency' => 'EUR',
        'seller' => [
            'name' => 'Muster GmbH',
            'vat_id' => 'DE123456789',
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
                'name' => 'Webentwicklung',
                'quantity' => 10,
                'unit_code' => 'HUR',
                'price' => 100,
                'tax_rate' => 19,
            ],
        ],
    ]
);

echo $response->isValid() 
    ? "JSON invoice is valid.\n" 
    : "JSON invoice has findings.\n";

foreach ($response->validation()->errors() as $error) {
    echo "  - [{$error->source}] {$error->message}\n";
}

// Validate raw XML directly:
$xmlResponse = $client->validateXml(
    file_get_contents(__DIR__ . '/invoice.xml') ?: '<Invoice/>'
);
echo $xmlResponse->isValid() ? "XML is valid.\n" : "XML has findings.\n";
