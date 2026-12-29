<?php

declare(strict_types=1);

namespace Barryvdh\LaravelIdeHelper\Tests\Console\ModelsCommand\GeneratePhpDocWithTypedScopeParameter\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/**
 * @method static Builder<static>|Comment newModelQuery()
 * @method static Builder<static>|Comment newQuery()
 * @method static Builder<static>|Comment query()
 * @method static Builder<static>|Comment typed01(bool $value) Scope with required boolean parameter
 * @method static Builder<static>|Comment typed02(bool $value = true) Scope with optional boolean parameter and default true
 * @method static Builder<static>|Comment typed03(bool $value = false) Scope with optional boolean parameter and default false
 * @method static Builder<static>|Comment typed04(string $value) Scope with required string parameter
 * @method static Builder<static>|Comment typed05(string $value = 'dummy123') Scope with optional string parameter and default value
 * @method static Builder<static>|Comment typed06(int $value) Scope with required integer parameter
 * @method static Builder<static>|Comment typed07(int $value = 123) Scope with optional integer parameter and default positive value
 * @method static Builder<static>|Comment typed08(int $value = -123) Scope with optional integer parameter and default negative value
 * @method static Builder<static>|Comment typed09(float $value) Scope with required float parameter
 * @method static Builder<static>|Comment typed10(float $value = 123) Scope with optional float parameter and default positive integer value
 * @method static Builder<static>|Comment typed11(float $value = -123) Scope with optional float parameter and default negative integer value
 * @method static Builder<static>|Comment typed12(float $value = 1.23) Scope with optional float parameter and default positive float value
 * @method static Builder<static>|Comment typed13(float $value = -1.23) Scope with optional float parameter and default negative float value
 * @method static Builder<static>|Comment typed14(?bool $value) Scope with required nullable boolean parameter
 * @method static Builder<static>|Comment typed15(?bool $value = true) Scope with optional nullable boolean parameter and default true
 * @method static Builder<static>|Comment typed16(?bool $value = false) Scope with optional nullable boolean parameter and default false
 * @method static Builder<static>|Comment typed17(?bool $value = null) Scope with optional nullable boolean parameter and default null
 * @method static Builder<static>|Comment typed18(?string $value) Scope with required nullable string parameter
 * @method static Builder<static>|Comment typed19(?string $value = 'dummy123') Scope with optional nullable string parameter and default value
 * @method static Builder<static>|Comment typed20(?string $value = null) Scope with optional nullable string parameter and default null
 * @method static Builder<static>|Comment typed21(?int $value) Scope with required nullable integer parameter
 * @method static Builder<static>|Comment typed22(?int $value = 123) Scope with optional nullable integer parameter and default positive value
 * @method static Builder<static>|Comment typed23(?int $value = -123) Scope with optional nullable integer parameter and default negative value
 * @method static Builder<static>|Comment typed24(?int $value = null) Scope with optional nullable integer parameter and default null
 * @method static Builder<static>|Comment typed25(?float $value) Scope with required float nullable parameter
 * @method static Builder<static>|Comment typed26(?float $value = 123) Scope with optional nullable float parameter and default positive integer value
 * @method static Builder<static>|Comment typed27(?float $value = -123) Scope with optional nullable float parameter and default negative integer value
 * @method static Builder<static>|Comment typed28(?float $value = 1.23) Scope with optional float parameter and default positive float value
 * @method static Builder<static>|Comment typed29(?float $value = -1.23) Scope with optional float parameter and default negative float value
 * @method static Builder<static>|Comment typed30(?float $value = null) Scope with optional float parameter and default null
 * @method static Builder<static>|Comment typed31(array<string, int> $value) Scope with an array parameter typed by its PHPDoc
 * @method static Builder<static>|Comment typed32(list<string>|null $value = null) Scope with a nullable array parameter typed by its PHPDoc
 * @method static Builder<static>|Comment typed33(list<string>|null $value = null) Scope with a nullable array parameter typed by its PHPDoc without null
 * @method static Builder<static>|Comment typed34(array<int, string>|string ...$values) Scope with a variadic parameter typed by its PHPDoc
 * @method static Builder<static>|Comment typed35(\Illuminate\Database\Eloquent\Collection<int, Comment> $value) Scope with a generic class parameter typed by its PHPDoc
 * @method static Builder<static>|Comment typed36(array $value) Scope with a PHPDoc describing another parameter
 * @method static Builder<static>|Comment typed37(\Illuminate\Database\Eloquent\Collection<int, Comment>|string $value) Scope with a union parameter mixing a generic class and a scalar typed by its PHPDoc
 * @method static Builder<static>|Comment typed38(array $value) Scope with a type alias as PHPDoc type
 * @method static Builder<static>|Comment typed39(string $value) Scope with a PHPDoc type that contradicts the native type
 * @method static Builder<static>|Comment typed40(mixed $value) Scope with required mixed parameter
 * @method static Builder<static>|Comment typed41(mixed $value = null) Scope with optional mixed parameter and default null
 * @method static Builder<static>|Comment typed42(null $value) Scope with required null parameter
 * @mixin \Eloquent
 */
class Comment extends Model
{
    /**
     * @comment Scope with required boolean parameter
     */
    protected function scopeTyped01(Builder $query, bool $value)
    {
        $query->where('type', $value);
    }

    /**
     * @comment Scope with optional boolean parameter and default true
     */
    protected function scopeTyped02(Builder $query, bool $value = true)
    {
        $query->where('type', $value);
    }

    /**
     * @comment Scope with optional boolean parameter and default false
     */
    protected function scopeTyped03(Builder $query, bool $value = false)
    {
        $query->where('type', $value);
    }

    /**
     * @comment Scope with required string parameter
     */
    protected function scopeTyped04(Builder $query, string $value)
    {
        $query->where('type', $value);
    }

    /**
     * @comment Scope with optional string parameter and default value
     */
    protected function scopeTyped05(Builder $query, string $value = 'dummy123')
    {
        $query->where('type', $value);
    }

    /**
     * @comment Scope with required integer parameter
     */
    protected function scopeTyped06(Builder $query, int $value)
    {
        $query->where('type', $value);
    }

    /**
     * @comment Scope with optional integer parameter and default positive value
     */
    protected function scopeTyped07(Builder $query, int $value = 123)
    {
        $query->where('type', $value);
    }

    /**
     * @comment Scope with optional integer parameter and default negative value
     */
    protected function scopeTyped08(Builder $query, int $value = -123)
    {
        $query->where('type', $value);
    }

    /**
     * @comment Scope with required float parameter
     */
    protected function scopeTyped09(Builder $query, float $value)
    {
        $query->where('type', $value);
    }

    /**
     * @comment Scope with optional float parameter and default positive integer value
     */
    protected function scopeTyped10(Builder $query, float $value = 123)
    {
        $query->where('type', $value);
    }

    /**
     * @comment Scope with optional float parameter and default negative integer value
     */
    protected function scopeTyped11(Builder $query, float $value = -123)
    {
        $query->where('type', $value);
    }

    /**
     * @comment Scope with optional float parameter and default positive float value
     */
    protected function scopeTyped12(Builder $query, float $value = 1.23)
    {
        $query->where('type', $value);
    }

    /**
     * @comment Scope with optional float parameter and default negative float value
     */
    protected function scopeTyped13(Builder $query, float $value = -1.23)
    {
        $query->where('type', $value);
    }

    /**
     * @comment Scope with required nullable boolean parameter
     */
    protected function scopeTyped14(Builder $query, ?bool $value)
    {
        $query->where('type', $value);
    }

    /**
     * @comment Scope with optional nullable boolean parameter and default true
     */
    protected function scopeTyped15(Builder $query, ?bool $value = true)
    {
        $query->where('type', $value);
    }

    /**
     * @comment Scope with optional nullable boolean parameter and default false
     */
    protected function scopeTyped16(Builder $query, ?bool $value = false)
    {
        $query->where('type', $value);
    }

    /**
     * @comment Scope with optional nullable boolean parameter and default null
     */
    protected function scopeTyped17(Builder $query, ?bool $value = null)
    {
        $query->where('type', $value);
    }

    /**
     * @comment Scope with required nullable string parameter
     */
    protected function scopeTyped18(Builder $query, ?string $value)
    {
        $query->where('type', $value);
    }

    /**
     * @comment Scope with optional nullable string parameter and default value
     */
    protected function scopeTyped19(Builder $query, ?string $value = 'dummy123')
    {
        $query->where('type', $value);
    }

    /**
     * @comment Scope with optional nullable string parameter and default null
     */
    protected function scopeTyped20(Builder $query, ?string $value = null)
    {
        $query->where('type', $value);
    }

    /**
     * @comment Scope with required nullable integer parameter
     */
    protected function scopeTyped21(Builder $query, ?int $value)
    {
        $query->where('type', $value);
    }

    /**
     * @comment Scope with optional nullable integer parameter and default positive value
     */
    protected function scopeTyped22(Builder $query, ?int $value = 123)
    {
        $query->where('type', $value);
    }

    /**
     * @comment Scope with optional nullable integer parameter and default negative value
     */
    protected function scopeTyped23(Builder $query, ?int $value = -123)
    {
        $query->where('type', $value);
    }

    /**
     * @comment Scope with optional nullable integer parameter and default null
     */
    protected function scopeTyped24(Builder $query, ?int $value = null)
    {
        $query->where('type', $value);
    }

    /**
     * @comment Scope with required float nullable parameter
     */
    protected function scopeTyped25(Builder $query, ?float $value)
    {
        $query->where('type', $value);
    }

    /**
     * @comment Scope with optional nullable float parameter and default positive integer value
     */
    protected function scopeTyped26(Builder $query, ?float $value = 123)
    {
        $query->where('type', $value);
    }

    /**
     * @comment Scope with optional nullable float parameter and default negative integer value
     */
    protected function scopeTyped27(Builder $query, ?float $value = -123)
    {
        $query->where('type', $value);
    }

    /**
     * @comment Scope with optional float parameter and default positive float value
     */
    protected function scopeTyped28(Builder $query, ?float $value = 1.23)
    {
        $query->where('type', $value);
    }

    /**
     * @comment Scope with optional float parameter and default negative float value
     */
    protected function scopeTyped29(Builder $query, ?float $value = -1.23)
    {
        $query->where('type', $value);
    }

    /**
     * @comment Scope with optional float parameter and default null
     */
    protected function scopeTyped30(Builder $query, ?float $value = null)
    {
        $query->where('type', $value);
    }

    /**
     * @comment Scope with an array parameter typed by its PHPDoc
     * @param Builder $query
     * @param array<string, int> $value
     */
    protected function scopeTyped31(Builder $query, array $value)
    {
        $query->whereIn('type', $value);
    }

    /**
     * @comment Scope with a nullable array parameter typed by its PHPDoc
     * @param list<string>|null $value
     */
    protected function scopeTyped32(Builder $query, ?array $value = null)
    {
        $query->whereIn('type', $value);
    }

    /**
     * @comment Scope with a nullable array parameter typed by its PHPDoc without null
     * @param list<string> $value
     */
    protected function scopeTyped33(Builder $query, ?array $value = null)
    {
        $query->whereIn('type', $value);
    }

    /**
     * @comment Scope with a variadic parameter typed by its PHPDoc
     * @param array<int, string>|string ...$values
     */
    protected function scopeTyped34(Builder $query, array|string ...$values)
    {
        $query->whereIn('type', $values);
    }

    /**
     * @comment Scope with a generic class parameter typed by its PHPDoc
     * @param Collection<int, Comment> $value
     */
    protected function scopeTyped35(Builder $query, Collection $value)
    {
        $query->whereIn('id', $value->modelKeys());
    }

    /**
     * @comment Scope with a PHPDoc describing another parameter
     * @param array<int, string> $other
     */
    protected function scopeTyped36(Builder $query, array $value)
    {
        $query->whereIn('type', $value);
    }

    /**
     * @comment Scope with a union parameter mixing a generic class and a scalar typed by its PHPDoc
     * @param Collection<int, Comment>|string $value
     */
    protected function scopeTyped37(Builder $query, Collection|string $value)
    {
        $query->where('type', $value);
    }

    /**
     * @comment Scope with a type alias as PHPDoc type
     * @param CommentFilters $value
     */
    protected function scopeTyped38(Builder $query, array $value)
    {
        $query->whereIn('type', $value);
    }

    /**
     * @comment Scope with a PHPDoc type that contradicts the native type
     * @param array<int, string> $value
     */
    protected function scopeTyped39(Builder $query, string $value)
    {
        $query->where('type', $value);
    }

    /**
     * @comment Scope with required mixed parameter
     */
    protected function scopeTyped40(Builder $query, mixed $value)
    {
        $query->where('type', $value);
    }

    /**
     * @comment Scope with optional mixed parameter and default null
     */
    protected function scopeTyped41(Builder $query, mixed $value = null)
    {
        $query->where('type', $value);
    }

    /**
     * @comment Scope with required null parameter
     */
    protected function scopeTyped42(Builder $query, null $value)
    {
        $query->where('type', $value);
    }
}
