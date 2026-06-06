<?php

declare(strict_types=1);

namespace VentNet\XInvoice\Builder;

use JsonSerializable;
use VentNet\XInvoice\Internal\Normalizer;

/**
 * Fluent builder for a seller or buyer party.
 *
 * It can be used in three ways:
 *
 *  1. Standalone, then passed to {@see InvoiceBuilder::seller()} / buyer():
 *     ```php
 *     $seller = new PartyBuilder();
 *     $seller->name('Muster GmbH')->vatId('DE123456789');
 *     $seller->address('Musterstr. 1', '12345', 'Berlin', 'DE');
 *     $invoice->seller($seller);
 *     ```
 *  2. Through a closure handed to {@see InvoiceBuilder::seller()}.
 *  3. Created from a plain array via {@see PartyBuilder::fromArray()}.
 */
final class PartyBuilder implements JsonSerializable
{
    /** @var array<string, mixed> */
    private array $data = [];

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $party = new self();
        $party->data = $data;

        return $party;
    }

    public function name(string $name): self
    {
        $this->data['name'] = $name;

        return $this;
    }

    public function companySupplement(?string $companySupplement): self
    {
        $this->data['company_supplement'] = $companySupplement;

        return $this;
    }

    public function vatId(?string $vatId): self
    {
        $this->data['vat_id'] = $vatId;

        return $this;
    }

    public function taxNumber(?string $taxNumber): self
    {
        $this->data['tax_number'] = $taxNumber;

        return $this;
    }

    public function street(string $street): self
    {
        $this->data['street'] = $street;

        return $this;
    }

    public function postalCode(string $postalCode): self
    {
        $this->data['postal_code'] = $postalCode;

        return $this;
    }

    public function city(string $city): self
    {
        $this->data['city'] = $city;

        return $this;
    }

    public function countryCode(string $countryCode): self
    {
        $this->data['country_code'] = $countryCode;

        return $this;
    }

    /**
     * Convenience setter for the full postal address in one call.
     */
    public function address(string $street, string $postalCode, string $city, string $countryCode): self
    {
        return $this
            ->street($street)
            ->postalCode($postalCode)
            ->city($city)
            ->countryCode($countryCode);
    }

    public function email(?string $email): self
    {
        $this->data['email'] = $email;

        return $this;
    }

    public function electronicAddressScheme(?string $scheme): self
    {
        $this->data['electronic_address_scheme'] = $scheme;

        return $this;
    }

    public function contactName(?string $contactName): self
    {
        $this->data['contact_name'] = $contactName;

        return $this;
    }

    public function contactEmail(?string $contactEmail): self
    {
        $this->data['contact_email'] = $contactEmail;

        return $this;
    }

    public function phone(?string $phone): self
    {
        $this->data['phone'] = $phone;

        return $this;
    }

    public function website(?string $website): self
    {
        $this->data['website'] = $website;

        return $this;
    }

    public function iban(?string $iban): self
    {
        $this->data['iban'] = $iban;

        return $this;
    }

    /**
     * Set an arbitrary field directly. Useful for fields added to the API
     * after this client was released.
     */
    public function set(string $key, mixed $value): self
    {
        $this->data[$key] = $value;

        return $this;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return Normalizer::withoutNull($this->data);
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
