<?php

declare(strict_types=1);

namespace Barryvdh\LaravelIdeHelper\Tests\Console\ModelsCommand\PivotOnRelatedModel\Models;

use Illuminate\Database\Eloquent\Model;

class Broken extends Model
{
    public function __construct()
    {
        throw new \RuntimeException('This model is broken');
    }
}
