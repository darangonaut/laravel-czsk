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
 * CZ provider nad verejným ARES REST API (bez autentifikácie).
 *
 * @see https://ares.gov.cz/swagger-ui/ — REST API verejných ekonomických subjektov
 */
class AresClient implements CompanyProvider
{
    /**
     * @param  array{base_url: string, timeout: int, retries: int}  $config
     */
    public function __construct(private array $config) {}

    public function country(): string
    {
        return 'CZ';
    }

    public function find(string $ico): CompanyData
    {
        $ico = Ico::make($ico)->value;

        try {
            $response = Http::baseUrl($this->config['base_url'])
                ->timeout((int) $this->config['timeout'])
                ->retry((int) $this->config['retries'], 200, throw: false)
                ->acceptJson()
                ->get("/ekonomicke-subjekty/{$ico}");
        } catch (ConnectionException $e) {
            throw LookupException::unavailable('ARES', $e->getMessage());
        }

        if ($response->status() === 404) {
            throw LookupException::notFound($ico);
        }

        if (! $response->successful()) {
            throw LookupException::unavailable('ARES', 'HTTP '.$response->status());
        }

        try {
            return $this->map($response->json());
        } catch (Throwable $e) {
            throw LookupException::unavailable('ARES', 'Neočakávaná odpoveď: '.$e->getMessage());
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function map(array $data): CompanyData
    {
        /** @var array<string, mixed> $sidlo */
        $sidlo = is_array($data['sidlo'] ?? null) ? $data['sidlo'] : [];

        return new CompanyData(
            ico: Ico::normalize((string) ($data['ico'] ?? '')),
            name: (string) ($data['obchodniJmeno'] ?? ''),
            dic: isset($data['dic']) ? (string) $data['dic'] : null,
            street: $this->street($sidlo),
            city: isset($sidlo['nazevObce']) ? (string) $sidlo['nazevObce'] : null,
            zip: isset($sidlo['psc']) ? str_pad((string) $sidlo['psc'], 5, '0', STR_PAD_LEFT) : null,
            country: 'CZ',
            legalForm: isset($data['pravniForma']) ? (string) $data['pravniForma'] : null,
            registeredAt: $this->date($data['datumVzniku'] ?? null),
            active: $this->isActive($data),
            source: 'ares',
        );
    }

    /**
     * Poskladá ulicu z čísel; fallback na textovú adresu.
     *
     * @param  array<string, mixed>  $sidlo
     */
    private function street(array $sidlo): ?string
    {
        if (! isset($sidlo['nazevUlice'])) {
            return isset($sidlo['textovaAdresa']) ? (string) $sidlo['textovaAdresa'] : null;
        }

        $house = trim(implode('/', array_filter([
            isset($sidlo['cisloDomovni']) ? (string) $sidlo['cisloDomovni'] : null,
            isset($sidlo['cisloOrientacni'])
                ? $sidlo['cisloOrientacni'].(isset($sidlo['cisloOrientacniPismeno']) ? (string) $sidlo['cisloOrientacniPismeno'] : '')
                : null,
        ])));

        return trim($sidlo['nazevUlice'].' '.$house);
    }

    private function date(mixed $value): ?DateTimeImmutable
    {
        if (! is_string($value) || $value === '') {
            return null;
        }

        $date = DateTimeImmutable::createFromFormat('Y-m-d', $value);

        return $date instanceof DateTimeImmutable ? $date->setTime(0, 0) : null;
    }

    /**
     * Subjekt je aktívny, ak je v obchodnom/živnostenskom registri stav AKTIVNI.
     *
     * @param  array<string, mixed>  $data
     */
    private function isActive(array $data): bool
    {
        $reg = $data['seznamRegistraci'] ?? null;
        if (! is_array($reg)) {
            return true;
        }

        foreach (['stavZdrojeVr', 'stavZdrojeRes', 'stavZdrojeRzp'] as $key) {
            if (($reg[$key] ?? null) === 'AKTIVNI') {
                return true;
            }
        }

        return false;
    }
}
