<?php

use Illuminate\Routing\Route;
use Illuminate\Routing\UrlGenerator;
use Illuminate\Support\Facades\Artisan;
use Symfony\Component\Console\Output\BufferedOutput;

$routes = new class () {
    public function all()
    {
        return collect(app('router')->getRoutes()->getRoutes())
            ->map(fn (Route $route) => $this->getRoute($route))
            ->merge($this->getFolioRoutes());
    }

    protected function getFolioRoutes()
    {
        try {
            $output = new BufferedOutput();

            Artisan::call('folio:list', ['--json' => true], $output);

            return collect(json_decode($output->fetch(), true))->map(fn ($route) => $this->getFolioRoute($route));
        } catch (Throwable $e) {
            return [];
        }
    }

    protected function getFolioRoute($route)
    {
        return [
            'method' => $route['method'],
            'uri' => $route['uri'],
            'name' => $route['name'],
            'action' => null,
            'parameters' => [],
            'filename' => $route['view'],
            'line' => 0,
        ];
    }

    protected function getRoute(Route $route)
    {
        try {
            $reflection = $this->getRouteReflection($route);
        } catch (Throwable $e) {
            $reflection = null;
        }

        return [
            'method' => collect($route->methods())
                ->filter(fn ($method) => $method !== 'HEAD')
                ->implode('|'),
            'uri' => $route->uri(),
            'name' => $route->getName(),
            'action' => $route->getActionName(),
            'parameters' => $route->parameterNames(),
            'filename' => $reflection ? $reflection->getFileName() : null,
            'line' => $reflection ? $reflection->getStartLine() : null,
        ];
    }

    protected function getRouteReflection(Route $route)
    {
        if ($route->getActionName() === 'Closure') {
            return new ReflectionFunction($route->getAction()['uses']);
        }

        if (!str_contains($route->getActionName(), '@')) {
            return new ReflectionClass($route->getActionName());
        }

        try {
            return new ReflectionMethod($route->getControllerClass(), $route->getActionMethod());
        } catch (Throwable $e) {
            $namespace = app(UrlGenerator::class)->getRootControllerNamespace()
                ?? (app()->getNamespace() . 'Http\Controllers');

            return new ReflectionMethod(
                $namespace . '\\' . ltrim($route->getControllerClass(), '\\'),
                $route->getActionMethod(),
            );
        }
    }
};

return $routes->all();
