<?php

declare(strict_types=1);

namespace Barryvdh\LaravelIdeHelper\Tests\Console\ModelsCommand\WithoutModelInBuilderReturnTypes\Models;

use Barryvdh\LaravelIdeHelper\Tests\Console\ModelsCommand\WithoutModelInBuilderReturnTypes\Builders\PostBuilder;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @method static PostBuilder<static> isPublished()
 * @method static PostBuilder<static> named(string $name)
 * @method static PostBuilder<static> newModelQuery()
 * @method static PostBuilder<static> newQuery()
 * @method static PostBuilder<static> query()
 * @method static PostBuilder<static> whereId($value)
 * @mixin \Eloquent
 */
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
<?php

declare(strict_types=1);

namespace Barryvdh\LaravelIdeHelper\Tests\Console\ModelsCommand\WithoutModelInBuilderReturnTypes\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @method static \Illuminate\Database\Eloquent\Builder<static> active()
 * @method static \Illuminate\Database\Eloquent\Builder<static> newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static> newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static> onlyTrashed()
 * @method static \Illuminate\Database\Eloquent\Builder<static> query()
 * @method static \Illuminate\Database\Eloquent\Builder<static> whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static> withTrashed(bool $withTrashed = true)
 * @method static \Illuminate\Database\Eloquent\Builder<static> withoutTrashed()
 * @mixin \Eloquent
 */
class Simple extends Model
{
    use SoftDeletes;

    public function scopeActive($query)
    {
        return $query;
    }
}
