<?php

declare(strict_types=1);

namespace Barryvdh\LaravelIdeHelper\Tests\Console\ModelsCommand\FullyQualifiedGenericReturn\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/**
 * @property-read \Illuminate\Support\Collection<array-key, string> $tags
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Sprocket newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Sprocket newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Sprocket query()
 * @mixin \Eloquent
 */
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
<?php

declare(strict_types=1);

namespace Barryvdh\LaravelIdeHelper\Tests\Console\ModelsCommand\FullyQualifiedGenericReturn\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Widget newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Widget newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Widget query()
 * @mixin \Eloquent
 */
class Widget extends Model
{
}
