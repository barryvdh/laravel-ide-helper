<?php

declare(strict_types=1);

namespace Barryvdh\LaravelIdeHelper\Tests\Console\ModelsCommand\AttributeGenerics\Concerns;

use Illuminate\Database\Eloquent\Casts\Attribute;

trait HasAddress
{
    /**
     * @return Attribute<Address, never>
     */
    protected function traitAddress(): Attribute
    {
        return Attribute::get(fn (): Address => new Address());
    }

    /**
     * @return Attribute<?Address, never>
     */
    protected function nullableTraitAddress(): Attribute
    {
        return Attribute::get(fn (): ?Address => null);
    }
}
