# laravel-czsk

[![CI](https://github.com/darangonaut/laravel-czsk/actions/workflows/ci.yml/badge.svg)](https://github.com/darangonaut/laravel-czsk/actions/workflows/ci.yml)
[![Latest Version](https://img.shields.io/packagist/v/markuska/laravel-czsk.svg)](https://packagist.org/packages/markuska/laravel-czsk)
[![License](https://img.shields.io/packagist/l/markuska/laravel-czsk.svg)](LICENSE)

Validácie a lookupy českých a slovenských identifikátorov pre Laravel — **IČO, DIČ,
IČ DPH, rodné číslo, IBAN** + vyhľadávanie firiem cez **ARES / Finstat / RPO**.

Jeden balík namiesto piatich polovičatých. Kontrolné algoritmy sú overené proti
reálnym vzorkám z verejných registrov (pozri `tests/`).

## Inštalácia

```bash
composer require markuska/laravel-czsk
```

> **Kým balík nie je na Packagiste**, nainštaluješ ho priamo z GitHubu ako VCS
> repozitár:
>
> ```bash
> composer config repositories.laravel-czsk vcs https://github.com/darangonaut/laravel-czsk
> composer require markuska/laravel-czsk:dev-main
> ```
>
> Po vydaní na Packagiste stačí repozitár odobrať
> (`composer config --unset repositories.laravel-czsk`) a prejsť na `^1.0`.

Package sa autoregistruje (Laravel package discovery). Voliteľne publikuj config:

```bash
php artisan vendor:publish --tag=czsk-config
```

Podporované: **PHP 8.2–8.4**, **Laravel 12 & 13** (Laravel 13 vyžaduje PHP 8.3+).

## Validácia

### Validation Rules

```php
use Markuska\Czsk\Rules\{ValidIco, ValidDic, ValidIcDph, ValidRc, ValidIban};

$request->validate([
    'ico'   => ['required', new ValidIco],
    'dic'   => ['nullable', new ValidDic('CZ')],
    'vat'   => ['nullable', new ValidIcDph],
    'rc'    => ['nullable', new ValidRc],
    'iban'  => ['required', new ValidIban(['CZ', 'SK'])], // obmedzenie krajín
]);
```

Chybové hlášky sú preložené do **cs / sk / en** (riadia sa `app()->getLocale()`).

### Value objects (mimo validátora)

```php
use Markuska\Czsk\ValueObjects\{Ico, Iban, RodneCislo};

Ico::isValid('27074358');          // true
Ico::make('6947')->value;          // '00006947' (doplnené vodiace nuly)
Ico::make('27074358')->formatted(); // '270 743 58'

$rc = RodneCislo::make('900101/1239');
$rc->birthDate->format('Y-m-d');   // '1990-01-01'
$rc->gender;                       // 'male'
$rc->age();                        // vek dnes

// IBAN: validácia aj generovanie z tuzemského účtu
Iban::isValid('CZ65 0800 0000 1920 0014 5399');        // true (medzery OK)
Iban::fromString('19-2000145399/0800', 'CZ')->value;   // 'CZ6508000000192000145399'
Iban::fromBankAccount('1100', '', '2628740028', 'SK'); // SK IBAN
```

Každý value object má `make()` (vyhodí `InvalidIdentifierException`) aj tichý
`tryMake()` (vráti `null`).

### Eloquent casts

```php
use Markuska\Czsk\Casts\{AsIco, AsIban};

class Supplier extends Model
{
    protected $casts = [
        'ico'  => AsIco::class,
        'iban' => AsIban::class,
    ];
}

$supplier->ico;            // Ico value object
$supplier->ico->formatted();
// v DB sa ukladá normalizovaná hodnota; nevalidná hodnota pri zápise vyhodí výnimku
```

## Company lookup

```php
use Markuska\Czsk\Facades\Czsk;

$company = Czsk::company('27074358');   // auto-detekcia CZ/SK + cache
$company->name;          // 'Asseco Central Europe, a.s.'
$company->fullAddress(); // 'Budějovická 778/3a, 14000 Praha'
$company->dic;           // 'CZ27074358'
$company->active;        // true
$company->source;        // 'ares'

Czsk::companyCz('27074358'); // explicitne ARES
Czsk::companySk('35697270'); // explicitne SK (Finstat ak je kľúč, inak RPO)
```

- **CZ** → verejné [ARES REST API](https://ares.gov.cz/swagger-ui/) (bez kľúča).
- **SK** → [Finstat](https://www.finstat.sk/api) (platený kľúč v configu), s automatickým
  fallbackom na verejné RPO API Štatistického úradu SR (`https://api.statistics.sk/rpo/v1`, bez kľúča).

Výsledky sa cachujú (default 24 h, ukladá sa len pole — nie value object). Konfig:

```env
CZSK_DEFAULT_COUNTRY=CZ
CZSK_CACHE_TTL=86400
CZSK_FINSTAT_API_KEY=...
CZSK_FINSTAT_PRIVATE_KEY=...
```

## Why this package vs. alternatives

| | `laravel-czsk` | rôzne `*/ico-validator` | `h4kuna/ares` |
|---|---|---|---|
| IČO / DIČ / IČ DPH / RČ / IBAN | ✅ všetko | väčšinou len IČO | čiastočne |
| CZ **aj** SK | ✅ | obvykle len CZ | len CZ |
| Laravel Rules + preklady (cs/sk/en) | ✅ | ✗ | ✗ |
| Eloquent casts + value objects | ✅ | ✗ | ✗ |
| Company lookup (ARES + SK fallback) | ✅ | ✗ | ARES only |
| PHPStan level 8, Pest, CI matrix | ✅ | rôzne | rôzne |

## Poznámky k presnosti

- **IČO** používa kontrolný modulo-11 algoritmus spoločný pre CZ aj SK — krajinu
  preto **nemožno** spoľahlivo odvodiť zo samotného IČO.
- **Rodné číslo** rešpektuje historickú výnimku zvyšku 10 (10-miestne RČ od r. 1954),
  +50/+20/+70 pre pohlavie a storočie do r. 2053.
- **SK DIČ / IČ DPH** nemá oficiálne publikovaný kontrolný algoritmus; štandardne sa
  overuje len formát. Mod-11 checksum zapneš cez `CZSK_STRICT_DIC=true`. Autoritatívne
  je vždy overenie v registri Finančnej správy SR.

## Vývoj

```bash
composer test       # Pest
composer analyse    # PHPStan level 8
composer format     # Pint
composer rector     # Rector (dry-run)
```

## Licencia

MIT © [Peter Markuška](https://markuska.cz)
