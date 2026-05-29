<?php

declare(strict_types=1);

namespace Markuska\Czsk\ValueObjects;

use Markuska\Czsk\Exceptions\InvalidIdentifierException;
use Stringable;

/**
 * IČ DPH / DIČ pre DPH — daňové číslo pre účely DPH (EU VAT ID).
 *
 * CZ: "CZ" + 8–10 číslic (zhodné s DIČ).
 * SK: "SK" + 10 číslic (DIČ s predponou SK).
 *
 * Vždy nesie predponu krajiny — na rozdiel od DIČ, ktoré ju v SK nemá.
 */
final readonly class IcDph implements Stringable
{
    private function __construct(
        public string $country,
        public string $number,
    ) {}

    public static function make(string $value, bool $strictChecksum = false): self
    {
        $vo = self::tryMake($value, $strictChecksum);

        if ($vo === null) {
            throw InvalidIdentifierException::for('IČ DPH', $value);
        }

        return $vo;
    }

    public static function tryMake(string $value, bool $strictChecksum = false): ?self
    {
        $value = strtoupper(preg_replace('/\s+/', '', trim($value)) ?? '');

        if (! preg_match('/^(CZ|SK)(\d+)$/', $value, $m)) {
            return null;
        }

        // Predpona je povinná, preto Dic validujeme bez default krajiny.
        return Dic::isValid($value, null, $strictChecksum)
            ? new self($m[1], $m[2])
            : null;
    }

    public static function isValid(string $value, bool $strictChecksum = false): bool
    {
        return self::tryMake($value, $strictChecksum) !== null;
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
