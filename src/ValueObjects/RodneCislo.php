<?php

declare(strict_types=1);

namespace Markuska\Czsk\ValueObjects;

use DateTimeImmutable;
use Markuska\Czsk\Exceptions\InvalidIdentifierException;
use Stringable;

/**
 * Rodné číslo (CZ/SK).
 *
 * Formát: RRMMDD/XXX (9-miestne, pred r. 1954) alebo RRMMDD/XXXX
 * (10-miestne, od r. 1954 s kontrolnou číslicou).
 *
 * U žien sa k mesiacu pripočítava 50; od r. 2004 sa pri vyčerpaní
 * kapacity dňa používa aj +20 (muži) a +70 (ženy).
 */
final readonly class RodneCislo implements Stringable
{
    public const GENDER_MALE = 'male';

    public const GENDER_FEMALE = 'female';

    private function __construct(
        public string $value,
        public DateTimeImmutable $birthDate,
        public string $gender,
    ) {}

    public static function make(string $rc): self
    {
        $normalized = self::normalize($rc);
        $parsed = self::parse($normalized);

        if ($parsed === null) {
            throw InvalidIdentifierException::for('rodné číslo', $rc);
        }

        return $parsed;
    }

    public static function tryMake(string $rc): ?self
    {
        return self::parse(self::normalize($rc));
    }

    /**
     * Odstráni lomku a medzery.
     */
    public static function normalize(string $rc): string
    {
        return str_replace(['/', ' '], '', trim($rc));
    }

    public static function isValid(string $rc): bool
    {
        return self::parse(self::normalize($rc)) !== null;
    }

    /**
     * Skutočná validačná a parsovacia logika. Vráti null pri akejkoľvek chybe.
     */
    private static function parse(string $rc): ?self
    {
        if (! preg_match('/^(\d{2})(\d{2})(\d{2})(\d{3,4})$/', $rc, $m)) {
            return null;
        }

        [$full, $yy, $mm, $dd] = [$rc, (int) $m[1], (int) $m[2], (int) $m[3]];
        $ext = $m[4];
        $tenDigit = strlen($ext) === 4;

        // Kontrolná číslica (len 10-miestne, od r. 1954).
        if ($tenDigit) {
            $first9 = (int) substr($full, 0, 9);
            $expected = $first9 % 11;
            if ($expected === 10) {
                $expected = 0; // historická výnimka pre zvyšok 10
            }
            if ((int) $full[9] !== $expected) {
                return null;
            }
        }

        // Pohlavie + normalizácia mesiaca.
        $gender = self::GENDER_MALE;
        if ($mm > 70 && $tenDigit) {
            $mm -= 70;
            $gender = self::GENDER_FEMALE;
        } elseif ($mm > 50) {
            $mm -= 50;
            $gender = self::GENDER_FEMALE;
        } elseif ($mm > 20 && $tenDigit) {
            $mm -= 20;
        }

        // Storočie.
        $year = self::resolveYear($yy, $tenDigit);

        if (! checkdate($mm, $dd, $year)) {
            return null;
        }

        $birthDate = (new DateTimeImmutable)->setDate($year, $mm, $dd)->setTime(0, 0);

        return new self($full, $birthDate, $gender);
    }

    private static function resolveYear(int $yy, bool $tenDigit): int
    {
        if ($tenDigit) {
            // 00–53 → 2000+, 54–99 → 1900+ (platí do r. 2053).
            return $yy <= 53 ? 2000 + $yy : 1900 + $yy;
        }

        // 9-miestne (pred 1954): 00–53 → 1900+, 54–99 → 1800+.
        return $yy <= 53 ? 1900 + $yy : 1800 + $yy;
    }

    public function age(?DateTimeImmutable $at = null): int
    {
        $at ??= new DateTimeImmutable;

        return $this->birthDate->diff($at)->y;
    }

    public function isFemale(): bool
    {
        return $this->gender === self::GENDER_FEMALE;
    }

    public function isMale(): bool
    {
        return $this->gender === self::GENDER_MALE;
    }

    /**
     * Formátované s lomkou, napr. "900101/1230".
     */
    public function formatted(): string
    {
        return substr($this->value, 0, 6).'/'.substr($this->value, 6);
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
