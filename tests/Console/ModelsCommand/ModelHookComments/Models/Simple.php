<?php

declare(strict_types=1);

namespace Barryvdh\LaravelIdeHelper\Tests\Console\ModelsCommand\ModelHookComments\Models;

use Illuminate\Database\Eloquent\Model;

class Simple extends Model
{
    /**
     * @comment Comment from the accessor
     */
    public function getFullNameAttribute(): string
    {
        return '';
    }

    /**
     * @comment Unchanged comment
     */
    public function getNicknameAttribute(): string
    {
        return '';
    }
}
