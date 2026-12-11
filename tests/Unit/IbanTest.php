<?php

declare(strict_types=1);

use Markuska\Czsk\Exceptions\InvalidIdentifierException;
use Markuska\Czsk\ValueObjects\Iban;

it('accepts valid IBAN', function (string $iban) {
    expect(Iban::isValid($iban))->toBeTrue();
})->with('valid_iban');

it('rejects invalid IBAN', function (string $iban) {
    expect(Iban::isValid($iban))->toBeFalse();
})->with('invalid_iban');

it('generates a CZ IBAN from a domestic account with prefix', function () {
    expect(Iban::fromString('19-2000145399/0800', 'CZ')->value)
        ->toBe('CZ6508000000192000145399');
});

it('generates a CZ IBAN from bank code parts', function () {
    expect(Iban::fromBankAccount('0800', '19', '2000145399', 'CZ')->value)
        ->toBe('CZ6508000000192000145399');
});

it('round-trips: generated IBAN validates', function () {
    $iban = Iban::fromBankAccount('1100', '', '2628740028', 'SK');

    expect(Iban::isValid($iban->value))->toBeTrue()
        ->and($iban->country())->toBe('SK');
});

it('exposes country and bank code', function () {
    $iban = Iban::make('CZ6508000000192000145399');

    expect($iban->country())->toBe('CZ')
        ->and($iban->bankCode())->toBe('0800');
});

it('formats by groups of four', function () {
    expect(Iban::make('CZ6508000000192000145399')->formatted())
        ->toBe('CZ65 0800 0000 1920 0014 5399');
});

it('rejects malformed domestic account parts', function (string $bank, string $prefix, string $number, string $country) {
    Iban::fromBankAccount($bank, $prefix, $number, $country);
})->with([
    'letters in number' => ['0800', '', '20001x5399', 'CZ'],
    'bank code too long' => ['08000', '', '2000145399', 'CZ'],
    'number too long' => ['0800', '', '12345678901', 'CZ'],
    'unsupported country' => ['0800', '', '2000145399', 'DE'],
])->throws(InvalidIdentifierException::class);
