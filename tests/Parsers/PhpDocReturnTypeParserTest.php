<?php

declare(strict_types=1);

namespace Barryvdh\LaravelIdeHelper\Tests\Parsers;

use Barryvdh\LaravelIdeHelper\Parsers\PhpDocReturnTypeParser;
use Barryvdh\Reflection\DocBlock\Tag\ReturnTag;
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

    #[DataProvider('provideReturnTags')]
    public function testCompleteReturnTagType(string $content, string $type, string $description): void
    {
        $tag = new ReturnTag('return', $content);

        PhpDocReturnTypeParser::completeReturnTagType($tag);

        $this->assertSame($type, $tag->getType());
        $this->assertSame($description, $tag->getDescription());
    }

    /**
     * @return array<string, array{string, string, string}>
     */
    public static function provideReturnTags(): array
    {
        return [
            'no spaces' => ['string|null The name', 'string|null', 'The name'],
            'array shape' => ['array{a: int, b: string|null}', 'array{a: int, b: string|null}', ''],
            'with description' => ['array{a: int}|null The value', 'array{a: int}|null', 'The value'],
            'nested' => ['list<array{a: array{b: int}}> Rows', 'list<array{a: array{b: int}}>', 'Rows'],
            'list of shapes' => ['array{a: int}[]', 'array{a: int}[]', ''],
            'multiple lines' => ["array{\n    a: int,\n    b: int\n}", 'array{ a: int, b: int }', ''],
            'quoted bracket' => ["array{a: '} x', b: int} Text", "array{a: '} x', b: int}", 'Text'],
            'unbalanced' => ['array{a: int', '\\array{a:', 'int'],
        ];
    }

    public function testResolveClassNamesSkipsKeysAndStrings(): void
    {
        $parser = new PhpDocReturnTypeParser('', ['Widget' => '\App\Widget']);

        $this->assertSame(
            "array{Widget: \App\Widget, Widget?: 'a Widget', type: \App\Widget::TYPE}",
            $parser->resolveClassNames("array{Widget: Widget, Widget?: 'a Widget', type: Widget::TYPE}")
        );
    }
}
