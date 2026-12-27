<?php

use Composer\ClassMapGenerator\ClassMapGenerator;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Pivot;
use Illuminate\Foundation\Auth\User;
use Illuminate\Support\Facades\Gate;

// Make sure the models are loaded, to find the policies that are discovered by Laravel
if (is_dir(base_path('app/Models'))) {
    foreach (array_keys(ClassMapGenerator::createMap(base_path('app/Models'))) as $class) {
        try {
            class_exists($class);
        } catch (Throwable $e) {
            // Skip models that can't be loaded
        }
    }
}

$modelPolicies = collect(get_declared_classes())
    ->filter(fn ($class) => is_subclass_of($class, Model::class))
    ->filter(fn ($class) => !in_array($class, [
        Pivot::class,
        User::class,
    ]))
    ->filter(fn ($class) => (new ReflectionClass($class))->isInstantiable())
    ->mapWithKeys(function ($class) {
        try {
            return [$class => Gate::getPolicyFor($class)];
        } catch (Throwable $e) {
            return [$class => null];
        }
    })
    ->filter(fn ($policy) => $policy !== null);

function vsCodeGetPolicyInfo($policy, $model)
{
    $methods = (new ReflectionClass($policy))->getMethods();

    return collect($methods)->map(fn (ReflectionMethod $method) => [
        'key' => $method->getName(),
        'uri' => $method->getFileName(),
        'policy_class' => is_string($policy) ? $policy : get_class($policy),
        'model' => $model,
        'lineNumber' => $method->getStartLine(),
    ])->filter(fn ($ability) => !in_array($ability['key'], ['allow', 'deny']));
}

return collect(Gate::abilities())
    ->map(function ($policy, $key) {
        $reflection = new ReflectionFunction(Closure::fromCallable($policy));
        $policyClass = null;
        $closureThis = $reflection->getClosureThis();

        if ($closureThis && get_class($closureThis) === Illuminate\Auth\Access\Gate::class) {
            $vars = $reflection->getClosureUsedVariables();

            if (isset($vars['callback']) && is_string($vars['callback']) && str_contains($vars['callback'], '@')) {
                [$policyClass, $method] = explode('@', $vars['callback']);

                if (method_exists($policyClass, $method)) {
                    $reflection = new ReflectionMethod($policyClass, $method);
                }
            }
        }

        return [
            'key' => $key,
            'uri' => $reflection->getFileName(),
            'policy_class' => $policyClass,
            'lineNumber' => $reflection->getStartLine(),
        ];
    })
    ->values()
    ->merge(
        collect(Gate::policies())
            ->filter(fn ($policy) => class_exists($policy))
            ->flatMap(fn ($policy, $model) => vsCodeGetPolicyInfo($policy, $model)),
    )
    ->merge(
        $modelPolicies->flatMap(fn ($policy, $model) => vsCodeGetPolicyInfo($policy, $model)),
    )
    ->groupBy('key');
