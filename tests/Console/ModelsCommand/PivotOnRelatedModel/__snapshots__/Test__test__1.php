<?php

declare(strict_types=1);

namespace Barryvdh\LaravelIdeHelper\Tests\Console\ModelsCommand\PivotOnRelatedModel\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property-read \Barryvdh\LaravelIdeHelper\Tests\Console\ModelsCommand\PivotOnRelatedModel\Models\Pivots\BadgePivot|null $pivot
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Badge newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Badge newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Badge query()
 * @mixin \Eloquent
 */
class Badge extends Model
{
}
<?php

declare(strict_types=1);

namespace Barryvdh\LaravelIdeHelper\Tests\Console\ModelsCommand\PivotOnRelatedModel\Models\Pivots;

use Illuminate\Database\Eloquent\Relations\MorphPivot;

/**
 * @method static \Illuminate\Database\Eloquent\Builder<static>|BadgePivot newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|BadgePivot newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|BadgePivot query()
 * @mixin \Eloquent
 */
class BadgePivot extends MorphPivot
{
}
<?php

declare(strict_types=1);

namespace Barryvdh\LaravelIdeHelper\Tests\Console\ModelsCommand\PivotOnRelatedModel\Models\Pivots;

use Illuminate\Database\Eloquent\Relations\Pivot;

/**
 * @method static \Illuminate\Database\Eloquent\Builder<static>|RolePivot newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|RolePivot newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|RolePivot query()
 * @mixin \Eloquent
 */
class RolePivot extends Pivot
{
}
<?php

declare(strict_types=1);

namespace Barryvdh\LaravelIdeHelper\Tests\Console\ModelsCommand\PivotOnRelatedModel\Models\Pivots;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Concerns\AsPivot;

/**
 * @method static \Illuminate\Database\Eloquent\Builder<static>|TraitPivot newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|TraitPivot newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|TraitPivot query()
 * @mixin \Eloquent
 */
class TraitPivot extends Model
{
    use AsPivot;
}
<?php

declare(strict_types=1);

namespace Barryvdh\LaravelIdeHelper\Tests\Console\ModelsCommand\PivotOnRelatedModel\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property-read \Barryvdh\LaravelIdeHelper\Tests\Console\ModelsCommand\PivotOnRelatedModel\Models\Pivots\RolePivot|\Illuminate\Database\Eloquent\Relations\Pivot|null $pivot
 * @property-read \Barryvdh\LaravelIdeHelper\Tests\Console\ModelsCommand\PivotOnRelatedModel\Models\Pivots\TraitPivot|null $grant
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Role newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Role newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Role query()
 * @mixin \Eloquent
 */
class Role extends Model
{
}
<?php

declare(strict_types=1);

namespace Barryvdh\LaravelIdeHelper\Tests\Console\ModelsCommand\PivotOnRelatedModel\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Tag newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Tag newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Tag query()
 * @mixin \Eloquent
 */
class Tag extends Model
{
}
<?php

declare(strict_types=1);

namespace Barryvdh\LaravelIdeHelper\Tests\Console\ModelsCommand\PivotOnRelatedModel\Models;

use Barryvdh\LaravelIdeHelper\Tests\Console\ModelsCommand\PivotOnRelatedModel\Models\Pivots\BadgePivot;
use Barryvdh\LaravelIdeHelper\Tests\Console\ModelsCommand\PivotOnRelatedModel\Models\Pivots\RolePivot;
use Barryvdh\LaravelIdeHelper\Tests\Console\ModelsCommand\PivotOnRelatedModel\Models\Pivots\TraitPivot;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\MorphToMany;

/**
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \Barryvdh\LaravelIdeHelper\Tests\Console\ModelsCommand\PivotOnRelatedModel\Models\Badge> $badges
 * @property-read int|null $badges_count
 * @property-read bool|null $badges_exists
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \Barryvdh\LaravelIdeHelper\Tests\Console\ModelsCommand\PivotOnRelatedModel\Models\Role> $favoriteRoles
 * @property-read int|null $favorite_roles_count
 * @property-read bool|null $favorite_roles_exists
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \Barryvdh\LaravelIdeHelper\Tests\Console\ModelsCommand\PivotOnRelatedModel\Models\Role> $grantedRoles
 * @property-read int|null $granted_roles_count
 * @property-read bool|null $granted_roles_exists
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \Barryvdh\LaravelIdeHelper\Tests\Console\ModelsCommand\PivotOnRelatedModel\Models\Role> $roles
 * @property-read int|null $roles_count
 * @property-read bool|null $roles_exists
 * @property-read \Illuminate\Database\Eloquent\Collection<int, \Barryvdh\LaravelIdeHelper\Tests\Console\ModelsCommand\PivotOnRelatedModel\Models\Tag> $tags
 * @property-read int|null $tags_count
 * @property-read bool|null $tags_exists
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|User query()
 * @mixin \Eloquent
 */
class User extends Model
{
    public function badges(): MorphToMany
    {
        return $this->morphToMany(Badge::class, 'badgeable')->using(BadgePivot::class);
    }

    public function favoriteRoles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class);
    }

    public function grantedRoles()
    {
        return $this->belongsToMany(Role::class)->using(TraitPivot::class)->as('grant');
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class)->using(RolePivot::class);
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class);
    }
}
