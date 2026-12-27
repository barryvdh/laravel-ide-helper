<?php

use Symfony\Component\Finder\Finder;

$blade = new class () {
    public function getAllViews()
    {
        $finder = app('view')->getFinder();

        $paths = collect($finder->getPaths())->flatMap(fn ($path) => $this->findViews($path));

        // Blade registers anonymous component paths with a hash as namespace, those aren't usable as view name
        $hints = collect($finder->getHints())
            ->filter(
                fn ($_, $key) => !(strlen($key) === 32 && ctype_xdigit($key))
            )->flatMap(
                fn ($paths, $key) => collect($paths)->flatMap(
                    fn ($path) => collect($this->findViews($path))->map(
                        fn ($value) => array_merge($value, ['key' => "{$key}::{$value['key']}"])
                    )
                )
            );

        [$local, $vendor] = $paths
            ->merge($hints)
            ->values()
            ->partition(fn ($v) => !$v['isVendor']);

        return $local
            ->sortBy('key', SORT_NATURAL)
            ->merge($vendor->sortBy('key', SORT_NATURAL));
    }

    protected function findViews($path)
    {
        $paths = [];

        if (!is_dir($path)) {
            return $paths;
        }

        $files = Finder::create()
            ->files()
            ->name('*.blade.php')
            ->in($path);

        foreach ($files as $file) {
            $paths[] = [
                'path' => str_replace(base_path(DIRECTORY_SEPARATOR), '', $file->getRealPath()),
                'isVendor' => str_contains($file->getRealPath(), base_path('vendor')),
                'key' => str($file->getRealPath())
                    ->replace(realpath($path), '')
                    ->replace('.blade.php', '')
                    ->ltrim(DIRECTORY_SEPARATOR)
                    ->replace(DIRECTORY_SEPARATOR, '.'),
            ];
        }

        return $paths;
    }
};

return $blade->getAllViews();
