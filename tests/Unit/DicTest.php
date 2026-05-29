<?php

declare(strict_types=1);

use Markuska\Czsk\ValueObjects\Dic;
use Markuska\Czsk\ValueObjects\IcDph;

it('validates a CZ DIČ tied to IČO', function () {
    expect(Dic::isValid('CZ27074358'))->toBeTrue()
        ->and(Dic::isValid('CZ27074359'))->toBeFalse();
});

it('validates a SK DIČ by format', function () {
    expect(Dic::isValid('2020317068', 'SK'))->toBeTrue()
        ->and(Dic::isValid('0123456789', 'SK'))->toBeFalse(); // prvá číslica nula
});

it('parses country and number', function () {
    $dic = Dic::make('CZ27074358', null);

    expect($dic->country)->toBe('CZ')
        ->and($dic->number)->toBe('27074358');
});

it('requires a country prefix for IČ DPH', function () {
    expect(IcDph::isValid('SK2020317068'))->toBeTrue()
        ->and(IcDph::isValid('CZ27074358'))->toBeTrue()
        ->and(IcDph::isValid('2020317068'))->toBeFalse();
});

it('exposes IČ DPH country', function () {
    expect(IcDph::make('SK2020317068')->country)->toBe('SK');
});
