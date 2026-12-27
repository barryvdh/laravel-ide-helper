<?php

declare(strict_types=1);

namespace Barryvdh\LaravelIdeHelper\Tests\Console\ModelsCommand\GenericFqnReturnType\Models;

use DateTimeImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

class Simple extends Model
{
    /**
     * @return \Illuminate\Support\Collection<array-key, string>
     */
    public function getTagsAttribute()
    {
        return collect();
    }

    /**
     * @return \Illuminate\Support\Collection<int, DateTimeImmutable>
     */
    public function getDatesAttribute()
    {
        return collect();
    }

    /**
     * @return Collection<int, self>
     */
    public function getItemsAttribute()
    {
        return new Collection();
    }
}
