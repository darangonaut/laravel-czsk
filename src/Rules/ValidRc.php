<?php

declare(strict_types=1);

namespace Markuska\Czsk\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Markuska\Czsk\ValueObjects\RodneCislo;

class ValidRc implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! RodneCislo::isValid($value)) {
            $fail('czsk::validation.rc')->translate(['attribute' => $attribute]);
        }
    }
}
