<?php

declare(strict_types=1);

namespace Barryvdh\LaravelIdeHelper\Tests\Console\ModelsCommand\LaravelCustomCasts\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;

/**
 * @template TGet
 *
 * @implements CastsAttributes<TGet, mixed>
 */
class CustomCasterWithMixedReturnAndNestedTemplateDocblock implements CastsAttributes
{
    /**
     * @return array<int, TGet>
     */
    public function get($model, string $key, $value, array $attributes): mixed
    {
        return null;
    }

    public function set($model, string $key, $value, array $attributes)
    {
        return $value;
    }
}
