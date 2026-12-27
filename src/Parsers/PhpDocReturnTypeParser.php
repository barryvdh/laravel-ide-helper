<?php

declare(strict_types=1);

namespace Barryvdh\LaravelIdeHelper\Parsers;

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

        return (string) preg_replace_callback(
            '/\$[A-Za-z0-9_]+|[A-Za-z0-9_\\\\-]+/',
            fn (array $matches): string => $this->resolveClassName($matches[0]) ?? $matches[0],
            $template
        );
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
