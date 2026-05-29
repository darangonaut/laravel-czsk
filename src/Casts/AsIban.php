<?php

declare(strict_types=1);

namespace Markuska\Czsk\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;
use Markuska\Czsk\ValueObjects\Iban;

/**
 * Cast stĺpca na immutable Iban value object. V DB sa ukladá normalizovaný
 * (bez medzier, veľkými písmenami).
 *
 * @implements CastsAttributes<Iban|null, Iban|string|null>
 */
class AsIban implements CastsAttributes
{
    public function get(Model $model, string $key, mixed $value, array $attributes): ?Iban
    {
        if ($value === null || $value === '') {
            return null;
        }

        return Iban::tryMake((string) $value);
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if ($value instanceof Iban) {
            return $value->value;
        }

        return Iban::make((string) $value)->value;
    }
}
