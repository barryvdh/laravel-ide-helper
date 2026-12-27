<?php

declare(strict_types=1);

namespace Barryvdh\LaravelIdeHelper\Tests\Console\ModelsCommand\ModelConnectionResolver\Models;

use Illuminate\Database\Eloquent\Model;

class BrokenConnection extends Model
{
    protected $connection = 'missing';
}
