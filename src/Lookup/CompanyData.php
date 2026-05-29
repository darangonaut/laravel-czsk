<?php

declare(strict_types=1);

namespace Markuska\Czsk\Lookup;

use DateTimeImmutable;
use JsonSerializable;

/**
 * Znormalizovaný výstup company lookupu, nezávislý od zdroja (ARES/Finstat/ORSR).
 */
final readonly class CompanyData implements JsonSerializable
{
    public function __construct(
        public string $ico,
        public string $name,
        public ?string $dic = null,
        public ?string $street = null,
        public ?string $city = null,
        public ?string $zip = null,
        public string $country = 'CZ',
        public ?string $legalForm = null,
        public ?DateTimeImmutable $registeredAt = null,
        public bool $active = true,
        public string $source = 'ares',
    ) {}

    /**
     * Jednoriadková adresa.
     */
    public function fullAddress(): string
    {
        return implode(', ', array_filter([
            $this->street,
            trim(($this->zip ?? '').' '.($this->city ?? '')) ?: null,
        ]));
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'ico' => $this->ico,
            'name' => $this->name,
            'dic' => $this->dic,
            'street' => $this->street,
            'city' => $this->city,
            'zip' => $this->zip,
            'country' => $this->country,
            'legal_form' => $this->legalForm,
            'registered_at' => $this->registeredAt?->format('Y-m-d'),
            'active' => $this->active,
            'source' => $this->source,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
