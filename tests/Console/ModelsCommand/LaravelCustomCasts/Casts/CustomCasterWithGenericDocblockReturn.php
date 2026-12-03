<?php

declare(strict_types=1);

namespace Barryvdh\LaravelIdeHelper\Tests\Console\ModelsCommand\LaravelCustomCasts\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;

class CustomCasterWithGenericDocblockReturn implements CastsAttributes
{
    /**
     * @inheritDoc
     * @return array<string, int>|null
     */
    public function get($model, string $key, $value, array $attributes): ?array
    {
        return null;
    }

    /**
     * @inheritDoc
     */
    public function set($model, string $key, $value, array $attributes)
    {
        // TODO: Implement set() method.
    }
}
