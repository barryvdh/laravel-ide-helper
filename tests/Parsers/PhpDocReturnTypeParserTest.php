<?php

declare(strict_types=1);

namespace Barryvdh\LaravelIdeHelper\Tests\Parsers;

use Barryvdh\LaravelIdeHelper\Parsers\PhpDocReturnTypeParser;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class PhpDocReturnTypeParserTest extends TestCase
{
    /**
     * @param array<string, string> $namespaceAliases
     */
    #[DataProvider('provideReturnTypes')]
    public function testParse(string $typeAlias, array $namespaceAliases, ?string $expected): void
    {
        $parser = new PhpDocReturnTypeParser($typeAlias, $namespaceAliases);

        $this->assertSame($expected, $parser->parse());
    }

    /**
     * @return array<string, array{string, array<string, string>, ?string}>
     */
    public static function provideReturnTypes(): array
    {
        $aliases = [
            'Collection' => '\Illuminate\Database\Eloquent\Collection',
            'Support' => '\Illuminate\Support',
            'Widget' => '\App\Models\Widget',
            'Model' => '\Illuminate\Database\Eloquent\Model',
            'BaseModel' => '\App\Models\BaseModel',
            'CanBeAssigned' => '\App\Contracts\CanBeAssigned',
            'MorphTo' => '\Illuminate\Database\Eloquent\Relations\MorphTo',
        ];

        return [
            'imported generic type' => [
                'Collection<int, Widget>',
                $aliases,
                '\Illuminate\Database\Eloquent\Collection<int, \App\Models\Widget>',
            ],
            'fqcn generic type colliding with imported short name' => [
                '\Illuminate\Support\Collection<array-key, string>',
                $aliases,
                '\Illuminate\Support\Collection<array-key, string>',
            ],
            'fqcn generic type with imported template argument' => [
                '\Illuminate\Support\Collection<int, Widget>',
                $aliases,
                '\Illuminate\Support\Collection<int, \App\Models\Widget>',
            ],
            'fqcn generic type with nested fqcn template argument colliding with import' => [
                '\Illuminate\Support\Collection<int, \App\Other\Collection>',
                $aliases,
                '\Illuminate\Support\Collection<int, \App\Other\Collection>',
            ],
            'namespace-aliased relative generic type colliding with imported short name' => [
                'Support\Collection<array-key, string>',
                $aliases,
                '\Illuminate\Support\Collection<array-key, string>',
            ],
            'unaliased relative generic type does not fall back to short-name alias' => [
                'Other\Collection<array-key, string>',
                $aliases,
                null,
            ],
            'fqcn generic type with trailing description' => [
                '\Illuminate\Support\Collection<array-key, string> List of tags -> sorted',
                $aliases,
                '\Illuminate\Support\Collection<array-key, string>',
            ],
            'nullable union with trailing null returns null to preserve union' => [
                '\Illuminate\Support\Collection<array-key, string>|null',
                $aliases,
                null,
            ],
            'nullable union with leading null returns null to preserve union' => [
                'null|\Illuminate\Support\Collection<array-key, string>',
                $aliases,
                null,
            ],
            'template argument with array suffix and digits' => [
                '\Illuminate\Support\Collection<int, Widget[]|Model2>',
                $aliases,
                '\Illuminate\Support\Collection<int, \App\Models\Widget[]|Model2>',
            ],
            'morphTo intersection with $this' => [
                'MorphTo<(BaseModel&CanBeAssigned), $this>',
                $aliases,
                '\Illuminate\Database\Eloquent\Relations\MorphTo<(\App\Models\BaseModel&\App\Contracts\CanBeAssigned), $this>',
            ],
            'non-generic type returns null' => [
                '\Illuminate\Support\Collection',
                $aliases,
                null,
            ],
            'unaliased keyword generic type returns null' => [
                'array<int, string>',
                $aliases,
                null,
            ],
        ];
    }
}
