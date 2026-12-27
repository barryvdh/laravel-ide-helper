<?php

declare(strict_types=1);

namespace Barryvdh\LaravelIdeHelper\Tests\Console\ModelsCommand\ArrayShapes\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class Simple extends Model
{
    /**
     * @return array{longitude: float|null, latitude: float|null}
     */
    public function getCenterAttribute(): array
    {
        return ['longitude' => null, 'latitude' => null];
    }

    /**
     * @return array{
     *     Carbon: string,
     *     date?: Carbon
     * }|null The last visit
     */
    public function getVisitAttribute(): ?array
    {
        return null;
    }

    /**
     * @return list<array{id: int, date: Carbon}>
     */
    public function getVisitsAttribute(): array
    {
        return [];
    }
}
