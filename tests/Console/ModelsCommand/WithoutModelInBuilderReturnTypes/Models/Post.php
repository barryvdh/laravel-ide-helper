<?php

declare(strict_types=1);

namespace Barryvdh\LaravelIdeHelper\Tests\Console\ModelsCommand\WithoutModelInBuilderReturnTypes\Models;

use Barryvdh\LaravelIdeHelper\Tests\Console\ModelsCommand\WithoutModelInBuilderReturnTypes\Builders\PostBuilder;
use Illuminate\Database\Eloquent\Model;

class Post extends Model
{
    protected $table = 'simples';

    public function newEloquentBuilder($query): PostBuilder
    {
        return new PostBuilder($query);
    }

    public function scopeNamed($query, string $name)
    {
        return $query;
    }
}
