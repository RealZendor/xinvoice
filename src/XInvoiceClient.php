<?php

declare(strict_types=1);

namespace VentNet\XInvoice;

use Http\Discovery\Psr17FactoryDiscovery;
use Http\Discovery\Psr18ClientDiscovery;
use Psr\Http\Client\ClientExceptionInterface;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\StreamFactoryInterface;
use VentNet\XInvoice\Builder\InvoiceBuilder;
use VentNet\XInvoice\Exception\NotFoundException;
use VentNet\XInvoice\Exception\PollingTimeoutException;
use VentNet\XInvoice\Exception\TransportException;
use VentNet\XInvoice\Http\ResponseHandler;
use VentNet\XInvoice\Internal\Normalizer;
use VentNet\XInvoice\Query\ListInvoicesQuery;
use VentNet\XInvoice\Response\GenerateResult;
use VentNet\XInvoice\Response\InvoiceList;
use VentNet\XInvoice\Response\InvoiceResource;
use VentNet\XInvoice\Response\ReadinessResult;
use VentNet\XInvoice\Response\ValidationResponse;

/**
 * Client for the XInvoice API (https://api.xinvoice.net).
 *
 * The client is framework-agnostic: it relies on PSR-18 / PSR-17 abstractions
 * and auto-discovers an installed implementation. You may also inject your own.
 */
final class XInvoiceClient
{
    private readonly ResponseHandler $responseHandler;

    public function __construct(
        private readonly string $apiKey,
        private readonly ClientConfig $config = new ClientConfig(),
        private readonly ?ClientInterface $httpClient = null,
        private readonly ?RequestFactoryInterface $requestFactory = null,
        private readonly ?StreamFactoryInterface $streamFactory = null,
    ) {
        $this->responseHandler = new ResponseHandler();
    }

    /**
     * Convenience factory with the default production configuration.
     */
    public static function create(string $apiKey, ?ClientConfig $config = null): self
    {
        return new self($apiKey, $config ?? new ClientConfig());
    }

    /**
     * Generate an invoice.
     *
     * By default the API queues processing and returns a `queued` result with a
     * poll URL. Pass `$sync = true` to force synchronous processing in the same
     * request (`Prefer: respond-sync`).
     *
     * A synchronous request that produces blocking validation findings is NOT
     * thrown as an exception; it is returned as a {@see GenerateResult} with
     * `isFailed() === true` so callers can inspect `validation`.
     *
     * @param InvoiceBuilder|array<string, mixed>|string $payload
     */
    public function generate(InvoiceBuilder|array|string $payload, bool $sync = false): GenerateResult
    {
        $request = $this->jsonRequest('POST', $this->config->url('invoices/generate'), $this->resolvePayload($payload));

        if ($sync) {
            $request = $request->withHeader('Prefer', 'respond-sync');
        }

        $response = $this->send($request);
        $body = $this->responseHandler->decode($response);
        $status = $response->getStatusCode();

        // Sync processing can return 422/500 with a generated-document result
        // (validation findings or runtime failure). That is a GenerateResult,
        // not a request-validation error.
        if ($status < 400 || isset($body['invoice_id'])) {
            return GenerateResult::fromArray($body);
        }

        $this->responseHandler->throwForStatus($response, $body);

        // @codeCoverageIgnoreStart
        return GenerateResult::fromArray($body);
        // @codeCoverageIgnoreEnd
    }

    /**
     * Generate an invoice asynchronously and poll until it reaches a terminal state.
     *
     * @param InvoiceBuilder|array<string, mixed>|string $payload
     */
    public function generateAndWait(
        InvoiceBuilder|array|string $payload,
        ?PollOptions $options = null,
        bool $includePdf = false,
    ): InvoiceResource {
        $options ??= new PollOptions();
        $queued = $this->generate($payload, sync: false);

        $wait = $options->respectServerHint
            ? ($queued->nextPollAfterSeconds ?? $options->intervalSeconds)
            : $options->intervalSeconds;

        for ($attempt = 1; $attempt <= $options->maxAttempts; $attempt++) {
            $options->sleep($wait);

            $resource = $this->getInvoice($queued->invoiceId, $includePdf);

            if ($resource->isTerminal()) {
                return $resource;
            }

            $wait = $options->respectServerHint
                ? ($resource->nextPollAfterSeconds ?? $options->intervalSeconds)
                : $options->intervalSeconds;
        }

        throw PollingTimeoutException::forInvoice($queued->invoiceId, $options->maxAttempts);
    }

    /**
     * Validate an invoice given as JSON payload. This endpoint never stores data.
     *
     * @param InvoiceBuilder|array<string, mixed>|string $payload
     */
    public function validate(InvoiceBuilder|array|string $payload): ValidationResponse
    {
        $request = $this->jsonRequest('POST', $this->config->url('invoices/validate'), $this->resolvePayload($payload));

        return ValidationResponse::fromArray($this->responseHandler->decodeOrThrow($this->send($request)));
    }

    /**
     * Validate a raw XML invoice document.
     */
    public function validateXml(string $xml): ValidationResponse
    {
        $request = $this->rawRequest('POST', $this->config->url('invoices/validate'), $xml, 'application/xml');

        return ValidationResponse::fromArray($this->responseHandler->decodeOrThrow($this->send($request)));
    }

    /**
     * Validate a raw ZUGFeRD hybrid PDF (binary content).
     */
    public function validatePdf(string $pdfContent): ValidationResponse
    {
        $request = $this->rawRequest('POST', $this->config->url('invoices/validate'), $pdfContent, 'application/pdf');

        return ValidationResponse::fromArray($this->responseHandler->decodeOrThrow($this->send($request)));
    }

    /**
     * Validate a ZUGFeRD PDF passed as a base64 string inside a JSON envelope.
     */
    public function validatePdfBase64(string $pdfBase64): ValidationResponse
    {
        $request = $this->jsonRequest('POST', $this->config->url('invoices/validate'), ['pdf_base64' => $pdfBase64]);

        return ValidationResponse::fromArray($this->responseHandler->decodeOrThrow($this->send($request)));
    }

    /**
     * Retrieve a stored invoice by ID. Set `$includePdf` to receive inline
     * `pdf_base64` data when a stored PDF artifact exists.
     */
    public function getInvoice(string $id, bool $includePdf = false): InvoiceResource
    {
        $query = $includePdf ? ['include_pdf_data' => 1] : [];
        $request = $this->jsonRequest('GET', $this->config->url('invoices/' . rawurlencode($id)), null, $query);

        return InvoiceResource::fromArray($this->responseHandler->decodeOrThrow($this->send($request)));
    }

    /**
     * List stored invoices for the current API key.
     *
     * @param ListInvoicesQuery|array<string, mixed> $query
     */
    public function listInvoices(ListInvoicesQuery|array $query = []): InvoiceList
    {
        $params = $query instanceof ListInvoicesQuery
            ? $query->toArray()
            : ListInvoicesQuery::fromArray($query)->toArray();

        $request = $this->jsonRequest('GET', $this->config->url('invoices'), null, $params);

        return InvoiceList::fromArray($this->responseHandler->decodeOrThrow($this->send($request)));
    }

    /**
     * Download the stored PDF artifact for an invoice and return the raw bytes.
     *
     * @throws NotFoundException when no invoice or PDF artifact exists.
     */
    public function downloadPdf(string $id): string
    {
        $request = $this->jsonRequest('GET', $this->config->url('invoices/' . rawurlencode($id) . '/download-pdf'));
        $response = $this->send($request);

        if ($response->getStatusCode() < 400) {
            return (string) $response->getBody();
        }

        $this->responseHandler->throwForStatus($response, $this->responseHandler->decode($response));

        // @codeCoverageIgnoreStart
        return '';
        // @codeCoverageIgnoreEnd
    }

    /**
     * Public liveness probe. Returns true when the API responds with 2xx.
     */
    public function ping(): bool
    {
        $request = $this->jsonRequest('GET', $this->config->pingUrl());
        $status = $this->send($request)->getStatusCode();

        return $status >= 200 && $status < 300;
    }

    /**
     * Check whether validation runtime prerequisites are currently available.
     */
    public function readiness(): ReadinessResult
    {
        $request = $this->jsonRequest('GET', $this->config->url('health/readiness'));

        return ReadinessResult::fromArray($this->responseHandler->decode($this->send($request)));
    }

    /**
     * Resolve a payload input to an array, applying the default document format.
     *
     * @param InvoiceBuilder|array<string, mixed>|string $payload
     * @return array<string, mixed>
     */
    private function resolvePayload(InvoiceBuilder|array|string $payload): array
    {
        if ($payload instanceof InvoiceBuilder) {
            $data = $payload->toArray();
        } elseif (is_string($payload)) {
            $data = Normalizer::decodeJsonObject($payload);
        } else {
            $data = $payload;
        }

        if ($this->config->defaultDocumentFormat !== null && ! isset($data['document_format'])) {
            $data['document_format'] = $this->config->defaultDocumentFormat->value;
        }

        return $data;
    }

    /**
     * @param array<string, mixed>|null $json
     * @param array<string, scalar> $query
     */
    private function jsonRequest(string $method, string $url, ?array $json = null, array $query = []): RequestInterface
    {
        $request = $this->baseRequest($method, $url, $query);

        if ($json !== null) {
            $request = $request
                ->withHeader('Content-Type', 'application/json')
                ->withBody($this->streamFactory()->createStream(
                    json_encode($json, JSON_THROW_ON_ERROR),
                ));
        }

        return $request;
    }

    private function rawRequest(string $method, string $url, string $body, string $contentType): RequestInterface
    {
        return $this->baseRequest($method, $url)
            ->withHeader('Content-Type', $contentType)
            ->withBody($this->streamFactory()->createStream($body));
    }

    /**
     * @param array<string, scalar> $query
     */
    private function baseRequest(string $method, string $url, array $query = []): RequestInterface
    {
        if ($query !== []) {
            $url .= (str_contains($url, '?') ? '&' : '?') . http_build_query($query);
        }

        return $this->requestFactory()->createRequest($method, $url)
            ->withHeader('Authorization', 'Bearer ' . $this->apiKey)
            ->withHeader('Accept', 'application/json')
            ->withHeader('User-Agent', $this->config->userAgent);
    }

    private function send(RequestInterface $request): ResponseInterface
    {
        try {
            return $this->httpClient()->sendRequest($request);
        } catch (ClientExceptionInterface $exception) {
            throw new TransportException(
                'Failed to send request to the XInvoice API: ' . $exception->getMessage(),
                0,
                $exception,
            );
        }
    }

    private function httpClient(): ClientInterface
    {
        return $this->httpClient ?? Psr18ClientDiscovery::find();
    }

    private function requestFactory(): RequestFactoryInterface
    {
        return $this->requestFactory ?? Psr17FactoryDiscovery::findRequestFactory();
    }

    private function streamFactory(): StreamFactoryInterface
    {
        return $this->streamFactory ?? Psr17FactoryDiscovery::findStreamFactory();
    }
}
