<?php

declare(strict_types=1);

namespace Markuska\Czsk\ValueObjects;

use Markuska\Czsk\Exceptions\InvalidIdentifierException;
use Stringable;

/**
 * IČO — identifikačné číslo organizácie.
 *
 * CZ aj SK používajú zhodný 8-miestny formát s rovnakým modulo-11
 * kontrolným algoritmom (dedičstvo spoločného československého registra),
 * preto sa krajina z IČO samotného spoľahlivo odvodiť nedá.
 */
final readonly class Ico implements Stringable
{
    private function __construct(public string $value) {}

    /**
     * Vytvorí value object alebo vyhodí výnimku pri neplatnom IČO.
     */
    public static function make(string $ico): self
    {
        $normalized = self::normalize($ico);

        if (! self::isValid($normalized)) {
            throw InvalidIdentifierException::for('IČO', $ico);
        }

        return new self($normalized);
    }

    /**
     * Tichá varianta — vráti null namiesto výnimky.
     */
    public static function tryMake(string $ico): ?self
    {
        $normalized = self::normalize($ico);

        return self::isValid($normalized) ? new self($normalized) : null;
    }

    /**
     * Odstráni medzery a doplní zľava nulami na 8 miest.
     */
    public static function normalize(string $ico): string
    {
        $ico = preg_replace('/\s+/', '', trim($ico)) ?? '';

        // ARES bežne vracia IČO bez vodiacich núl — doplníme ich.
        return ctype_digit($ico) && strlen($ico) <= 8
            ? str_pad($ico, 8, '0', STR_PAD_LEFT)
            : $ico;
    }

    /**
     * Overí formát aj kontrolnú číslicu (modulo 11).
     */
    public static function isValid(string $ico): bool
    {
        $ico = self::normalize($ico);

        if (! preg_match('/^\d{8}$/', $ico)) {
            return false;
        }

        $sum = 0;
        for ($i = 0; $i < 7; $i++) {
            $sum += (int) $ico[$i] * (8 - $i);
        }

        $check = match ($sum % 11) {
            0 => 1,
            1 => 0,
            default => 11 - ($sum % 11),
        };

        return (int) $ico[7] === $check;
    }

    /**
     * Formátované zobrazenie po trojiciach zľava, napr. "256 470 13".
     */
    public function formatted(): string
    {
        return trim(chunk_split($this->value, 3, ' '));
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
