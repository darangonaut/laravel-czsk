<?php

declare(strict_types=1);

namespace Markuska\Czsk\Facades;

use Illuminate\Support\Facades\Facade;
use Markuska\Czsk\Lookup\CompanyData;
use Markuska\Czsk\ValueObjects\Dic;
use Markuska\Czsk\ValueObjects\Iban;
use Markuska\Czsk\ValueObjects\IcDph;
use Markuska\Czsk\ValueObjects\Ico;
use Markuska\Czsk\ValueObjects\RodneCislo;

/**
 * @method static Ico ico(string $value)
 * @method static Iban iban(string $value)
 * @method static RodneCislo rodneCislo(string $value)
 * @method static Dic dic(string $value, ?string $country = null)
 * @method static IcDph icDph(string $value)
 * @method static CompanyData company(string $ico, ?string $country = null)
 * @method static CompanyData companyCz(string $ico)
 * @method static CompanyData companySk(string $ico)
 *
 * @see \Markuska\Czsk\Czsk
 */
class Czsk extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \Markuska\Czsk\Czsk::class;
    }
}
