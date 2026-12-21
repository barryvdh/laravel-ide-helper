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
        preg_match('/^(\\\\?[\w\\\\]+)(<.*>)/s', trim($this->typeAlias), $matches);

        if (count($matches) < 3) {
            return null;
        }

        $class = $this->resolveClass($matches[1]);

        if ($class === null) {
            return null;
        }

        return $class . $this->parseTemplate($matches[2] ?? null);
    }

    /**
     * Resolve the class name of a generic type against the namespace
     * aliases of the file it was declared in.
     *
     * A fully-qualified name (leading backslash) is already resolved and
     * is returned as-is, even when its short name collides with an import.
     * A partially-qualified name resolves through its first segment when
     * that segment is an import alias. Anything else is left to the
     * caller's own type resolution.
     */
    private function resolveClass(string $class): string|null
    {
        if (str_starts_with($class, '\\')) {
            return $class;
        }

        if (!empty($this->namespaceAliases[$class])) {
            return $this->namespaceAliases[$class];
        }

        if (str_contains($class, '\\')) {
            [$firstSegment, $rest] = explode('\\', $class, 2);

            if (!empty($this->namespaceAliases[$firstSegment])) {
                return $this->namespaceAliases[$firstSegment] . '\\' . $rest;
            }
        }

        return null;
    }

    /**
     * @param string|null $template
     * @return string
     */
    private function parseTemplate(string|null $template): string
    {
        if ($template  === null || $template === '') {
            return '';
        }

        $type = '';
        $result = '';

        foreach (str_split($template) as $char) {
            $match = preg_match('/[A-z]/', $char);

            if (!$match) {
                $type = $this->namespaceAliases[$type] ?? $type;
                $result .= $type;
                $result .= $char;
                $type = '';

                continue;
            }

            $type .= $char;
        }

        return $result;
    }
}
