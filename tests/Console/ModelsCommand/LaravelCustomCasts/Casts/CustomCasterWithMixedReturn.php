<?php

declare(strict_types=1);

namespace Barryvdh\LaravelIdeHelper\Tests\Console\ModelsCommand\LaravelCustomCasts\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;

class CustomCasterWithMixedReturn implements CastsAttributes
{
    public function get($model, string $key, $value, array $attributes): mixed
    {
        return null;
    }

    public function set($model, string $key, $value, array $attributes)
    {
        return $value;
    }
}
