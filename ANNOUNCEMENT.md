# Announcement drafts — laravel-czsk v1.0.0

Repo: https://github.com/darangonaut/laravel-czsk
Packagist: https://packagist.org/packages/markuska/laravel-czsk

---

## X / Twitter

> 🇨🇿🇸🇰 Just released **laravel-czsk** — one package for Czech & Slovak business identifiers in Laravel.
>
> ✅ Validate IČO, DIČ, IČ DPH, rodné číslo, IBAN
> ✅ Generate IBAN from a domestic account number
> ✅ Company lookup via ARES (CZ) + Finstat/RPO (SK)
> ✅ Validation Rules (cs/sk/en), Eloquent casts, value objects
>
> Laravel 12/13 · PHP 8.2–8.4 · PHPStan L8
>
> composer require markuska/laravel-czsk
>
> https://github.com/darangonaut/laravel-czsk

*(Alternatíva po slovensky pre lokálne publikum):*

> Vydal som **laravel-czsk** — jeden balík na všetky CZ/SK identifikátory v Laraveli: IČO, DIČ, IČ DPH, rodné číslo, IBAN (+ generovanie z tuzemského účtu) a lookup firiem cez ARES/Finstat/RPO. Validačné pravidlá s prekladmi, Eloquent casty, value objekty. 🇨🇿🇸🇰

---

## r/laravel

**Title:** laravel-czsk — Czech & Slovak identifier validation + company lookup (IČO, DIČ, IBAN, ARES…)

**Body:**

I kept rewriting the same IČO/DIČ/IBAN validators across projects, and the existing packages were either CZ-only, validation-only, or abandoned — so I bundled it all into one well-tested package.

**Validation**
- IČO (modulo-11, CZ + SK), DIČ, IČ DPH, rodné číslo (with birth-date & gender extraction), IBAN (mod-97-10)
- IBAN **generation** from a domestic account number (`19-2000145399/0800` → `CZ65 0800 0000 1920 0014 5399`)
- Laravel Validation Rules with **cs / sk / en** messages
- Eloquent casts + immutable value objects

**Company lookup**
- CZ via the public **ARES** REST API (no key)
- SK via **Finstat** (API key) with automatic fallback to the free **RPO** API of the Slovak statistics office
- Caching, typed exceptions, country auto-detection

**Quality:** 54 Pest tests against real registry samples, PHPStan level 8, Pint, CI across PHP 8.2–8.4 × Laravel 12/13.

```bash
composer require markuska/laravel-czsk
```

```php
Ico::isValid('27074358');                       // true
Iban::fromString('19-2000145399/0800', 'CZ');   // CZ65 0800 0000 1920 0014 5399
RodneCislo::make('900101/1239')->birthDate;     // 1990-01-01
Czsk::company('27074358')->name;                // "Asseco Central Europe, a.s."
```

Repo: https://github.com/darangonaut/laravel-czsk — feedback & PRs welcome.

A note on accuracy: SK DIČ/IČ DPH has no officially published checksum, so by default only the format is validated (optional mod-11 behind a config flag); the authoritative source is always the Financial Administration registry. Details in the README.

---

## Laravel News (submit form: https://laravel-news.com/links/create)

**Title:** laravel-czsk: Czech & Slovak identifier validation and company lookup

**URL:** https://github.com/darangonaut/laravel-czsk

**Description:**

laravel-czsk is a Laravel package for Czech and Slovak business identifiers. It validates IČO, DIČ, IČ DPH, rodné číslo (birth number) and IBAN, generates IBANs from domestic account numbers, and looks up company data from the public ARES registry (CZ) and Finstat/RPO (SK). It ships Validation Rules with cs/sk/en messages, Eloquent casts, and immutable value objects. Tested with Pest against real registry samples, PHPStan level 8, supporting PHP 8.2–8.4 and Laravel 12/13.
