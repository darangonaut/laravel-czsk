<?php

declare(strict_types=1);

namespace Markuska\Czsk\ValueObjects;

use Markuska\Czsk\Exceptions\InvalidIdentifierException;
use Stringable;

/**
 * IBAN s dôrazom na CZ/SK, vrátane generovania z tuzemského čísla účtu
 * vo formáte "predčíslie-číslo/kód_banky".
 */
final readonly class Iban implements Stringable
{
    /** Dĺžky IBAN podľa krajiny (ISO 13616). */
    private const LENGTHS = [
        'CZ' => 24,
        'SK' => 24,
        'AT' => 20,
        'DE' => 22,
        'PL' => 28,
        'HU' => 28,
    ];

    private function __construct(public string $value) {}

    public static function make(string $iban): self
    {
        $normalized = self::normalize($iban);

        if (! self::isValid($normalized)) {
            throw InvalidIdentifierException::for('IBAN', $iban);
        }

        return new self($normalized);
    }

    public static function tryMake(string $iban): ?self
    {
        $normalized = self::normalize($iban);

        return self::isValid($normalized) ? new self($normalized) : null;
    }

    public static function normalize(string $iban): string
    {
        return strtoupper(preg_replace('/\s+/', '', trim($iban)) ?? '');
    }

    public static function isValid(string $iban): bool
    {
        $iban = self::normalize($iban);

        if (! preg_match('/^[A-Z]{2}\d{2}[A-Z0-9]+$/', $iban)) {
            return false;
        }

        $country = substr($iban, 0, 2);
        if (isset(self::LENGTHS[$country]) && strlen($iban) !== self::LENGTHS[$country]) {
            return false;
        }

        // Presun prvých 4 znakov na koniec, písmená → čísla (A=10 … Z=35).
        $rearranged = substr($iban, 4).substr($iban, 0, 4);
        $numeric = '';
        foreach (str_split($rearranged) as $ch) {
            $numeric .= ctype_alpha($ch) ? (string) (ord($ch) - 55) : $ch;
        }

        return self::mod97($numeric) === 1;
    }

    /**
     * Vygeneruje IBAN z tuzemského účtu.
     *
     * @param  string  $bankCode  4-miestny kód banky
     * @param  string  $prefix  predčíslie (0–6 číslic), môže byť prázdne
     * @param  string  $number  číslo účtu (až 10 číslic)
     * @param  string  $country  "CZ" alebo "SK"
     *
     * @throws InvalidIdentifierException pri nečíselnom/príliš dlhom vstupe alebo inej krajine
     */
    public static function fromBankAccount(string $bankCode, string $prefix, string $number, string $country = 'CZ'): self
    {
        $country = strtoupper($country);

        // Tuzemský formát BBAN (kód banky + predčíslie + číslo) majú len CZ a SK.
        if (! in_array($country, ['CZ', 'SK'], true)
            || ! preg_match('/^\d{1,4}$/', $bankCode)
            || ! preg_match('/^\d{0,6}$/', $prefix)
            || ! preg_match('/^\d{1,10}$/', $number)) {
            throw InvalidIdentifierException::for('číslo účtu', ($prefix !== '' ? $prefix.'-' : '').$number.'/'.$bankCode);
        }

        $bban = str_pad($bankCode, 4, '0', STR_PAD_LEFT)
            .str_pad($prefix, 6, '0', STR_PAD_LEFT)
            .str_pad($number, 10, '0', STR_PAD_LEFT);

        $check = 98 - self::mod97($bban.self::countryDigits($country).'00');

        return new self(sprintf('%s%02d%s', $country, $check, $bban));
    }

    /**
     * Naparsuje tuzemský zápis "19-2000145399/0800" alebo "2000145399/0800".
     */
    public static function fromString(string $account, string $country = 'CZ'): self
    {
        if (! preg_match('#^\s*(?:(\d{1,6})-)?(\d{1,10})/(\d{4})\s*$#', $account, $m)) {
            throw InvalidIdentifierException::for('číslo účtu', $account);
        }

        return self::fromBankAccount($m[3], $m[1], $m[2], $country);
    }

    public function country(): string
    {
        return substr($this->value, 0, 2);
    }

    public function bankCode(): string
    {
        return substr($this->value, 4, 4);
    }

    /**
     * IBAN po štvoriciach, napr. "CZ65 0800 0000 1920 0014 5399".
     */
    public function formatted(): string
    {
        return trim(chunk_split($this->value, 4, ' '));
    }

    private static function countryDigits(string $country): string
    {
        $digits = '';
        foreach (str_split($country) as $ch) {
            $digits .= (string) (ord($ch) - 55);
        }

        return $digits;
    }

    /**
     * Modulo 97 pre ľubovoľne dlhý číselný reťazec (bez bcmath).
     */
    private static function mod97(string $number): int
    {
        $remainder = 0;
        foreach (str_split($number) as $digit) {
            $remainder = ($remainder * 10 + (int) $digit) % 97;
        }

        return $remainder;
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
