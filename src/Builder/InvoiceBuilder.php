<?php

declare(strict_types=1);

namespace VentNet\XInvoice\Builder;

use Closure;
use DateTimeInterface;
use JsonSerializable;
use VentNet\XInvoice\Enum\DocumentFormat;
use VentNet\XInvoice\Enum\DocumentProfile;
use VentNet\XInvoice\Enum\InvoiceTypeCode;
use VentNet\XInvoice\Enum\VatCategoryCode;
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

    /** @var array<int, AllowanceBuilder|array<string, mixed>> */
    private array $allowances = [];

    /** @var array<int, PrecedingInvoiceReferenceBuilder|array<string, mixed>> */
    private array $precedingInvoiceReferences = [];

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

        if (isset($data['allowances']) && is_array($data['allowances'])) {
            /** @var array<int, mixed> $allowances */
            $allowances = $data['allowances'];
            foreach ($allowances as $allowance) {
                if (is_array($allowance)) {
                    /** @var array<string, mixed> $allowance */
                    $builder->addAllowance($allowance);
                }
            }
            unset($data['allowances']);
        }

        if (isset($data['preceding_invoice_references']) && is_array($data['preceding_invoice_references'])) {
            /** @var array<int, mixed> $precedingInvoiceReferences */
            $precedingInvoiceReferences = $data['preceding_invoice_references'];
            foreach ($precedingInvoiceReferences as $reference) {
                if (is_array($reference)) {
                    /** @var array<string, mixed> $reference */
                    $builder->addPrecedingInvoiceReference($reference);
                }
            }
            unset($data['preceding_invoice_references']);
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

    /**
     * Set one VAT category for all invoice lines and document-level allowances.
     */
    public function taxCategory(VatCategoryCode|string|null $taxCategory): self
    {
        $this->data['tax_category'] = $taxCategory === null
            ? null
            : Normalizer::enumValue($taxCategory);

        return $this;
    }

    /**
     * VAT exemption or reverse-charge reason text for the VAT breakdown (BT-120).
     */
    public function taxExemptionReason(?string $reason): self
    {
        $this->data['tax_exemption_reason'] = $reason;

        return $this;
    }

    /**
     * VAT exemption or reverse-charge reason code for the VAT breakdown (BT-121).
     */
    public function taxExemptionReasonCode(?string $reasonCode): self
    {
        $this->data['tax_exemption_reason_code'] = $reasonCode;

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

    public function invoiceTypeCode(InvoiceTypeCode|string|null $invoiceTypeCode): self
    {
        $this->data['invoice_type_code'] = $invoiceTypeCode === null
            ? null
            : Normalizer::enumValue($invoiceTypeCode);

        return $this;
    }

    /**
     * Logo URL for the generated ZUGFeRD PDF.
     *
     * Logo and letterhead PDF are mutually exclusive: the letterhead takes
     * precedence, so the logo is ignored while a letterhead is configured.
     */
    public function logoUrl(?string $logoUrl): self
    {
        if ($logoUrl !== null && $this->hasLetterhead()) {
            return $this;
        }

        return $this->setBrandingKey('logo_url', $logoUrl);
    }

    /**
     * URL of a PDF used as an empty letterhead (Briefkopf) for the generated
     * ZUGFeRD PDF. The invoice is printed on top of this background, on the first
     * page only. Mutually exclusive with {@see self::letterheadPdfBase64()} and
     * takes precedence over a logo (the logo is dropped).
     */
    public function letterheadUrl(?string $letterheadUrl): self
    {
        if ($letterheadUrl !== null) {
            $this->setBrandingKey('letterhead_pdf_base64', null);
            $this->setBrandingKey('logo_url', null);
        }

        return $this->setBrandingKey('letterhead_pdf_url', $letterheadUrl);
    }

    /**
     * Base64-encoded PDF used as an empty letterhead (Briefkopf).
     * Mutually exclusive with {@see self::letterheadUrl()} and takes precedence
     * over a logo (the logo is dropped).
     */
    public function letterheadPdfBase64(?string $base64): self
    {
        if ($base64 !== null) {
            $this->setBrandingKey('letterhead_pdf_url', null);
            $this->setBrandingKey('logo_url', null);
        }

        return $this->setBrandingKey('letterhead_pdf_base64', $base64);
    }

    /**
     * Convenience helper: load a letterhead PDF from raw binary content.
     */
    public function letterheadPdf(string $pdfContents): self
    {
        return $this->letterheadPdfBase64(base64_encode($pdfContents));
    }

    /**
     * Convenience helper: load a letterhead PDF from a file path.
     */
    public function letterheadPdfFromFile(string $path): self
    {
        $contents = file_get_contents($path);

        if ($contents === false) {
            throw new \VentNet\XInvoice\Exception\InvalidArgumentException(
                sprintf('Unable to read letterhead PDF file: %s', $path),
            );
        }

        return $this->letterheadPdf($contents);
    }

    /**
     * Optional content margins (in mm) so the invoice content does not overlap
     * the letterhead.
     */
    public function letterheadMargins(float $top, float $right, float $bottom, float $left): self
    {
        return $this->setBrandingKey('letterhead_margins', [
            'top' => $top,
            'right' => $right,
            'bottom' => $bottom,
            'left' => $left,
        ]);
    }

    /**
     * Whether the seller block is printed in the visual PDF when a letterhead is
     * used. Only evaluated when a letterhead is set; ignored otherwise. The seller
     * block is suppressed by default when a letterhead is used. Never affects the XML.
     */
    public function printSellerAddress(bool $printSellerAddress = true): self
    {
        $this->data['print_seller_address'] = $printSellerAddress;

        return $this;
    }

    /**
     * Whether a letterhead PDF (URL or base64) is currently configured.
     */
    private function hasLetterhead(): bool
    {
        if (! isset($this->data['branding']) || ! is_array($this->data['branding'])) {
            return false;
        }

        /** @var array<string, mixed> $branding */
        $branding = $this->data['branding'];

        return ($branding['letterhead_pdf_url'] ?? null) !== null
            || ($branding['letterhead_pdf_base64'] ?? null) !== null;
    }

    /**
     * Sets or removes a single key inside the branding object without discarding
     * other branding keys.
     */
    private function setBrandingKey(string $key, mixed $value): self
    {
        /** @var array<string, mixed> $branding */
        $branding = isset($this->data['branding']) && is_array($this->data['branding'])
            ? $this->data['branding']
            : [];

        if ($value === null) {
            unset($branding[$key]);
        } else {
            $branding[$key] = $value;
        }

        if ($branding === []) {
            unset($this->data['branding']);
        } else {
            $this->data['branding'] = $branding;
        }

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
     * Add a document-level allowance (EN16931 BG-20).
     *
     * Accepts an {@see AllowanceBuilder}, a plain array, or a closure receiving a
     * fresh {@see AllowanceBuilder}.
     *
     * @param AllowanceBuilder|array<string, mixed>|Closure(AllowanceBuilder): (AllowanceBuilder|void) $allowance
     */
    public function addAllowance(AllowanceBuilder|array|Closure $allowance): self
    {
        if ($allowance instanceof Closure) {
            $builder = new AllowanceBuilder();
            $returned = $allowance($builder);
            $this->allowances[] = $returned instanceof AllowanceBuilder ? $returned : $builder;

            return $this;
        }

        $this->allowances[] = $allowance;

        return $this;
    }

    /**
     * Add a preceding invoice reference (EN16931 BG-3).
     *
     * Accepts a {@see PrecedingInvoiceReferenceBuilder}, a plain array, or a
     * closure receiving a fresh {@see PrecedingInvoiceReferenceBuilder}.
     *
     * @param PrecedingInvoiceReferenceBuilder|array<string, mixed>|Closure(PrecedingInvoiceReferenceBuilder): (PrecedingInvoiceReferenceBuilder|void) $reference
     */
    public function addPrecedingInvoiceReference(
        PrecedingInvoiceReferenceBuilder|array|Closure $reference,
    ): self {
        if ($reference instanceof Closure) {
            $builder = new PrecedingInvoiceReferenceBuilder();
            $returned = $reference($builder);
            $this->precedingInvoiceReferences[] = $returned instanceof PrecedingInvoiceReferenceBuilder
                ? $returned
                : $builder;

            return $this;
        }

        $this->precedingInvoiceReferences[] = $reference;

        return $this;
    }

    /**
     * Add a preceding invoice by invoice number and optional issue date.
     */
    public function precedingInvoiceReference(
        string $invoiceNumber,
        DateTimeInterface|string|null $issueDate = null,
    ): self {
        return $this->addPrecedingInvoiceReference(
            (new PrecedingInvoiceReferenceBuilder())
                ->invoiceNumber($invoiceNumber)
                ->issueDate($issueDate),
        );
    }

    /**
     * Already paid / prepaid amount deducted from the payable total (EN16931 BT-113).
     */
    public function prepaidAmount(float|int|null $amount): self
    {
        $this->data['prepaid_amount'] = $amount;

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

        if ($this->allowances !== []) {
            $payload['allowances'] = array_map(
                static fn (AllowanceBuilder|array $allowance): array => $allowance instanceof AllowanceBuilder
                    ? $allowance->toArray()
                    : Normalizer::withoutNull($allowance),
                $this->allowances,
            );
        }

        if ($this->precedingInvoiceReferences !== []) {
            $payload['preceding_invoice_references'] = array_map(
                static fn (PrecedingInvoiceReferenceBuilder|array $reference): array => $reference instanceof PrecedingInvoiceReferenceBuilder
                    ? $reference->toArray()
                    : Normalizer::withoutNull($reference),
                $this->precedingInvoiceReferences,
            );
        }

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
