<?php

declare(strict_types=1);

namespace Barryvdh\LaravelIdeHelper\Tests\Console\ModelsCommand\MagicWhereExistingMethods\Models;

use Illuminate\Database\Eloquent\Model;

class Simple extends Model
{
    protected $table = 'magic_where';
}
