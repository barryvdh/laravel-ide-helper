<?php

declare(strict_types=1);

namespace Barryvdh\LaravelIdeHelper\Parsers;

use Barryvdh\Reflection\DocBlock\Tag\ReturnTag;

class PhpDocReturnTypeParser
{
    /**
     * @var string
     */
    private string $typeAlias;

    /**
     * @var array
     */
    private array $namespaceAliases;

    /**
     * @param string $typeAlias
     * @param array $namespaceAliases
     */
    public function __construct(string $typeAlias, array $namespaceAliases)
    {
        $this->typeAlias = $typeAlias;
        $this->namespaceAliases = $namespaceAliases;
    }

    /**
     * @return string|null
     */
    public function parse(): string|null
    {
        $matches = [];
        if (preg_match('/^(\\\\?\w+(?:\\\\\w+)*)(<(?:[^<>]|(?2))*>)(?:\s.*)?$/s', trim($this->typeAlias), $matches) !== 1) {
            return null;
        }

        $resolvedClass = $this->resolveClassName($matches[1]);
        if ($resolvedClass === null) {
            return null;
        }

        return $resolvedClass . $this->parseTemplate($matches[2]);
    }

    /**
     * @param string|null $template
     * @return string
     */
    private function parseTemplate(string|null $template): string
    {
        if ($template === null || $template === '') {
            return '';
        }

        return $this->resolveClassNames($template);
    }

    /**
     * Resolve the imported class names in a type, except for quoted strings and the keys of array shapes.
     */
    public function resolveClassNames(string $type): string
    {
        return (string) preg_replace_callback(
            '/\'[^\']*\'|"[^"]*"|\$[A-Za-z0-9_]+|[A-Za-z0-9_\\\\-]++(?!\??:(?!:))/',
            fn (array $matches): string => $this->resolveClassName($matches[0]) ?? $matches[0],
            $type
        );
    }

    /**
     * The return tag ends its type at the first space, which breaks types like `array{id: int}`.
     * Move the part up to the matching closing bracket from the description back to the type.
     */
    public static function completeReturnTagType(ReturnTag $tag): void
    {
        $content = trim($tag->getContent());
        $length = strlen($content);
        $depth = 0;
        $quote = null;

        for ($i = 0; $i < $length; $i++) {
            $character = $content[$i];

            if ($quote !== null) {
                $quote = $character === $quote ? null : $quote;
            } elseif ($depth > 0 && ($character === '"' || $character === "'")) {
                $quote = $character;
            } elseif (str_contains('<([{', $character)) {
                $depth++;
            } elseif (str_contains('>)]}', $character)) {
                $depth--;
            } elseif ($depth === 0 && ctype_space($character)) {
                break;
            }
        }

        $type = substr($content, 0, $i);

        // Leave types without spaces and types with unbalanced brackets as they are
        if ($depth !== 0 || $quote !== null || !preg_match('/\s/', $type)) {
            return;
        }

        $tag->setDescription(trim(substr($content, $i)));
        $tag->setType((string) preg_replace('/\s+/', ' ', $type));
    }

    private function resolveClassName(string $className): ?string
    {
        if (str_starts_with($className, '\\')) {
            return $className;
        }

        if (str_contains($className, '\\')) {
            [$firstSegment, $rest] = explode('\\', $className, 2);

            if (!empty($this->namespaceAliases[$firstSegment])) {
                return $this->namespaceAliases[$firstSegment] . '\\' . $rest;
            }

            return null;
        }

        if (!empty($this->namespaceAliases[$className])) {
            return $this->namespaceAliases[$className];
        }

        return null;
    }
}
