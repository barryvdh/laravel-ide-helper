<?php

declare(strict_types=1);

namespace Barryvdh\LaravelIdeHelper\Tests\Console\ModelsCommand\FullyQualifiedGenericReturn\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

class Sprocket extends Model
{
    /**
     * @return \Illuminate\Support\Collection<array-key, string>
     */
    public function getTagsAttribute(): \Illuminate\Support\Collection
    {
        return collect();
    }

    /**
     * @return Collection<int, Widget>
     */
    public function widgets(): Collection
    {
        return $this->hasMany(Widget::class);
    }
}
