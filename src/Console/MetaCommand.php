<?php

/**
 * Laravel IDE Helper Generator
 *
 * @author    Barry vd. Heuvel <barryvdh@gmail.com>
 * @copyright 2015 Barry vd. Heuvel / Fruitcake Studio (http://www.fruitcakestudio.nl)
 * @license   http://www.opensource.org/licenses/mit-license.php MIT
 * @link      https://github.com/barryvdh/laravel-ide-helper
 */

namespace Barryvdh\LaravelIdeHelper\Console;

use Dotenv\Parser\Entry;
use Dotenv\Parser\Parser;
use Illuminate\Console\Command;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\View\Factory;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Collection;
use RuntimeException;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * A command to generate phpstorm meta data
 *
 * @author Barry vd. Heuvel <barryvdh@gmail.com>
 */
class MetaCommand extends Command
{
    /**
     * The console command name.
     *
     * @var string
     */
    protected $name = 'ide-helper:meta';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Generate metadata for PhpStorm';

    /** @var \Illuminate\Contracts\Filesystem\Filesystem */
    protected $files;

    /** @var Factory */
    protected $view;

    /** @var Repository */
    protected $config;

    protected $methods = [
        'new \Illuminate\Contracts\Container\Container',
        '\Illuminate\Container\Container::makeWith(0)',
        '\Illuminate\Contracts\Container\Container::get(0)',
        '\Illuminate\Contracts\Container\Container::make(0)',
        '\Illuminate\Contracts\Container\Container::makeWith(0)',
        '\App::get(0)',
        '\App::make(0)',
        '\App::makeWith(0)',
        '\app(0)',
        '\resolve(0)',
        '\Psr\Container\ContainerInterface::get(0)',
    ];

    protected $configMethods = [
        '\config()',
        '\Illuminate\Config\Repository::get()',
        '\Illuminate\Support\Facades\Config::get()',
    ];

    protected $userMethods = [
        '\auth()->user()',
        '\Illuminate\Contracts\Auth\Guard::user()',
        '\Illuminate\Support\Facades\Auth::user()',
        '\request()->user()',
        '\Illuminate\Http\Request::user()',
        '\Illuminate\Support\Facades\Request::user()',
    ];

    protected $templateCache = [];

    /**
     *
     * @param Filesystem $files
     * @param Factory $view
     * @param Repository $config
     */
    public function __construct(
        Filesystem $files,
        Factory $view,
        Repository $config
    ) {
        $this->files = $files;
        $this->view = $view;
        $this->config = $config;
        parent::__construct();
    }

    /**
     * Execute the console command.
     *
     * @return void
     */
    public function handle()
    {
        $ourAutoloader = $this->registerClassAutoloadExceptions();

        $bindings = [];
        foreach ($this->getAbstracts() as $abstract) {
            // Validator and seeder cause problems
            if (in_array($abstract, ['validator', 'seeder'])) {
                continue;
            }

            try {
                $concrete = $this->laravel->make($abstract);

                if ($concrete === null) {
                    throw new RuntimeException("Cannot create instance for '$abstract', received 'null'");
                }

                $reflectionClass = new \ReflectionClass($concrete);
                if (is_object($concrete) && !$reflectionClass->isAnonymous() && $abstract !== get_class($concrete)) {
                    $bindings[$abstract] = get_class($concrete);
                }
            } catch (\Throwable $e) {
                if ($this->output->getVerbosity() >= OutputInterface::VERBOSITY_VERBOSE) {
                    $this->comment("Cannot make '$abstract': " . $e->getMessage());
                }
            }
        }

        $this->unregisterClassAutoloadExceptions($ourAutoloader);

        $configValues = $this->getConfigs()->pluck('value', 'name')->map(function ($value, $key) {
            return gettype($value);
        });

        $defaultUserModel = $this->config->get('auth.providers.users.model', $this->config->get('auth.model', 'App\User'));

        $content = $this->view->make('ide-helper::meta', [
            'bindings' => $bindings,
            'methods' => $this->methods,
            'configMethods' => $this->configMethods,
            'configValues' => $configValues,
            'expectedArgumentSets' => $this->getExpectedArgumentSets(),
            'expectedArguments' => $this->getExpectedArguments(),
            'userModel' => $defaultUserModel,
            'userMethods' => $this->userMethods,
        ])->render();

        $filename = $this->option('filename');
        $written = $this->files->put($filename, $content);

        if ($written !== false) {
            $this->info("A new meta file was written to $filename");
        } else {
            $this->error("The meta file could not be created at $filename");
        }
    }

    /**
     * Get a list of abstracts from the Laravel Application.
     *
     * @return array
     */
    protected function getAbstracts()
    {
        $abstracts = $this->laravel->getBindings();

        // Return the abstract names only
        $keys = array_keys($abstracts);

        sort($keys);

        return $keys;
    }

    /**
     * Register an autoloader the throws exceptions when a class is not found.
     *
     * @return callable
     */
    protected function registerClassAutoloadExceptions(): callable
    {
        $aliases = array_filter([...$this->getAbstracts(), 'config'], fn ($abstract) => !str_contains($abstract, '\\'));

        $autoloader = function ($class) use ($aliases) {
            // ignore aliases as they're meant to be resolved elsewhere
            if (in_array($class, $aliases, true)) {
                return;
            }

            // Don't throw when class existence is being checked via class_exists(),
            // interface_exists(), trait_exists(), or enum_exists(). These functions
            // expect the autoloader to return gracefully when the class doesn't exist.
            // Throwing here would break libraries that use class_exists() to check for
            // optional dependencies (e.g. Doctrine ORM checking for removed classes).
            // The same goes for is_subclass_of() and is_a(). The container calls is_subclass_of()
            // with names like 'request' and 'routes' when there is a beforeResolving() callback.
            $existsFunctions = ['class_exists', 'interface_exists', 'trait_exists', 'enum_exists', 'is_subclass_of', 'is_a'];
            foreach (debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 3) as $frame) {
                if (isset($frame['function']) && in_array($frame['function'], $existsFunctions, true)) {
                    return;
                }
            }

            throw new \ReflectionException("Class '$class' not found.");
        };

        spl_autoload_register($autoloader);

        return $autoloader;
    }

    protected function getExpectedArgumentSets()
    {
        $argumentSets = [
            'auth' => $this->loadTemplate('auth')->keys()->filter()->toArray(),
            'configs' => $this->getConfigs()->pluck('name')->filter()->toArray(),
            'middleware' => $this->loadTemplate('middleware')->keys()->filter()->toArray(),
            'routes' => $this->loadTemplate('routes')->pluck('name')->filter()->toArray(),
            'views' => $this->loadTemplate('views')->pluck('key')->filter()->map(function ($value) {
                return (string) $value;
            })->toArray(),
            'translations' => $this->loadTemplate('translations')->filter()->keys()->map(function ($key) {
                return (string) $key;
            })->toArray(),
            'env' => $this->getEnv(),
        ];

        if (!$this->shouldWriteMetaViews()) {
            unset($argumentSets['views']);
        }

        return $argumentSets;
    }

    /**
     * Whether the views are written to the meta file.
     */
    protected function shouldWriteMetaViews(): bool
    {
        return (bool) $this->config->get('ide-helper.meta_views', true);
    }

    protected function getExpectedArguments()
    {
        $arguments = [
            [
                'class' => '\Illuminate\Support\Facades\Gate',
                'method' => [
                    'has',
                    'allows',
                    'denies',
                    'check',
                    'any',
                    'none',
                    'authorize',
                    'inspect',
                ],
                'argumentSet' => 'auth',
            ],
            [
                'class' => ['\Illuminate\Support\Facades\Route', '\Illuminate\Support\Facades\Auth', 'Illuminate\Foundation\Auth\Access\Authorizable'],
                'method' => ['can', 'cannot', 'cant'],
                'argumentSet' => 'auth',
            ],
            [
                'class' => ['Illuminate\Contracts\Auth\Access\Authorizable'],
                'method' => ['can'],
                'argumentSet' => 'auth',
            ],
            [
                'class' => ['\Illuminate\Config\Repository', '\Illuminate\Support\Facades\Config'],
                'method' => [
//                    'get',    // config() and Config::Get() are added with return type hints already
                    'getMany',
                    'set',
                    'string',
                    'integer',
                    'boolean',
                    'float',
                    'array',
                    'prepend',
                    'push',
                ],
                'argumentSet' => 'configs',
            ],
            [
                'class' => ['\Illuminate\Support\Facades\Route', '\Illuminate\Routing\Router'],
                'method' => ['middleware', 'withoutMiddleware'],
                'argumentSet' => 'middleware',
            ],
            [
                'method' => ['route', 'to_route', 'signedRoute'],
                'argumentSet' => 'routes',
            ],
            [
                'class' => [
                    '\Illuminate\Support\Facades\Redirect',
                    '\Illuminate\Support\Facades\URL',
                    '\Illuminate\Routing\Redirector',
                    '\Illuminate\Routing\UrlGenerator',
                ],
                'method' => ['route', 'signedRoute', 'temporarySignedRoute'],
                'argumentSet' => 'routes',
            ],
            [
                'method' => 'view',
                'argumentSet' => 'views',
            ],
            [
                'class' => ['\Illuminate\Support\Facades\View', '\Illuminate\View\Factory'],
                'method' => 'make',
                'argumentSet' => 'views',
            ],
            [
                'method' => ['__', 'trans'],
                'argumentSet' => 'translations',
            ],
            [
                'class' => ['\Illuminate\Contracts\Translation\Translator'],
                'method' => ['get'],
                'argumentSet' => 'translations',
            ],
            [
                'method' => 'env',
                'argumentSet' => 'env',
            ],
            [
                'class' => '\Illuminate\Support\Env',
                'method' => 'get',
                'argumentSet' => 'env',
            ],
        ];

        if (!$this->shouldWriteMetaViews()) {
            $arguments = array_values(array_filter($arguments, function (array $argument): bool {
                return ($argument['argumentSet'] ?? null) !== 'views';
            }));
        }

        return $arguments;
    }

    /**
     * Get the config entries from the configs template, with a base path at the start of a
     * key segment made relative (when enabled), so the keys don't depend on where the app lives.
     * The relative path uses forward slashes, so the keys are the same on every OS, and is
     * '.' for the base path itself ('./' with a trailing separator).
     *
     * @return Collection
     */
    protected function getConfigs()
    {
        $configs = $this->loadTemplate('configs');

        if (!$this->config->get('ide-helper.meta_relative_config_keys', true)) {
            return $configs;
        }

        $pattern = '/(^|\.)' . preg_quote(rtrim(base_path(), '/\\'), '/') . '([\/\\\\].*)?$/s';

        return $configs->map(function ($config) use ($pattern) {
            if (isset($config['name'])) {
                $config['name'] = preg_replace_callback($pattern, function ($matches) {
                    $suffix = str_replace('\\', '/', $matches[2] ?? '');

                    return $matches[1] . ($suffix === '' || $suffix === '/' ? '.' . $suffix : substr($suffix, 1));
                }, $config['name']);
            }

            return $config;
        });
    }

    /**
     * @return Collection
     */
    protected function loadTemplate($name)
    {
        if (!isset($this->templateCache[$name])) {
            $file =  __DIR__ . '/../../php-templates/' . basename($name) . '.php';
            try {
                $value = $this->files->requireOnce($file) ?: [];
            } catch (\Throwable $e) {
                $value = [];
                $this->warn('Cannot load template for ' . $name . ': ' . $e->getMessage());
            }

            if (!$value instanceof Collection) {
                $value = collect($value);
            }
            $this->templateCache[$name] = $value;
        }

        return $this->templateCache[$name];
    }

    /**
     * Get the console command options.
     *
     * @return array
     */
    protected function getOptions()
    {
        $filename = $this->config->get('ide-helper.meta_filename');

        return [
            ['filename', 'F', InputOption::VALUE_OPTIONAL, 'The path to the meta file', $filename],
        ];
    }

    protected function getEnv()
    {
        $envPath = base_path('.env');
        if (!file_exists($envPath)) {
            return [];
        }

        $parser = new Parser();
        $entries = $parser->parse(file_get_contents($envPath));

        return collect($entries)->map(function (Entry $entry) {
            return $entry->getName();
        });
    }

    /**
     * Remove our custom autoloader that we pushed onto the autoload stack
     *
     * @param callable $ourAutoloader
     */
    private function unregisterClassAutoloadExceptions(callable $ourAutoloader): void
    {
        spl_autoload_unregister($ourAutoloader);
    }
}
