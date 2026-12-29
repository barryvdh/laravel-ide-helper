<?php

declare(strict_types=1);

namespace Barryvdh\LaravelIdeHelper\Tests\Console\ModelsCommand\GeneratePhpDocWithTypedScopeParameter\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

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
