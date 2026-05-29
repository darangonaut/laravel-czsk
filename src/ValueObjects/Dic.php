<?php

declare(strict_types=1);

namespace Markuska\Czsk\ValueObjects;

use Markuska\Czsk\Exceptions\InvalidIdentifierException;
use Stringable;

/**
 * DIČ — daňové identifikačné číslo.
 *
 * CZ: predpona "CZ" + 8–10 číslic; pre právnické osoby je číslo zhodné
 *     s IČO (kontrolovateľné modulo-11), pre fyzické osoby zodpovedá
 *     rodnému číslu.
 * SK: 10 číslic bez predpony, prvá číslica nenulová. Oficiálny kontrolný
 *     algoritmus nie je publikovaný — checksum je voliteľný (mod 11).
 */
final readonly class Dic implements Stringable
{
    private function __construct(
        public string $country,
        public string $number,
    ) {}

    public static function make(string $dic, ?string $defaultCountry = 'CZ', bool $strictChecksum = false): self
    {
        $vo = self::tryMake($dic, $defaultCountry, $strictChecksum);

        if ($vo === null) {
            throw InvalidIdentifierException::for('DIČ', $dic);
        }

        return $vo;
    }

    public static function tryMake(string $dic, ?string $defaultCountry = 'CZ', bool $strictChecksum = false): ?self
    {
        [$country, $number] = self::split($dic, $defaultCountry);

        if ($country === null || ! self::numberValid($country, $number, $strictChecksum)) {
            return null;
        }

        return new self($country, $number);
    }

    public static function isValid(string $dic, ?string $defaultCountry = 'CZ', bool $strictChecksum = false): bool
    {
        return self::tryMake($dic, $defaultCountry, $strictChecksum) !== null;
    }

    /**
     * Rozdelí vstup na krajinu a číselnú časť.
     *
     * @return array{0: ?string, 1: string}
     */
    private static function split(string $dic, ?string $defaultCountry): array
    {
        $dic = strtoupper(preg_replace('/\s+/', '', trim($dic)) ?? '');

        if (preg_match('/^(CZ|SK)(\d+)$/', $dic, $m)) {
            return [$m[1], $m[2]];
        }

        if (ctype_digit($dic) && $defaultCountry !== null) {
            return [strtoupper($defaultCountry), $dic];
        }

        return [null, $dic];
    }

    private static function numberValid(string $country, string $number, bool $strictChecksum): bool
    {
        if ($country === 'CZ') {
            // Právnická osoba: 8 číslic = IČO s mod-11 kontrolou.
            if (strlen($number) === 8) {
                return Ico::isValid($number);
            }

            // Fyzická osoba: 9–10 číslic = rodné číslo.
            return preg_match('/^\d{9,10}$/', $number) === 1
                && RodneCislo::isValid($number);
        }

        // SK: 10 číslic, prvá nenulová.
        if (! preg_match('/^[1-9]\d{9}$/', $number)) {
            return false;
        }

        return $strictChecksum ? self::skChecksum($number) : true;
    }

    /**
     * Best-effort SK kontrola: 10-miestne číslo deliteľné 11.
     * Nie je oficiálna — autoritatívny je register Finančnej správy SR.
     */
    private static function skChecksum(string $number): bool
    {
        $remainder = 0;
        foreach (str_split($number) as $digit) {
            $remainder = ($remainder * 10 + (int) $digit) % 11;
        }

        return $remainder === 0;
    }

    public function formatted(): string
    {
        return $this->country.$this->number;
    }

    public function __toString(): string
    {
        return $this->formatted();
    }
}
