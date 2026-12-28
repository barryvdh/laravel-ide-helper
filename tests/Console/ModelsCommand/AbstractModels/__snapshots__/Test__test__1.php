<?php

declare(strict_types=1);

namespace Barryvdh\LaravelIdeHelper\Tests\Console\ModelsCommand\AbstractModels\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property-read int|null $title
 * @method static Builder<static>|Simple active()
 * @method static Builder<static>|Simple newModelQuery()
 * @method static Builder<static>|Simple newQuery()
 * @method static Builder<static>|Simple query()
 * @method static Builder<static>|Simple whereId($value)
 * @mixin \Eloquent
 */
abstract class Simple extends Model
{
    public function scopeActive(Builder $query): Builder
    {
        return $query;
    }

    protected function title(): Attribute
    {
        return Attribute::get(fn (): ?int => $this->id);
    }
}
