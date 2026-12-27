<?php

function vsCodeGetTranslationKeysFromFile(Symfony\Component\Finder\SplFileInfo $file, $namespace): array
{
    if ($file->getExtension() !== 'php') {
        return [];
    }

    // en/auth/passwords.php has the locale "en" and the group "auth/passwords"
    $relativePath = str_replace(DIRECTORY_SEPARATOR, '/', $file->getRelativePathname());
    [$lang, $group] = array_pad(explode('/', substr($relativePath, 0, -4), 2), 2, null);

    if ($group === null) {
        return [];
    }

    // lang/vendor has the published translations of packages, those are collected by their namespace
    if (!$namespace && $lang === 'vendor') {
        return [];
    }

    $baseKey = $namespace ? "{$namespace}::{$group}" : $group;

    try {
        $translations = require $file->getPathname();
    } catch (Throwable $e) {
        return [];
    }

    if (!is_array($translations)) {
        return [];
    }

    $keys = [];

    foreach (Illuminate\Support\Arr::dot($translations) as $key => $value) {
        if (!is_array($value)) {
            $keys["{$baseKey}.{$key}"] = true;
        }
    }

    return $keys;
}

function vscodeCollectTranslations(string $path, ?string $namespace = null)
{
    $realPath = realpath($path);

    if (!is_dir($realPath)) {
        return collect();
    }

    $keys = [];

    foreach (Illuminate\Support\Facades\File::allFiles($realPath) as $file) {
        $keys += vsCodeGetTranslationKeysFromFile($file, $namespace);
    }

    return collect($keys);
}

$loader = app('translator')->getLoader();
$namespaces = $loader->namespaces();

$reflection = new ReflectionClass($loader);
$property = $reflection->hasProperty('paths')
    ? $reflection->getProperty('paths')
    : $reflection->getProperty('path');

$paths = Illuminate\Support\Arr::wrap($property->getValue($loader));

$default = collect($paths)->flatMap(
    fn ($path) => vscodeCollectTranslations($path)
);

$namespaced = collect($namespaces)->flatMap(
    fn ($path, $namespace) => collect($paths)
        ->map(fn ($langPath) => "{$langPath}/vendor/{$namespace}")
        ->prepend($path)
        ->flatMap(fn ($path) => vscodeCollectTranslations($path, $namespace))
);

return $default->merge($namespaced);
