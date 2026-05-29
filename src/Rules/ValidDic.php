<?php

declare(strict_types=1);

namespace Markuska\Czsk\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Markuska\Czsk\ValueObjects\Dic;

class ValidDic implements ValidationRule
{
    public function __construct(private ?string $country = null)
    {
        $this->country ??= config('czsk.default_country', 'CZ');
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $strict = (bool) config('czsk.validation.strict_dic_checksum', false);

        if (! is_string($value) || ! Dic::isValid($value, $this->country, $strict)) {
            $fail('czsk::validation.dic')->translate(['attribute' => $attribute]);
        }
    }
}
