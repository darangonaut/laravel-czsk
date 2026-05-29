<?php

declare(strict_types=1);

use Markuska\Czsk\Exceptions\InvalidIdentifierException;
use Markuska\Czsk\ValueObjects\Ico;

it('accepts valid IČO', function (string $ico) {
    expect(Ico::isValid($ico))->toBeTrue();
})->with('valid_ico');

it('rejects invalid IČO', function (string $ico) {
    expect(Ico::isValid($ico))->toBeFalse();
})->with('invalid_ico');

it('normalizes leading zeros', function () {
    expect(Ico::make('6947')->value)->toBe('00006947');
});

it('throws on invalid IČO via make()', function () {
    Ico::make('12345678');
})->throws(InvalidIdentifierException::class);

it('returns null via tryMake() on invalid IČO', function () {
    expect(Ico::tryMake('12345678'))->toBeNull();
});

it('formats by triples', function () {
    expect(Ico::make('27074358')->formatted())->toBe('270 743 58');
});
