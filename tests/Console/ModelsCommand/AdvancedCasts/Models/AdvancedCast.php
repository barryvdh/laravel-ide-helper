<?php

declare(strict_types=1);

namespace Barryvdh\LaravelIdeHelper\Tests\Console\ModelsCommand\AdvancedCasts\Models;

use Barryvdh\LaravelIdeHelper\Tests\Console\ModelsCommand\AdvancedCasts\Collections\AdvancedCastCollection;
use Barryvdh\LaravelIdeHelper\Tests\Console\ModelsCommand\AdvancedCasts\Collections\AdvancedCastMap;
use Barryvdh\LaravelIdeHelper\Tests\Console\ModelsCommand\AdvancedCasts\Enums\AdvancedCastEnum;
use Illuminate\Database\Eloquent\Casts\AsArrayObject;
use Illuminate\Database\Eloquent\Casts\AsBinary;
use Illuminate\Database\Eloquent\Casts\AsCollection;
use Illuminate\Database\Eloquent\Casts\AsEncryptedArrayObject;
use Illuminate\Database\Eloquent\Casts\AsEncryptedCollection;
use Illuminate\Database\Eloquent\Casts\AsEnumArrayObject;
use Illuminate\Database\Eloquent\Casts\AsEnumCollection;
use Illuminate\Database\Eloquent\Casts\AsFluent;
use Illuminate\Database\Eloquent\Casts\AsHtmlString;
use Illuminate\Database\Eloquent\Casts\AsStringable;
use Illuminate\Database\Eloquent\Casts\AsUri;
use Illuminate\Database\Eloquent\Casts\AsVector;
use Illuminate\Database\Eloquent\Model;

class AdvancedCast extends Model
{
    protected function casts(): array
    {
        return [
            'cast_to_date_serialization' => 'date:Y-m-d',
            'cast_to_datetime_serialization' => 'datetime:Y-m-d H:i:s',
            'cast_to_custom_datetime' => 'custom_datetime:Y-m-d H:i:s',
            'cast_to_immutable_date' => 'immutable_date',
            'cast_to_immutable_custom_datetime' => 'immutable_custom_datetime:Y-m-d H:i:s',
            'cast_to_immutable_datetime' => 'immutable_datetime',
            'cast_to_timestamp' => 'timestamp',
            'cast_to_encrypted' => 'encrypted',
            'cast_to_encrypted_array' => 'encrypted:array',
            'cast_to_encrypted_collection' => 'encrypted:collection',
            'cast_to_encrypted_json' => 'encrypted:json',
            'cast_to_encrypted_object' => 'encrypted:object',
            'cast_to_as_collection' => AsCollection::class,
            'cast_to_as_collection_of' => AsCollection::class . ':,' . AdvancedCastMap::class, // since 12.10
            'cast_to_as_collection_using' => AsCollection::using(AdvancedCastCollection::class),
            'cast_to_as_collection_using_and_map' => AsCollection::class . ':' . AdvancedCastCollection::class . ',' . AdvancedCastMap::class, // since 12.10
            'cast_to_as_enum_collection' => AsEnumCollection::class,
            'cast_to_as_enum_collection_of' => AsEnumCollection::of(AdvancedCastEnum::class),
            'cast_to_as_array_object' => AsArrayObject::class,
            'cast_to_as_array_object_nullable' => AsArrayObject::class . ':nullable', // since 13.33
            'cast_to_as_collection_of_callback' => AsCollection::class . ':,' . AdvancedCastMap::class . '@make', // since 12.10
            'cast_to_as_encrypted_collection' => AsEncryptedCollection::class,
            'cast_to_as_encrypted_collection_of' => AsEncryptedCollection::class . ':,' . AdvancedCastMap::class, // since 12.10
            'cast_to_as_encrypted_collection_using' => AsEncryptedCollection::using(AdvancedCastCollection::class),
            'cast_to_as_encrypted_array_object' => AsEncryptedArrayObject::class,
            'cast_to_as_enum_array_object' => AsEnumArrayObject::class,
            'cast_to_as_enum_array_object_of' => AsEnumArrayObject::of(AdvancedCastEnum::class),
            'cast_to_as_stringable' => AsStringable::class,
            'cast_to_as_stringable_nullable' => AsStringable::class,
            'cast_to_as_binary' => AsBinary::class . ':uuid', // since 12.45
            'cast_to_as_fluent' => AsFluent::class, // since 12.19
            'cast_to_as_html_string' => AsHtmlString::class, // since 12.4
            'cast_to_as_uri' => AsUri::class, // since 12.17
            'cast_to_as_vector' => AsVector::class, // since 13.28
        ];
    }
}
