<?php

declare(strict_types=1);

namespace VentNet\XInvoice\Builder;

use Closure;
use DateTimeInterface;
use JsonSerializable;
use VentNet\XInvoice\Enum\DocumentFormat;
use VentNet\XInvoice\Enum\DocumentProfile;
use VentNet\XInvoice\Internal\Normalizer;

/**
 * Fluent builder for the invoice payload sent to `generate` and `validate`.
 *
 * The payload can be assembled step by step, loaded from an array via
 * {@see InvoiceBuilder::fromArray()}, loaded from JSON via
 * {@see InvoiceBuilder::fromJson()}, or any mix of those.
 */
final class InvoiceBuilder implements JsonSerializable
{
    /** @var array<string, mixed> */
    private array $data = [];

    /** @var array<int, LineBuilder|array<string, mixed>> */
    private array $items = [];

    private PartyBuilder|null $seller = null;

    private PartyBuilder|null $buyer = null;

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $builder = new self();

        if (isset($data['seller']) && is_array($data['seller'])) {
            /** @var array<string, mixed> $seller */
            $seller = $data['seller'];
            $builder->seller(PartyBuilder::fromArray($seller));
            unset($data['seller']);
        }

        if (isset($data['buyer']) && is_array($data['buyer'])) {
            /** @var array<string, mixed> $buyer */
            $buyer = $data['buyer'];
            $builder->buyer(PartyBuilder::fromArray($buyer));
            unset($data['buyer']);
        }

        if (isset($data['items']) && is_array($data['items'])) {
            /** @var array<int, mixed> $items */
            $items = $data['items'];
            foreach ($items as $item) {
                if (is_array($item)) {
                    /** @var array<string, mixed> $item */
                    $builder->addInvoiceItem($item);
                }
            }
            unset($data['items']);
        }

        $builder->data = $data;

        return $builder;
    }

    /**
     * Load the payload from a JSON object string.
     */
    public static function fromJson(string $json): self
    {
        return self::fromArray(Normalizer::decodeJsonObject($json));
    }

    public function documentFormat(DocumentFormat|string $format): self
    {
        $this->data['document_format'] = Normalizer::enumValue($format);

        return $this;
    }

    public function documentProfile(DocumentProfile|string $profile): self
    {
        $this->data['document_profile'] = Normalizer::enumValue($profile);

        return $this;
    }

    public function invoiceNumber(string $invoiceNumber): self
    {
        $this->data['invoice_number'] = $invoiceNumber;

        return $this;
    }

    public function issueDate(DateTimeInterface|string $date): self
    {
        $this->data['issue_date'] = Normalizer::date($date);

        return $this;
    }

    public function dueDate(DateTimeInterface|string $date): self
    {
        $this->data['due_date'] = Normalizer::date($date);

        return $this;
    }

    public function deliveryDate(DateTimeInterface|string|null $date): self
    {
        $this->data['delivery_date'] = $date === null ? null : Normalizer::date($date);

        return $this;
    }

    public function buyerReference(?string $buyerReference): self
    {
        $this->data['buyer_reference'] = $buyerReference;

        return $this;
    }

    public function invoiceNote(?string $invoiceNote): self
    {
        $this->data['invoice_note'] = $invoiceNote;

        return $this;
    }

    public function orderReference(?string $orderReference): self
    {
        $this->data['order_reference'] = $orderReference;

        return $this;
    }

    public function paymentMeansCode(?string $paymentMeansCode): self
    {
        $this->data['payment_means_code'] = $paymentMeansCode;

        return $this;
    }

    public function paymentTermsNote(?string $paymentTermsNote): self
    {
        $this->data['payment_terms_note'] = $paymentTermsNote;

        return $this;
    }

    public function currency(string $currency): self
    {
        $this->data['currency'] = $currency;

        return $this;
    }

    public function invoiceTypeCode(?string $invoiceTypeCode): self
    {
        $this->data['invoice_type_code'] = $invoiceTypeCode;

        return $this;
    }

    /**
     * Logo URL for the generated ZUGFeRD PDF.
     */
    public function logoUrl(?string $logoUrl): self
    {
        if ($logoUrl === null) {
            unset($this->data['branding']);

            return $this;
        }

        $this->data['branding'] = ['logo_url' => $logoUrl];

        return $this;
    }

    /**
     * Set the seller party.
     *
     * Accepts a {@see PartyBuilder}, a plain array, or a closure receiving a
     * fresh {@see PartyBuilder}.
     *
     * @param PartyBuilder|array<string, mixed>|Closure(PartyBuilder): (PartyBuilder|void) $party
     */
    public function seller(PartyBuilder|array|Closure $party): self
    {
        $this->seller = $this->resolveParty($party);

        return $this;
    }

    /**
     * Set the buyer party. See {@see self::seller()} for accepted input.
     *
     * @param PartyBuilder|array<string, mixed>|Closure(PartyBuilder): (PartyBuilder|void) $party
     */
    public function buyer(PartyBuilder|array|Closure $party): self
    {
        $this->buyer = $this->resolveParty($party);

        return $this;
    }

    /**
     * Add a single invoice line item.
     *
     * Accepts a {@see LineBuilder}, a plain array, or a closure receiving a
     * fresh {@see LineBuilder}.
     *
     * @param LineBuilder|array<string, mixed>|Closure(LineBuilder): (LineBuilder|void) $item
     */
    public function addInvoiceItem(LineBuilder|array|Closure $item): self
    {
        if ($item instanceof Closure) {
            $line = new LineBuilder();
            $returned = $item($line);
            $this->items[] = $returned instanceof LineBuilder ? $returned : $line;

            return $this;
        }

        $this->items[] = $item;

        return $this;
    }

    /**
     * Alias of {@see self::addInvoiceItem()}.
     *
     * @param LineBuilder|array<string, mixed>|Closure(LineBuilder): (LineBuilder|void) $item
     */
    public function addItem(LineBuilder|array|Closure $item): self
    {
        return $this->addInvoiceItem($item);
    }

    /**
     * Add multiple invoice line items at once.
     *
     * @param iterable<LineBuilder|array<string, mixed>> $items
     */
    public function addItems(iterable $items): self
    {
        foreach ($items as $item) {
            $this->addInvoiceItem($item);
        }

        return $this;
    }

    /**
     * Set an arbitrary top-level field directly.
     */
    public function set(string $key, mixed $value): self
    {
        $this->data[$key] = $value;

        return $this;
    }

    /**
     * Build the final payload array sent to the API.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $payload = $this->data;

        if ($this->seller !== null) {
            $payload['seller'] = $this->seller->toArray();
        }

        if ($this->buyer !== null) {
            $payload['buyer'] = $this->buyer->toArray();
        }

        $payload['items'] = array_map(
            static fn (LineBuilder|array $item): array => $item instanceof LineBuilder
                ? $item->toArray()
                : Normalizer::withoutNull($item),
            $this->items,
        );

        return Normalizer::withoutNull($payload);
    }

    public function toJson(int $flags = 0): string
    {
        return json_encode($this->toArray(), $flags | JSON_THROW_ON_ERROR);
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }

    /**
     * @param PartyBuilder|array<string, mixed>|Closure(PartyBuilder): (PartyBuilder|void) $party
     */
    private function resolveParty(PartyBuilder|array|Closure $party): PartyBuilder
    {
        if ($party instanceof PartyBuilder) {
            return $party;
        }

        if (is_array($party)) {
            return PartyBuilder::fromArray($party);
        }

        $builder = new PartyBuilder();
        $returned = $party($builder);

        return $returned instanceof PartyBuilder ? $returned : $builder;
    }
}
