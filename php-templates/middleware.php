<?php

function vsCodeGetMiddlewareMethod(ReflectionClass $reflected): ReflectionMethod
{
    return match (true) {
        $reflected->hasMethod('__invoke') => $reflected->getMethod('__invoke'),
        default => $reflected->getMethod('handle'),
    };
}

function vsCodeGetMiddlewareLine(ReflectionClass $reflected, ReflectionMethod $method): ?int
{
    return $method->getFileName() === $reflected->getFileName()
        ? $method->getStartLine()
        : null;
}

return collect(app("Illuminate\Contracts\Http\Kernel")->getMiddlewareGroups())
    ->merge(app("Illuminate\Contracts\Http\Kernel")->getRouteMiddleware())
    ->merge(app('router')->getMiddleware())
    ->map(function ($middleware, $key) {
        $result = [
            'class' => null,
            'uri' => null,
            'startLine' => null,
            'parameters' => null,
            'groups' => [],
        ];

        if (is_array($middleware)) {
            $result['groups'] = collect($middleware)->map(function ($m) {
                if (!class_exists($m)) {
                    return [
                        'class' => $m,
                        'uri' => null,
                        'startLine' => null,
                    ];
                }

                $reflected = new ReflectionClass($m);
                $reflectedMethod = vsCodeGetMiddlewareMethod($reflected);

                return [
                    'class' => $m,
                    'uri' => $reflected->getFileName(),
                    'startLine' => vsCodeGetMiddlewareLine($reflected, $reflectedMethod),
                ];
            })->all();

            return $result;
        }

        if (is_string($middleware) && !class_exists($middleware)) {
            return array_merge($result, ['class' => $middleware]);
        }

        $reflected = new ReflectionClass($middleware);
        $reflectedMethod = vsCodeGetMiddlewareMethod($reflected);

        $result = array_merge($result, [
            'class' => $middleware,
            'uri' => $reflected->getFileName(),
            'startLine' => vsCodeGetMiddlewareLine($reflected, $reflectedMethod),
        ]);

        $parameters = collect($reflectedMethod->getParameters())
            ->filter(function ($rc) {
                return $rc->getName() !== 'request' && $rc->getName() !== 'next';
            })
            ->map(function ($rc) {
                return $rc->getName() . ($rc->isVariadic() ? '...' : '');
            });

        if ($parameters->isEmpty()) {
            return $result;
        }

        return array_merge($result, [
            'parameters' => $parameters->implode(','),
        ]);
    });
