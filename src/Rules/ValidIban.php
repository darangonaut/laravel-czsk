<?php

declare(strict_types=1);

namespace Markuska\Czsk\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Markuska\Czsk\ValueObjects\Iban;

class ValidIban implements ValidationRule
{
    /**
     * @param  list<string>  $countries  Voliteľné obmedzenie na konkrétne krajiny, napr. ['CZ', 'SK'].
     */
    public function __construct(private array $countries = []) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! Iban::isValid($value)) {
            $fail('czsk::validation.iban')->translate(['attribute' => $attribute]);

            return;
        }

        if ($this->countries !== []) {
            $country = strtoupper(substr(Iban::normalize($value), 0, 2));
            if (! in_array($country, array_map('strtoupper', $this->countries), true)) {
                $fail('czsk::validation.iban_country')->translate([
                    'attribute' => $attribute,
                    'countries' => implode(', ', $this->countries),
                ]);
            }
        }
    }
}
