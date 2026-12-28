<?php

declare(strict_types=1);

namespace Barryvdh\LaravelIdeHelper\Tests\Console\ModelsCommand\AbstractModels\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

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
