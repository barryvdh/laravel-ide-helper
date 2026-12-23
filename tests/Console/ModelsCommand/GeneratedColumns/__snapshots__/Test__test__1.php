<?php

declare(strict_types=1);

namespace Barryvdh\LaravelIdeHelper\Tests\Console\ModelsCommand\GeneratedColumns\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $input
 * @property-read int|null $virtual_value
 * @property-read int|null $stored_value
 * @property int|null $legacy_value
 * @property int $modern_value
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Product newModelQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Product newQuery()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Product query()
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Product whereId($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Product whereInput($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Product whereLegacyValue($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Product whereModernValue($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Product whereStoredValue($value)
 * @method static \Illuminate\Database\Eloquent\Builder<static>|Product whereVirtualValue($value)
 * @mixin \Eloquent
 */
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
