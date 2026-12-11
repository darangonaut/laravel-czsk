<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Predvolená krajina
    |--------------------------------------------------------------------------
    |
    | Použije sa tam, kde sa krajina nedá jednoznačne odvodiť z formátu vstupu
    | (napr. IČO má v CZ aj SK rovnaký 8-miestny formát). Hodnoty: "CZ" | "SK".
    |
    */
    'default_country' => env('CZSK_DEFAULT_COUNTRY', 'CZ'),

    /*
    |--------------------------------------------------------------------------
    | Validácia
    |--------------------------------------------------------------------------
    |
    | strict_dic_checksum — vynútiť kontrolnú číslicu na SK DIČ / IČ DPH.
    | Algoritmus SK DIČ nie je oficiálne publikovaný a existujú legálne
    | pridelené čísla, ktoré bežnú mod-11 kontrolu neprejdú. Pri false sa
    | overuje len formát (10 číslic, platná predpona). Pri true sa naviac
    | aplikuje mod-11 deliteľnosť. Autoritatívne overenie je vždy register
    | Finančnej správy SR.
    |
    */
    'validation' => [
        'strict_dic_checksum' => env('CZSK_STRICT_DIC', false),
    ],

    /*
    |--------------------------------------------------------------------------
    | Company lookup
    |--------------------------------------------------------------------------
    |
    | CZ subjekty sa ťahajú z verejného ARES REST API (bez kľúča).
    | SK subjekty z Finstatu (vyžaduje API kľúč) alebo ako fallback z verejného
    | RPO API Štatistického úradu SR (bez kľúča).
    |
    */
    'lookup' => [

        'cache' => [
            'enabled' => env('CZSK_CACHE_ENABLED', true),
            'store' => env('CZSK_CACHE_STORE'), // null = default store
            'ttl' => (int) env('CZSK_CACHE_TTL', 86400), // sekundy
            'prefix' => 'czsk:company:',
        ],

        'ares' => [
            'base_url' => env('CZSK_ARES_URL', 'https://ares.gov.cz/ekonomicke-subjekty-v-be/rest'),
            'timeout' => (int) env('CZSK_ARES_TIMEOUT', 10),
            'retries' => (int) env('CZSK_ARES_RETRIES', 2),
        ],

        'finstat' => [
            'api_key' => env('CZSK_FINSTAT_API_KEY'),
            'private_key' => env('CZSK_FINSTAT_PRIVATE_KEY'),
            'base_url' => env('CZSK_FINSTAT_URL', 'https://www.finstat.sk/api'),
            'timeout' => (int) env('CZSK_FINSTAT_TIMEOUT', 10),
        ],

    ],

];
