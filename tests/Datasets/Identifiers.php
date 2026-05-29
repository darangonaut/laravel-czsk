<?php

declare(strict_types=1);

// Reálne overené vzorky z verejných registrov + zámerne pozmenené neplatné.

dataset('valid_ico', [
    '27074358', // Asseco Central Europe, a.s.
    '00006947', // Ministerstvo financí ČR
    '45317054', // Komerční banka, a.s.
    '6947',     // s vynechanými vodiacimi nulami → 00006947
]);

dataset('invalid_ico', [
    '27074359', // pozmenená kontrolná číslica
    '12345678', // náhodné, neprejde mod-11
    '1234567',  // 7 číslic
    'abcdefgh',
    '',
]);

dataset('valid_rc', [
    ['9001011239', '1990-01-01', 'male'],
    ['8556151230', '1985-06-15', 'female'],
]);

dataset('invalid_rc', [
    '9001011230', // zlá kontrolná číslica
    '9013011235', // neexistujúci mesiac 13
    '9002301234', // 30. február
    '12345',
]);

dataset('valid_iban', [
    'CZ6508000000192000145399',
    'CZ65 0800 0000 1920 0014 5399', // s medzerami
]);

dataset('invalid_iban', [
    'CZ6608000000192000145399', // zlá kontrolná číslica
    'CZ650800000019200014539',  // o číslicu kratšie
    'XX6508000000192000145399', // neznáma krajina + zlý checksum
    'nonsense',
]);
