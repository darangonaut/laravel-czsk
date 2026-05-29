<?php

declare(strict_types=1);

namespace Markuska\Czsk\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Markuska\Czsk\ValueObjects\Ico;

class ValidIco implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! Ico::isValid($value)) {
            $fail('czsk::validation.ico')->translate(['attribute' => $attribute]);
        }
    }
}
