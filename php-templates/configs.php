<?php

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\File;
use Symfony\Component\Finder\SplFileInfo;

$local = collect(is_dir(config_path()) ? File::allFiles(config_path()) : [])
    ->filter(fn (SplFileInfo $file) => $file->getExtension() === 'php')
    ->map(fn (SplFileInfo $file) => $file->getPathname())
    ->map(fn ($path) => [
        (string) str($path)
            ->replace([config_path(DIRECTORY_SEPARATOR), '.php'], '')
            ->replace(DIRECTORY_SEPARATOR, '.'),
        $path,
    ]);

$vendor = collect(glob(base_path('vendor/**/**/config/*.php')))->map(fn (
    $path
) => [
    (string) str($path)
        ->afterLast('/config/')
        ->replace('.php', '')
        ->replace('/', '.'),
    $path,
]);

$configPaths = $local
    ->merge($vendor)
    ->groupBy(0)
    ->map(fn ($items) => $items->pluck(1));

function vsCodeGetConfigValue($value, $key, $configPaths)
{
    static $cachedParsed = [];

    $parts = explode('.', $key);
    $toFind = $key;
    $found = null;

    while (count($parts) > 0) {
        $toFind = implode('.', $parts);

        if ($configPaths->has($toFind)) {
            $found = $toFind;
            break;
        }

        array_pop($parts);
    }

    if ($found === null) {
        return null;
    }

    $file = null;
    $line = null;

    if ($found === $key) {
        $file = $configPaths->get($found)[0];
    } else {
        foreach ($configPaths->get($found) as $path) {
            $cachedParsed[$path] ??= token_get_all(file_get_contents($path));

            $keysToFind = str($key)
                ->replaceFirst($found, '')
                ->ltrim('.')
                ->explode('.');

            if (is_numeric($keysToFind->last())) {
                $index = $keysToFind->pop();

                if ($index !== '0') {
                    return null;
                }

                $key = collect(explode('.', $key));
                $key->pop();
                $key = $key->implode('.');
                $value = [];
            }

            $nextKey = $keysToFind->shift();
            $expectedDepth = 1;

            $depth = 0;

            foreach ($cachedParsed[$path] as $token) {
                if ($token === '[') {
                    $depth++;
                }

                if ($token === ']') {
                    $depth--;
                }

                if (!is_array($token)) {
                    continue;
                }

                $str = trim($token[1], '"\'');

                if (
                    $str === $nextKey &&
                    $depth === $expectedDepth &&
                    $token[0] === T_CONSTANT_ENCAPSED_STRING
                ) {
                    $nextKey = $keysToFind->shift();
                    $expectedDepth++;

                    if ($nextKey === null) {
                        $file = $path;
                        $line = $token[2];
                        break;
                    }
                }
            }

            if ($file) {
                break;
            }
        }
    }

    return [
        'name' => $key,
        'value' => $value,
        'file' => $file === null ? null : str_replace(base_path(DIRECTORY_SEPARATOR), '', $file),
        'line' => $line,
    ];
}

function vsCodeUnpackDottedKey($value, $key)
{
    $arr = [$key => $value];
    $parts = explode('.', $key);
    array_pop($parts);

    while (count($parts)) {
        $parent = implode('.', $parts);

        // A key can also contain a dot itself, e.g. a domain or path
        if (config()->has($parent)) {
            $arr[$parent] = [];
        }

        array_pop($parts);
    }

    return $arr;
}

return collect(Arr::dot(config()->all()))
    ->mapWithKeys(fn ($value, $key) => vsCodeUnpackDottedKey($value, $key))
    ->map(fn ($value, $key) => vsCodeGetConfigValue($value, $key, $configPaths))
    ->filter()
    ->unique('name')
    ->values();
