<?php

declare(strict_types=1);

namespace Barryvdh\LaravelIdeHelper\Tests\Console\ModelsCommand\GeneratedColumns\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    protected $table = 'generated_columns';

    public function setLegacyValueAttribute(int $value): void
    {
        $this->attributes['input'] = $value / 4;
    }

    protected function modernValue(): Attribute
    {
        return new Attribute(
            set: function (int $value): array {
                return ['input' => $value / 5];
            },
        );
    }
}
