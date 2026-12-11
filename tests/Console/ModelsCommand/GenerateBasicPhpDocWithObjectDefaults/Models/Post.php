<?php

declare(strict_types=1);

namespace Barryvdh\LaravelIdeHelper\Tests\Console\ModelsCommand\GenerateBasicPhpDocWithObjectDefaults\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Post extends Model
{
    public function scopeCreatedBefore(Builder $query, \DateTimeInterface $currentTime = new \DateTime()): Builder
    {
        return $query;
    }

    public function scopePublishedBetween(Builder $query, \DateTimeImmutable $from = new \DateTimeImmutable('2025-01-01'), bool $inclusive = true): Builder
    {
        return $query;
    }
}
