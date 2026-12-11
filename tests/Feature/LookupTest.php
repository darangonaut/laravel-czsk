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

it('maps the RPO establishment date string to registeredAt', function () {
    config()->set('czsk.lookup.finstat.api_key', null);

    Http::fake([
        'api.statistics.sk/*' => Http::response([
            'results' => [[
                'fullNames' => [['value' => 'Orange Slovensko, a.s.', 'validFrom' => '2002-03-08']],
                'establishment' => '1996-05-07',
                'legalForms' => [['value' => ['code' => '121', 'value' => 'Akciová spoločnosť']]],
            ]],
        ]),
    ]);

    $company = Czsk::companySk('35697270');

    expect($company->registeredAt?->format('Y-m-d'))->toBe('1996-05-07')
        ->and($company->legalForm)->toBe('Akciová spoločnosť')
        ->and($company->active)->toBeTrue();
});

it('signs Finstat requests like the official client and maps the XML', function () {
    config()->set('czsk.lookup.finstat.api_key', 'pub');
    config()->set('czsk.lookup.finstat.private_key', 'priv');

    Http::fake([
        'www.finstat.sk/api/detail' => Http::response(
            '<?xml version="1.0"?><DetailResult><Ico>35697270</Ico><Name>Orange Slovensko, a.s.</Name>'
            .'<Street>Metodova</Street><StreetNumber>8</StreetNumber><ZipCode>82108</ZipCode><City>Bratislava</City>'
            .'<Created>1996-05-07T00:00:00</Created><SuspendedAsPerson>false</SuspendedAsPerson></DetailResult>'
        ),
    ]);

    $company = Czsk::companySk('35697270');

    expect($company->name)->toBe('Orange Slovensko, a.s.')
        ->and($company->street)->toBe('Metodova 8')
        ->and($company->active)->toBeTrue()
        ->and($company->registeredAt?->format('Y-m-d'))->toBe('1996-05-07')
        ->and($company->source)->toBe('finstat');

    Http::assertSent(fn ($request) => $request->url() === 'https://www.finstat.sk/api/detail'
        && $request['Hash'] === hash('sha256', 'SomeSalt+pub+priv++35697270+ended'));
});

it('accepts timeouts and retries given as strings (env values)', function () {
    config()->set('czsk.lookup.ares.timeout', '5');
    config()->set('czsk.lookup.ares.retries', '1');

    Http::fake([
        'ares.gov.cz/*' => Http::response(['ico' => '27074358', 'obchodniJmeno' => 'Asseco Central Europe, a.s.']),
    ]);

    expect(Czsk::companyCz('27074358')->name)->toBe('Asseco Central Europe, a.s.');
});
