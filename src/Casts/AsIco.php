<?php

declare(strict_types=1);

namespace Markuska\Czsk\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;
use Markuska\Czsk\ValueObjects\Ico;

/**
 * Cast stĺpca na immutable Ico value object.
 *
 * @implements CastsAttributes<Ico|null, Ico|string|null>
 */
class AsIco implements CastsAttributes
{
    public function get(Model $model, string $key, mixed $value, array $attributes): ?Ico
    {
        if ($value === null || $value === '') {
            return null;
        }

        return Ico::tryMake((string) $value);
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if ($value instanceof Ico) {
            return $value->value;
        }

        return Ico::make((string) $value)->value;
    }
}
