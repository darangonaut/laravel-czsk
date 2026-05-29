<?php

declare(strict_types=1);

namespace Markuska\Czsk\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Markuska\Czsk\ValueObjects\IcDph;

class ValidIcDph implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $strict = (bool) config('czsk.validation.strict_dic_checksum', false);

        if (! is_string($value) || ! IcDph::isValid($value, $strict)) {
            $fail('czsk::validation.ic_dph')->translate(['attribute' => $attribute]);
        }
    }
}
