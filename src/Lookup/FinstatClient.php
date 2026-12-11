<?php

declare(strict_types=1);

namespace Markuska\Czsk\Lookup;

use DateTimeImmutable;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Markuska\Czsk\Exceptions\LookupException;
use Markuska\Czsk\Lookup\Contracts\CompanyProvider;
use Markuska\Czsk\ValueObjects\Ico;
use SimpleXMLElement;
use Throwable;

/**
 * SK provider nad Finstat API v3 (vyžaduje platený API kľúč + privátny kľúč).
 *
 * Podpis požiadavky podľa oficiálneho Finstat klienta (ComputeVerificationHash):
 *   Hash = hex( sha256( "SomeSalt+{apiKey}+{privateKey}++{ico}+ended" ) )
 *
 * Pozn.: integráciu treba overiť proti reálnemu kľúču — bez neho je dostupná
 * len cesta „not configured". Mapovanie je preto defenzívne.
 */
class FinstatClient implements CompanyProvider
{
    /**
     * @param  array{api_key: ?string, private_key: ?string, base_url: string, timeout: int}  $config
     */
    public function __construct(private array $config) {}

    public function country(): string
    {
        return 'SK';
    }

    public function isConfigured(): bool
    {
        return ! empty($this->config['api_key']) && ! empty($this->config['private_key']);
    }

    public function find(string $ico): CompanyData
    {
        if (! $this->isConfigured()) {
            throw LookupException::notConfigured('Finstat');
        }

        $ico = Ico::make($ico)->value;
        $apiKey = (string) $this->config['api_key'];
        $hash = self::verificationHash($apiKey, (string) $this->config['private_key'], $ico);

        try {
            $response = Http::baseUrl($this->config['base_url'])
                ->timeout((int) $this->config['timeout'])
                ->asForm()
                ->post('/detail', [
                    'ico' => $ico,
                    'apiKey' => $apiKey,
                    'Hash' => $hash,
                    'StationId' => 'laravel-czsk',
                    'StationName' => 'laravel-czsk',
                ]);
        } catch (ConnectionException $e) {
            throw LookupException::unavailable('Finstat', $e->getMessage());
        }

        if ($response->status() === 404) {
            throw LookupException::notFound($ico);
        }

        if (! $response->successful()) {
            throw LookupException::unavailable('Finstat', 'HTTP '.$response->status());
        }

        return $this->map($response->body(), $ico);
    }

    /**
     * Overovací hash požiadavky — hex SHA-256, rovnako ako oficiálny klient.
     */
    public static function verificationHash(string $apiKey, string $privateKey, string $parameter): string
    {
        return hash('sha256', sprintf('SomeSalt+%s+%s++%s+ended', $apiKey, $privateKey, $parameter));
    }

    private function map(string $body, string $ico): CompanyData
    {
        try {
            $xml = new SimpleXMLElement($body);
        } catch (Throwable $e) {
            throw LookupException::unavailable('Finstat', 'Neparsovateľná XML odpoveď.');
        }

        $get = static fn (string $key): ?string => isset($xml->{$key}) && (string) $xml->{$key} !== ''
            ? (string) $xml->{$key}
            : null;

        $registered = $get('Created');

        return new CompanyData(
            ico: $ico,
            name: $get('Name') ?? '',
            dic: $get('Dic'),
            street: $get('Street') !== null ? trim($get('Street').' '.($get('StreetNumber') ?? '')) : null,
            city: $get('City'),
            zip: $get('ZipCode'),
            country: 'SK',
            legalForm: $get('LegalFormCode'),
            registeredAt: $registered !== null
                ? (DateTimeImmutable::createFromFormat('Y-m-d\TH:i:s', substr($registered, 0, 19)) ?: null)
                : null,
            // SuspendedAsPerson je "true"/"false", Cancelled je dátum zániku.
            active: $get('SuspendedAsPerson') !== 'true' && $get('Cancelled') === null,
            source: 'finstat',
        );
    }
}
