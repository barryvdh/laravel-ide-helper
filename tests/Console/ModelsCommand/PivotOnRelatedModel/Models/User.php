<?php

declare(strict_types=1);

namespace Barryvdh\LaravelIdeHelper\Tests\Console\ModelsCommand\PivotOnRelatedModel\Models;

use Barryvdh\LaravelIdeHelper\Tests\Console\ModelsCommand\PivotOnRelatedModel\Models\Pivots\BadgePivot;
use Barryvdh\LaravelIdeHelper\Tests\Console\ModelsCommand\PivotOnRelatedModel\Models\Pivots\RolePivot;
use Barryvdh\LaravelIdeHelper\Tests\Console\ModelsCommand\PivotOnRelatedModel\Models\Pivots\TraitPivot;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\MorphToMany;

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
