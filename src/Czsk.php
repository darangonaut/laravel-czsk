<?php

declare(strict_types=1);

namespace Markuska\Czsk;

use Illuminate\Contracts\Cache\Repository as CacheRepository;
use Markuska\Czsk\Exceptions\LookupException;
use Markuska\Czsk\Lookup\AresClient;
use Markuska\Czsk\Lookup\CompanyData;
use Markuska\Czsk\Lookup\Contracts\CompanyProvider;
use Markuska\Czsk\Lookup\FinstatClient;
use Markuska\Czsk\Lookup\RpoClient;
use Markuska\Czsk\ValueObjects\Dic;
use Markuska\Czsk\ValueObjects\Iban;
use Markuska\Czsk\ValueObjects\IcDph;
use Markuska\Czsk\ValueObjects\Ico;
use Markuska\Czsk\ValueObjects\RodneCislo;

/**
 * Vstupný bod packageu — fasáda nad validáciami aj company lookupom.
 */
class Czsk
{
    /**
     * @param  array<string, mixed>  $config
     */
    public function __construct(
        private AresClient $ares,
        private FinstatClient $finstat,
        private RpoClient $rpo,
        private CacheRepository $cache,
        private array $config,
    ) {}

    /* ----------------------------------------------------------------------
     | Value objekty
     * -------------------------------------------------------------------- */

    public function ico(string $value): Ico
    {
        return Ico::make($value);
    }

    public function iban(string $value): Iban
    {
        return Iban::make($value);
    }

    public function rodneCislo(string $value): RodneCislo
    {
        return RodneCislo::make($value);
    }

    public function dic(string $value, ?string $country = null): Dic
    {
        return Dic::make(
            $value,
            $country ?? $this->config['default_country'] ?? 'CZ',
            (bool) ($this->config['validation']['strict_dic_checksum'] ?? false),
        );
    }

    public function icDph(string $value): IcDph
    {
        return IcDph::make($value, (bool) ($this->config['validation']['strict_dic_checksum'] ?? false));
    }

    /* ----------------------------------------------------------------------
     | Company lookup
     * -------------------------------------------------------------------- */

    /**
     * Vyhľadá subjekt podľa IČO s automatickou detekciou krajiny.
     *
     * Keďže CZ a SK IČO majú zhodný formát, krajinu nemožno určiť z čísla.
     * Použije sa $country, inak default_country; pri nenájdení sa skúsi
     * druhá krajina ako fallback.
     */
    public function company(string $ico, ?string $country = null): CompanyData
    {
        $ico = Ico::make($ico)->value;
        $primary = strtoupper($country ?? (string) ($this->config['default_country'] ?? 'CZ'));

        try {
            return $this->lookup($ico, $primary);
        } catch (LookupException $e) {
            // Auto-detekcia: skús druhú krajinu, len ak pôvodná nebola zadaná.
            if ($country === null) {
                $secondary = $primary === 'CZ' ? 'SK' : 'CZ';

                try {
                    return $this->lookup($ico, $secondary);
                } catch (LookupException) {
                    // padni na pôvodnú chybu
                }
            }

            throw $e;
        }
    }

    public function companyCz(string $ico): CompanyData
    {
        return $this->lookup(Ico::make($ico)->value, 'CZ');
    }

    public function companySk(string $ico): CompanyData
    {
        return $this->lookup(Ico::make($ico)->value, 'SK');
    }

    private function lookup(string $ico, string $country): CompanyData
    {
        $provider = $this->providerFor($country);

        $cacheConf = $this->config['lookup']['cache'] ?? [];
        if (! ($cacheConf['enabled'] ?? true)) {
            return $provider->find($ico);
        }

        $key = ($cacheConf['prefix'] ?? 'czsk:company:').$country.':'.$ico;

        // Cache iba pole (primitíva), nie value object — refetch cez fromArray.
        $data = $this->cache->remember(
            $key,
            (int) ($cacheConf['ttl'] ?? 86400),
            fn (): array => $provider->find($ico)->toArray(),
        );

        return $this->hydrate($data);
    }

    private function providerFor(string $country): CompanyProvider
    {
        if (strtoupper($country) === 'SK') {
            return $this->finstat->isConfigured() ? $this->finstat : $this->rpo;
        }

        return $this->ares;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function hydrate(array $data): CompanyData
    {
        return new CompanyData(
            ico: (string) $data['ico'],
            name: (string) $data['name'],
            dic: $data['dic'] ?? null,
            street: $data['street'] ?? null,
            city: $data['city'] ?? null,
            zip: $data['zip'] ?? null,
            country: (string) ($data['country'] ?? 'CZ'),
            legalForm: $data['legal_form'] ?? null,
            registeredAt: isset($data['registered_at'])
                ? (\DateTimeImmutable::createFromFormat('Y-m-d', $data['registered_at']) ?: null)
                : null,
            active: (bool) ($data['active'] ?? true),
            source: (string) ($data['source'] ?? 'ares'),
        );
    }
}
