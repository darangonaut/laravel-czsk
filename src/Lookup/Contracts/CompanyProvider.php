<?php

declare(strict_types=1);

namespace Markuska\Czsk\Lookup\Contracts;

use Markuska\Czsk\Exceptions\LookupException;
use Markuska\Czsk\Lookup\CompanyData;

interface CompanyProvider
{
    /**
     * Vyhľadá subjekt podľa IČO.
     *
     * @throws LookupException keď subjekt neexistuje alebo je zdroj nedostupný
     */
    public function find(string $ico): CompanyData;

    /**
     * Krajina, ktorú provider obsluhuje ("CZ" | "SK").
     */
    public function country(): string;
}
