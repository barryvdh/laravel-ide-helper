<?php

declare(strict_types=1);

namespace Barryvdh\LaravelIdeHelper\Tests\Console\ModelsCommand\UnionRelations\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Simple extends Model
{
    public function children(): HasMany
    {
        return $this->hasMany(self::class);
    }

    public function child(): HasOne
    {
        return $this->hasOne(self::class);
    }

    public function activeChildren(): HasMany|Builder
    {
        return $this->children()->where('active', true);
    }

    public function activeChild(): self|HasOne|null
    {
        return $this->child()->where('active', true);
    }

    public function notARelation(): self|Builder
    {
        return $this;
    }
}
