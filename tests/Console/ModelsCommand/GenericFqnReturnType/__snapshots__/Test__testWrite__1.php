<?php

declare(strict_types=1);

namespace Barryvdh\LaravelIdeHelper\Tests\Console\ModelsCommand\GenericFqnReturnType\Models;

use DateTimeImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property-read \Illuminate\Support\Collection<int, \DateTimeImmutable> $dates
 * @property-read \Illuminate\Database\Eloquent\Collection<int, self> $items
 * @property-read \Illuminate\Support\Collection<array-key, string> $tags
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Simple newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Simple newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Simple query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Simple whereId($value)
 * @mixin \Eloquent
 */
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
