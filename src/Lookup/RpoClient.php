<?php

declare(strict_types=1);

namespace Markuska\Czsk\Lookup;

use DateTimeImmutable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Markuska\Czsk\Exceptions\LookupException;
use Markuska\Czsk\Lookup\Contracts\CompanyProvider;
use Markuska\Czsk\ValueObjects\Ico;
use Throwable;

/**
 * SK provider nad verejným RPO API Štatistického úradu SR (zadarmo, bez kľúča).
 * Slúži ako fallback, keď nie je nakonfigurovaný Finstat — robustnejší než
 * scrapovanie ORSR.
 *
 * @see https://api.statistics.sk/rpo/v1/ — Register právnických osôb
 */
class RpoClient implements CompanyProvider
{
    /**
     * @param  array{base_url?: string, timeout?: int}  $config
     */
    public function __construct(private array $config = []) {}

    public function country(): string
    {
        return 'SK';
    }

    public function find(string $ico): CompanyData
    {
        $ico = Ico::make($ico)->value;
        $baseUrl = $this->config['base_url'] ?? 'https://api.statistics.sk/rpo/v1';

        try {
            $response = Http::baseUrl($baseUrl)
                ->timeout($this->config['timeout'] ?? 10)
                ->retry(2, 200, throw: false)
                ->acceptJson()
                ->get('/search', ['identifier' => $ico]);
        } catch (ConnectionException $e) {
            throw LookupException::unavailable('RPO', $e->getMessage());
        }

        if (! $response->successful()) {
            throw LookupException::unavailable('RPO', 'HTTP '.$response->status());
        }

        $results = $response->json('results');
        if (! is_array($results) || $results === []) {
            throw LookupException::notFound($ico);
        }

        try {
            return $this->map($results[0], $ico);
        } catch (Throwable $e) {
            throw LookupException::unavailable('RPO', 'Neočakávaná odpoveď: '.$e->getMessage());
        }
    }

    /**
     * @param  array<string, mixed>  $entity
     */
    private function map(array $entity, string $ico): CompanyData
    {
        $name = $this->current($entity['fullNames'] ?? [])['value'] ?? '';
        $address = $this->current($entity['addresses'] ?? []);
        $termination = $entity['termination'] ?? null;

        $zip = null;
        if (isset($address['postalCodes'][0])) {
            $zip = str_replace(' ', '', (string) $address['postalCodes'][0]);
        }

        return new CompanyData(
            ico: $ico,
            name: (string) $name,
            dic: null, // RPO DIČ nezverejňuje
            street: isset($address['street'])
                ? trim($address['street'].' '.($address['buildingNumber'] ?? ''))
                : null,
            city: isset($address['municipality']['value']) ? (string) $address['municipality']['value'] : null,
            zip: $zip,
            country: 'SK',
            legalForm: $this->legalForm($entity['legalForms'] ?? null),
            // RPO vracia dátum vzniku ako reťazec "YYYY-MM-DD".
            registeredAt: $this->date($entity['establishment'] ?? null),
            active: $termination === null,
            source: 'rpo',
        );
    }

    /**
     * Vyberie aktuálne platný záznam z časovo verzionovaného poľa
     * (preferuje ten bez validTo, inak posledný).
     *
     * @return array<string, mixed>
     */
    private function current(mixed $items): array
    {
        if (! is_array($items) || $items === []) {
            return [];
        }

        foreach ($items as $item) {
            if (is_array($item) && ! isset($item['validTo'])) {
                return $item;
            }
        }

        $last = end($items);

        return is_array($last) ? $last : [];
    }

    /**
     * legalForms[].value je v RPO objekt {code, value}; vráti textový názov.
     */
    private function legalForm(mixed $legalForms): ?string
    {
        $value = $this->current($legalForms)['value'] ?? null;

        if (is_array($value)) {
            $value = $value['value'] ?? null;
        }

        return is_string($value) ? $value : null;
    }

    private function date(mixed $value): ?DateTimeImmutable
    {
        if (! is_string($value) || $value === '') {
            return null;
        }

        $date = DateTimeImmutable::createFromFormat('Y-m-d', substr($value, 0, 10));

        return $date instanceof DateTimeImmutable ? $date->setTime(0, 0) : null;
    }
}
