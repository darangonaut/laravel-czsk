<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Http;
use Markuska\Czsk\Exceptions\LookupException;
use Markuska\Czsk\Facades\Czsk;

it('looks up a CZ company via ARES and maps it', function () {
    Http::fake([
        'ares.gov.cz/*' => Http::response([
            'ico' => '27074358',
            'obchodniJmeno' => 'Asseco Central Europe, a.s.',
            'dic' => 'CZ27074358',
            'datumVzniku' => '2003-08-06',
            'pravniForma' => '121',
            'sidlo' => [
                'nazevUlice' => 'Budějovická',
                'cisloDomovni' => 778,
                'cisloOrientacni' => 3,
                'cisloOrientacniPismeno' => 'a',
                'nazevObce' => 'Praha',
                'psc' => 14000,
            ],
            'seznamRegistraci' => ['stavZdrojeVr' => 'AKTIVNI'],
        ]),
    ]);

    $company = Czsk::companyCz('27074358');

    expect($company->name)->toBe('Asseco Central Europe, a.s.')
        ->and($company->ico)->toBe('27074358')
        ->and($company->dic)->toBe('CZ27074358')
        ->and($company->street)->toBe('Budějovická 778/3a')
        ->and($company->city)->toBe('Praha')
        ->and($company->zip)->toBe('14000')
        ->and($company->active)->toBeTrue()
        ->and($company->registeredAt?->format('Y-m-d'))->toBe('2003-08-06')
        ->and($company->source)->toBe('ares');
});

it('throws notFound on ARES 404', function () {
    Http::fake(['ares.gov.cz/*' => Http::response('', 404)]);

    Czsk::companyCz('00006947');
})->throws(LookupException::class);

it('caches the lookup result', function () {
    config()->set('czsk.lookup.cache.enabled', true);

    Http::fake([
        'ares.gov.cz/*' => Http::response([
            'ico' => '27074358',
            'obchodniJmeno' => 'Asseco Central Europe, a.s.',
            'sidlo' => [],
        ]),
    ]);

    Czsk::companyCz('27074358');
    Czsk::companyCz('27074358'); // druhý raz z cache

    Http::assertSentCount(1);
});

it('falls back to RPO for SK lookups without a Finstat key', function () {
    config()->set('czsk.lookup.finstat.api_key', null);

    Http::fake([
        'api.statistics.sk/*' => Http::response([
            'results' => [[
                'fullNames' => [['value' => 'Orange Slovensko, a.s.', 'validFrom' => '2002-03-08']],
                'addresses' => [[
                    'street' => 'Metodova',
                    'buildingNumber' => '8',
                    'postalCodes' => ['82108'],
                    'municipality' => ['value' => 'Bratislava'],
                ]],
            ]],
        ]),
    ]);

    $company = Czsk::companySk('35697270');

    expect($company->name)->toBe('Orange Slovensko, a.s.')
        ->and($company->city)->toBe('Bratislava')
        ->and($company->zip)->toBe('82108')
        ->and($company->source)->toBe('rpo');
});
