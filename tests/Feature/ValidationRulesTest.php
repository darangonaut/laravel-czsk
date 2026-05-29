<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Validator;
use Markuska\Czsk\Rules\ValidIban;
use Markuska\Czsk\Rules\ValidIco;
use Markuska\Czsk\Rules\ValidRc;

it('passes the ICO rule for a valid value', function () {
    $v = Validator::make(['ico' => '27074358'], ['ico' => [new ValidIco]]);

    expect($v->passes())->toBeTrue();
});

it('fails the ICO rule for an invalid value', function () {
    $v = Validator::make(['ico' => '12345678'], ['ico' => [new ValidIco]]);

    expect($v->fails())->toBeTrue();
});

it('passes the RC rule', function () {
    $v = Validator::make(['rc' => '9001011239'], ['rc' => [new ValidRc]]);

    expect($v->passes())->toBeTrue();
});

it('validates IBAN and restricts by country', function () {
    $ok = Validator::make(
        ['iban' => 'CZ6508000000192000145399'],
        ['iban' => [new ValidIban(['CZ', 'SK'])]],
    );
    $wrongCountry = Validator::make(
        ['iban' => 'DE89370400440532013000'],
        ['iban' => [new ValidIban(['CZ', 'SK'])]],
    );

    expect($ok->passes())->toBeTrue()
        ->and($wrongCountry->fails())->toBeTrue();
});

it('produces a translated error message', function () {
    app()->setLocale('sk');
    $v = Validator::make(['ico' => 'x'], ['ico' => [new ValidIco]]);

    expect($v->errors()->first('ico'))->toContain('IČO');
});
