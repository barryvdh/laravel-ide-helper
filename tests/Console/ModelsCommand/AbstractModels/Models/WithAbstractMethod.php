<?php

declare(strict_types=1);

namespace Barryvdh\LaravelIdeHelper\Tests\Console\ModelsCommand\AbstractModels\Models;

use Illuminate\Database\Eloquent\Model;

abstract class WithAbstractMethod extends Model
{
    protected $table = 'simples';

    abstract public function label(): string;
}
