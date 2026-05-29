<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| laravel-czsk — spustiteľné demo
|--------------------------------------------------------------------------
|
| Value objekty fungujú aj mimo Laravelu (žiadny container netreba), takže
| toto demo spustíš priamo:
|
|     composer install
|     php examples/demo.php
|
| Company lookup (Czsk::company()) vyžaduje bežiacu Laravel aplikáciu —
| pozri examples/LaravelUsage.php.
|
*/

require __DIR__.'/../vendor/autoload.php';

use Markuska\Czsk\ValueObjects\Iban;
use Markuska\Czsk\ValueObjects\IcDph;
use Markuska\Czsk\ValueObjects\Ico;
use Markuska\Czsk\ValueObjects\RodneCislo;

function section(string $title): void
{
    echo "\n\033[1;36m# {$title}\033[0m\n";
}

function line(string $label, string $value): void
{
    printf("  %-28s %s\n", $label, $value);
}

section('IČO');
line('27074358 platné?', Ico::isValid('27074358') ? 'áno' : 'nie');
line('27074359 platné?', Ico::isValid('27074359') ? 'áno' : 'nie');
line('"6947" normalizované', Ico::make('6947')->value);
line('27074358 formátované', Ico::make('27074358')->formatted());

section('Rodné číslo');
$rc = RodneCislo::make('900101/1239');
line('900101/1239 → dátum nar.', $rc->birthDate->format('Y-m-d'));
line('  → pohlavie', $rc->gender);
line('  → vek (k 2026-05-29)', (string) $rc->age(new DateTimeImmutable('2026-05-29')));
$rcf = RodneCislo::make('8556151230');
line('8556151230 → žena?', $rcf->isFemale() ? 'áno' : 'nie');

section('IBAN — validácia');
line('CZ65 0800 ... platný?', Iban::isValid('CZ65 0800 0000 1920 0014 5399') ? 'áno' : 'nie');
line('CZ66 0800 ... platný?', Iban::isValid('CZ6608000000192000145399') ? 'áno' : 'nie');

section('IBAN — generovanie z tuzemského účtu');
$iban = Iban::fromString('19-2000145399/0800', 'CZ');
line('19-2000145399/0800 →', $iban->formatted());
line('  → kód banky', $iban->bankCode());
$sk = Iban::fromBankAccount('1100', '', '2628740028', 'SK');
line('1100 / 2628740028 (SK) →', $sk->formatted());

section('IČ DPH');
line('SK2020317068 platné?', IcDph::isValid('SK2020317068') ? 'áno' : 'nie');
line('CZ27074358 platné?', IcDph::isValid('CZ27074358') ? 'áno' : 'nie');
line('2020317068 (bez predpony)', IcDph::isValid('2020317068') ? 'platné' : 'neplatné — chýba predpona');

echo "\n\033[1;32m✓ Hotovo.\033[0m\n";
