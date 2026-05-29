<?php

declare(strict_types=1);

use Markuska\Czsk\ValueObjects\RodneCislo;

it('accepts valid rodné číslo and extracts data', function (string $rc, string $dob, string $gender) {
    $vo = RodneCislo::make($rc);

    expect($vo->birthDate->format('Y-m-d'))->toBe($dob)
        ->and($vo->gender)->toBe($gender);
})->with('valid_rc');

it('rejects invalid rodné číslo', function (string $rc) {
    expect(RodneCislo::isValid($rc))->toBeFalse();
})->with('invalid_rc');

it('accepts the slash format', function () {
    expect(RodneCislo::isValid('900101/1239'))->toBeTrue();
});

it('formats with a slash', function () {
    expect(RodneCislo::make('9001011239')->formatted())->toBe('900101/1239');
});

it('computes age at a given date', function () {
    $age = RodneCislo::make('9001011239')->age(new DateTimeImmutable('2026-01-01'));

    expect($age)->toBe(36);
});
