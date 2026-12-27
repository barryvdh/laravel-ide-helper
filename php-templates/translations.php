<?php

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\File;

$translator = new class () {
    protected $loader;

    public function all()
    {
        $this->loader = app('translator')->getLoader();

        $paths = $this->getPaths();
        $jsonPaths = method_exists($this->loader, 'jsonPaths') ? $this->loader->jsonPaths() : [];
        $final = [];

        // Only the keys are used, so don't keep the values of every locale in memory
        foreach ($paths as $path) {
            $final += $this->collectFromPath($path);
        }

        foreach (array_merge($jsonPaths, $paths) as $path) {
            $final += $this->collectFromJsonPath($path);
        }

        foreach ($this->loader->namespaces() as $namespace => $path) {
            $final += $this->collectFromPath($path, $namespace);

            // Published translations can have groups or locales that the package doesn't have
            foreach ($paths as $langPath) {
                $final += $this->collectFromPath("{$langPath}/vendor/{$namespace}", $namespace);
            }
        }

        return $final;
    }

    protected function getPaths()
    {
        $reflection = new ReflectionClass($this->loader);
        $property = null;

        if ($reflection->hasProperty('paths')) {
            $property = $reflection->getProperty('paths');
        } elseif ($reflection->hasProperty('path')) {
            $property = $reflection->getProperty('path');
        }

        if ($property !== null) {
            return Arr::wrap($property->getValue($this->loader));
        }

        return [app()->langPath()];
    }

    protected function collectFromPath(string $path, ?string $namespace = null)
    {
        // Packages can register a path like __DIR__ . '/../lang'
        $realPath = realpath($path);
        $keys = [];

        if ($realPath === false || !is_dir($realPath)) {
            return $keys;
        }

        foreach (File::allFiles($realPath) as $file) {
            if ($file->getExtension() === 'php') {
                $keys += $this->fromPhpFile($file, $realPath, $namespace);
            }
        }

        return $keys;
    }

    protected function collectFromJsonPath(string $path)
    {
        $keys = [];

        foreach (glob($path . '/*.json') ?: [] as $file) {
            $json = json_decode(file_get_contents($file), true);

            if (is_array($json)) {
                $keys += array_fill_keys(array_keys($json), true);
            }
        }

        return $keys;
    }

    protected function fromPhpFile($file, $path, $namespace)
    {
        $relativePath = str($file->getPathname())
            ->after($path . DIRECTORY_SEPARATOR)
            ->replace(DIRECTORY_SEPARATOR, '/');

        $lang = $relativePath->before('/')->value();
        $group = $relativePath->after('/')->replaceLast('.php', '')->value();

        // lang/vendor has the published translations, those are collected with their namespace
        if ($namespace === null && $lang === 'vendor') {
            return [];
        }

        $key = $namespace ? "{$namespace}::{$group}" : $group;
        $keys = [];

        foreach ($this->getDotted($lang, $group, $namespace) as $dotKey => $value) {
            if (!is_array($value)) {
                $keys["{$key}.{$dotKey}"] = true;
            }
        }

        return $keys;
    }

    protected function getDotted($lang, $group, $namespace)
    {
        try {
            // Use the loader instead of __(), because the translator remembers everything it has loaded
            return Arr::dot($this->loader->load($lang, $group, $namespace));
        } catch (Throwable $e) {
            // Most likely, in this case, the lang file doesn't return an array
            return [];
        }
    }
};

return collect($translator->all());
