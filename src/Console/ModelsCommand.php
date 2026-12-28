<?php

/**
 * Laravel IDE Helper Generator
 *
 * @author    Barry vd. Heuvel <barryvdh@gmail.com>
 * @copyright 2014 Barry vd. Heuvel / Fruitcake Studio (http://www.fruitcakestudio.nl)
 * @license   http://www.opensource.org/licenses/mit-license.php MIT
 * @link      https://github.com/barryvdh/laravel-ide-helper
 */

namespace Barryvdh\LaravelIdeHelper\Console;

use Barryvdh\LaravelIdeHelper\Contracts\ModelConnectionResolverInterface;
use Barryvdh\LaravelIdeHelper\Contracts\ModelHookInterface;
use Barryvdh\LaravelIdeHelper\Generator;
use Barryvdh\LaravelIdeHelper\Method;
use Barryvdh\LaravelIdeHelper\Parsers\PhpDocReturnTypeParser;
use Barryvdh\Reflection\DocBlock;
use Barryvdh\Reflection\DocBlock\Context;
use Barryvdh\Reflection\DocBlock\ContextFactory;
use Barryvdh\Reflection\DocBlock\Serializer as DocBlockSerializer;
use Barryvdh\Reflection\DocBlock\Tag;
use Composer\ClassMapGenerator\ClassMapGenerator;
use Illuminate\Console\Command;
use Illuminate\Contracts\Config\Repository;
use Illuminate\Contracts\Database\Eloquent\Castable;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Contracts\Database\Eloquent\CastsInboundAttributes;
use Illuminate\Database\Eloquent\Casts\AsArrayObject;
use Illuminate\Database\Eloquent\Casts\AsCollection;
use Illuminate\Database\Eloquent\Casts\AsEnumCollection;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Database\Eloquent\Relations\MorphPivot;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Database\Eloquent\Relations\Pivot;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Database\Schema\Builder;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\View\Factory as ViewFactory;
use ReflectionClass;
use ReflectionNamedType;
use ReflectionObject;
use ReflectionType;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Throwable;

/**
 * A command to generate autocomplete information for your IDE
 *
 * @author Barry vd. Heuvel <barryvdh@gmail.com>
 */
class ModelsCommand extends Command
{
    protected const RELATION_TYPES = [
        'hasMany' => HasMany::class,
        'hasManyThrough' => HasManyThrough::class,
        'hasOneThrough' => HasOneThrough::class,
        'belongsToMany' => BelongsToMany::class,
        'hasOne' => HasOne::class,
        'belongsTo' => BelongsTo::class,
        'morphOne' => MorphOne::class,
        'morphTo' => MorphTo::class,
        'morphMany' => MorphMany::class,
        'morphToMany' => MorphToMany::class,
        'morphedByMany' => MorphToMany::class,
    ];

    /**
     * @var Filesystem $files
     */
    protected $files;

    /**
     * @var Repository
     */
    protected $config;

    /** @var ViewFactory */
    protected $view;

    /**
     * The console command name.
     *
     * @var string
     */
    protected $name = 'ide-helper:models';

    /**
     * @var string
     */
    protected $filename;

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Generate autocompletion for models';

    protected $write_model_magic_where;
    protected $write_model_in_builder_return_types = true;
    protected $write_model_relation_count_properties;
    protected $write_model_relation_exists_properties;
    protected $properties = [];
    protected $methods = [];
    protected $write = false;
    protected $write_mixin = false;
    protected $dirs = [];
    protected $reset;
    protected $phpstorm_noinspections;
    protected $write_model_external_builder_methods;
    protected ?ModelConnectionResolverInterface $connectionResolver = null;
    protected bool $runningModelHooks = false;
    /**
     * @var array<string, \SplFileObject>
     */
    protected $fileCache = [];
    /**
     * @var array<string, Context>
     */
    protected $contextCache = [];
    /**
     * @var array<string, array<int, string>>
     */
    protected $localTypeAliasCache = [];
    /**
     * @var array<string, true>
     */
    protected $nullableColumns = [];
    /**
     * @var string[]
     */
    protected $foreignKeyConstraintsColumns = [];

    /**
     * During initialization we use Laravels Date Facade to
     * determine the actual date class and store it here.
     *
     * @var string
     */
    protected $dateClass;

    /**
     * @param Filesystem $files
     */
    public function __construct(Filesystem $files, Repository $config, ViewFactory $view)
    {
        $this->config = $config;
        $this->files = $files;
        $this->view = $view;
        parent::__construct();
    }

    /**
     * Execute the console command.
     *
     * @return void
     */
    public function handle()
    {
        $this->filename = $this->laravel['config']->get('ide-helper.models_filename', '_ide_helper_models.php');
        $filename = $this->option('filename') ?? $this->filename;
        $this->write = $this->option('write');
        $this->write_mixin = $this->option('write-mixin');
        $this->dirs = array_merge(
            $this->laravel['config']->get('ide-helper.model_locations', []),
            $this->option('dir')
        );
        $model = $this->argument('model');
        $ignore = $this->option('ignore');
        $this->reset = $this->option('reset');
        $this->phpstorm_noinspections = $this->option('phpstorm-noinspections');
        $this->write_model_magic_where = $this->laravel['config']->get('ide-helper.write_model_magic_where', true);
        $this->write_model_external_builder_methods = $this->laravel['config']->get('ide-helper.write_model_external_builder_methods', true);
        $this->write_model_in_builder_return_types =
            $this->laravel['config']->get('ide-helper.write_model_in_builder_return_types', true);
        $this->write_model_relation_count_properties =
            $this->laravel['config']->get('ide-helper.write_model_relation_count_properties', true);
        $this->write_model_relation_exists_properties =
            $this->laravel['config']->get('ide-helper.write_model_relation_exists_properties', false);

        $this->write = $this->write_mixin ? true : $this->write;
        //If filename is default and Write is not specified, ask what to do
        if (!$this->write && $filename === $this->filename && !$this->option('nowrite')) {
            if (
                $this->confirm(
                    "Do you want to overwrite the existing model files? Choose no to write to $filename instead"
                )
            ) {
                $this->write = true;
            }
        }

        $this->dateClass = class_exists(\Illuminate\Support\Facades\Date::class)
            ? '\\' . get_class(\Illuminate\Support\Facades\Date::now())
            : '\Illuminate\Support\Carbon';

        $resolverClass = $this->laravel['config']->get('ide-helper.model_connection_resolver');
        if ($resolverClass !== null) {
            $resolver = $this->laravel->make($resolverClass);
            if (!$resolver instanceof ModelConnectionResolverInterface) {
                throw new \RuntimeException(
                    'Your IDE helper model connection resolver must implement ' .
                    ModelConnectionResolverInterface::class
                );
            }
            $this->connectionResolver = $resolver;
        }

        $content = $this->generateDocs($model, $ignore);

        if (!$this->write || $this->write_mixin) {
            $written = $this->files->put($filename, $content);
            if ($written !== false) {
                $this->info("Model information was written to $filename");
            } else {
                $this->error("Failed to write model information to $filename");
            }
        }

        $helperFilename = $this->config->get('ide-helper.filename');
        $writeHelper = $this->option('write-eloquent-helper');

        if (!$writeHelper && !$this->files->exists($helperFilename) && ($this->write || $this->write_mixin)) {
            if ($this->confirm("{$helperFilename} does not exist.
            Do you want to generate a minimal helper to generate the Eloquent methods?")) {
                $writeHelper = true;
            }
        }

        if ($writeHelper) {
            $generator = new Generator($this->config, $this->view, $this->getOutput());
            $content = $generator->generateEloquent();
            $written = $this->files->put($helperFilename, $content);
            if ($written !== false) {
                $this->info("Eloquent helper was written to $helperFilename");
            } else {
                $this->error("Failed to write eloquent helper to $helperFilename");
            }
        }
    }


    /**
     * Get the console command arguments.
     *
     * @return array
     */
    protected function getArguments()
    {
        return [
            ['model', InputArgument::OPTIONAL | InputArgument::IS_ARRAY, 'Which models to include', []],
        ];
    }

    /**
     * Get the console command options.
     *
     * @return array
     */
    protected function getOptions()
    {
        return [
            ['filename', 'F', InputOption::VALUE_OPTIONAL, 'The path to the helper file'],
            ['dir', 'D', InputOption::VALUE_OPTIONAL | InputOption::VALUE_IS_ARRAY,
                'The model dir, supports glob patterns', [], ],
            ['write', 'W', InputOption::VALUE_NONE, 'Write to Model file'],
            ['write-mixin', 'M', InputOption::VALUE_NONE,
                "Write models to {$this->filename} and adds @mixin to each model, avoiding IDE duplicate declaration warnings",
            ],
            ['write-eloquent-helper', 'E', InputOption::VALUE_NONE,
                'Write Eloquent helper file to _ide_helper.php',
            ],
            ['nowrite', 'N', InputOption::VALUE_NONE, 'Don\'t write to Model file'],
            ['reset', 'R', InputOption::VALUE_NONE, 'Remove the original phpdocs instead of appending'],
            ['smart-reset', 'r', InputOption::VALUE_NONE, 'Retained for compatibility, while it no longer has any effect'],
            ['phpstorm-noinspections', 'p', InputOption::VALUE_NONE,
                'Add PhpFullyQualifiedNameUsageInspection and PhpUnnecessaryFullyQualifiedNameInspection PHPStorm ' .
                'noinspection tags',
            ],
            ['ignore', 'I', InputOption::VALUE_OPTIONAL, 'Which models to ignore', ''],
        ];
    }

    protected function generateDocs($loadModels, $ignore = '')
    {
        $output = "<?php

// @formatter:off
// phpcs:ignoreFile
/**
 * A helper file for your Eloquent Models
 * Copy the phpDocs from this file to the correct Model,
 * And remove them from this file, to prevent double declarations.
 *
 * @author Barry vd. Heuvel <barryvdh@gmail.com>
 */
\n\n";

        if (empty($loadModels)) {
            $models = $this->loadModels();
        } else {
            $models = [];
            foreach ($loadModels as $model) {
                $models = array_merge($models, explode(',', $model));
            }
        }

        $ignore = array_merge(
            explode(',', $ignore),
            $this->laravel['config']->get('ide-helper.ignored_models', [])
        );

        foreach ($models as $name) {
            if (in_array($name, $ignore)) {
                if ($this->output->getVerbosity() >= OutputInterface::VERBOSITY_VERBOSE) {
                    $this->comment("Ignoring model '$name'");
                }
                continue;
            }
            $this->properties = [];
            $this->methods = [];
            $this->foreignKeyConstraintsColumns = [];
            if (class_exists($name)) {
                try {
                    // handle abstract classes, interfaces, ...
                    $reflectionClass = new ReflectionClass($name);

                    if (!$reflectionClass->isSubclassOf('Illuminate\Database\Eloquent\Model')) {
                        continue;
                    }

                    $this->comment("Loading model '$name'", OutputInterface::VERBOSITY_VERBOSE);

                    if ($reflectionClass->IsInstantiable()) {
                        $model = $this->laravel->make($name);
                    } else {
                        // Abstract models cannot be instantiated, analyze an
                        // anonymous subclass instead. Interfaces and abstract
                        // models with abstract methods are still ignored.
                        $model = $this->makeAbstractModel($reflectionClass);

                        if ($model === null) {
                            continue;
                        }
                    }

                    $this->connectionResolver?->resolve($model);

                    try {
                        $this->getPropertiesFromTable($model);
                    } finally {
                        $this->connectionResolver?->after($model);
                    }

                    if (method_exists($model, 'getCasts')) {
                        $this->castPropertiesType($model);
                    }

                    $this->getPropertiesFromMethods($model);
                    $this->getSoftDeleteMethods($model);
                    $this->getCollectionMethods($model);
                    $this->getFactoryMethods($model);

                    $this->runModelHooks($model);

                    $output                .= $this->createPhpDocs($name);
                    $ignore[]              = $name;
                    $this->nullableColumns = [];
                } catch (Throwable $e) {
                    $this->error('Exception: ' . $e->getMessage() .
                        "\nCould not analyze class $name.\n\nTrace:\n" .
                        $e->getTraceAsString());
                }
            }
        }

        return $output;
    }

    /**
     * Create an instance of an abstract model class through an anonymous
     * subclass, so its table, casts, relations and scopes can be analyzed
     * like a concrete model. Returns null when the class is not an abstract
     * model or declares abstract methods, which an empty subclass cannot
     * implement.
     */
    protected function makeAbstractModel(ReflectionClass $reflectionClass): ?Model
    {
        if (!$reflectionClass->isAbstract() || $reflectionClass->isInterface()) {
            return null;
        }

        foreach ($reflectionClass->getMethods() as $method) {
            if ($method->isAbstract()) {
                return null;
            }
        }

        $className = $reflectionClass->getName();

        // The class name is interpolated into eval(), only allow plain
        // fully qualified class names.
        if (!preg_match('/^[a-zA-Z_\x80-\xff][a-zA-Z0-9_\x80-\xff]*(\\\\[a-zA-Z_\x80-\xff][a-zA-Z0-9_\x80-\xff]*)*$/', $className)) {
            return null;
        }

        // The anonymous subclass would derive its table, foreign key and
        // morph class from its own generated name instead of the abstract
        // model, so correct those when the model does not override them.
        $methods = '';

        if ($reflectionClass->getMethod('getForeignKey')->getDeclaringClass()->getName() === Model::class) {
            $foreignKey = Str::snake($reflectionClass->getShortName())
                . '_' . ($reflectionClass->getDefaultProperties()['primaryKey'] ?? 'id');
            $methods .= 'public function getForeignKey() { return ' . var_export($foreignKey, true) . '; }';
        }

        if ($reflectionClass->getMethod('getMorphClass')->getDeclaringClass()->getName() !== $className) {
            $methods .= 'public function getMorphClass() { return ' . var_export($className, true) . '; }';
        }

        /** @var Model $model */
        $model = eval('return new class extends \\' . $className . ' { ' . $methods . ' };');

        if (empty($reflectionClass->getDefaultProperties()['table'] ?? null)) {
            $model->setTable(Str::snake(Str::pluralStudly($reflectionClass->getShortName())));
        }

        return $model;
    }

    /**
     * The class name to use in generated phpDocs for a model instance. For
     * the anonymous subclass of an abstract model this is the abstract
     * model itself.
     */
    protected function getModelClassName(Model $model): string
    {
        $reflection = new ReflectionObject($model);

        if ($reflection->isAnonymous() && $reflection->getParentClass() !== false) {
            return $reflection->getParentClass()->getName();
        }

        return get_class($model);
    }

    protected function loadModels()
    {
        $models = [];
        foreach ($this->dirs as $dir) {
            if (is_dir(base_path($dir))) {
                $dir = base_path($dir);
            }

            $dirs = glob($dir, GLOB_ONLYDIR);
            foreach ($dirs as $dir) {
                if (!is_dir($dir)) {
                    $this->error("Cannot locate directory '{$dir}'");
                    continue;
                }

                if (file_exists($dir)) {
                    $classMap = ClassMapGenerator::createMap($dir);

                    // Sort list so it's stable across different environments
                    ksort($classMap);

                    foreach ($classMap as $model => $path) {
                        $models[] = $model;
                    }
                }
            }
        }
        return $models;
    }

    /**
     * cast the properties's type from $casts.
     *
     * @param Model $model
     */
    public function castPropertiesType($model)
    {
        $casts = $model->getCasts();
        foreach ($casts as $name => $type) {
            if (Str::startsWith($type, 'decimal:')) {
                $type = 'decimal';
            } elseif (Str::startsWith($type, 'custom_datetime:')) {
                $type = 'date';
            } elseif (Str::startsWith($type, 'date:')) {
                $type = 'date';
            } elseif (Str::startsWith($type, 'datetime:')) {
                $type = 'date';
            } elseif (Str::startsWith($type, 'immutable_custom_datetime:')) {
                $type = 'immutable_date';
            } elseif (Str::startsWith($type, 'immutable_date:')) {
                $type = 'immutable_date';
            } elseif (Str::startsWith($type, 'immutable_datetime:')) {
                $type = 'immutable_datetime';
            } elseif (Str::startsWith($type, 'encrypted:')) {
                $type = Str::after($type, ':');
            }

            $params = [];

            switch ($type) {
                case 'boolean':
                case 'bool':
                    $realType = 'bool';
                    break;
                case 'decimal':
                    $realType = 'numeric';
                    break;
                case 'encrypted':
                case 'string':
                case 'hashed':
                    $realType = 'string';
                    break;
                case 'array':
                case 'json':
                    $realType = 'array<array-key, mixed>';
                    break;
                case 'object':
                    $realType = 'object';
                    break;
                case 'int':
                case 'integer':
                case 'timestamp':
                    $realType = 'int';
                    break;
                case 'real':
                case 'double':
                case 'float':
                    $realType = 'float';
                    break;
                case 'date':
                case 'datetime':
                    $realType = $this->dateClass;
                    break;
                case 'immutable_date':
                case 'immutable_datetime':
                    $realType = '\Carbon\CarbonImmutable';
                    break;
                case 'collection':
                    $realType = '\Illuminate\Support\Collection<array-key, mixed>';
                    break;
                case AsArrayObject::class:
                    $realType = '\Illuminate\Database\Eloquent\Casts\ArrayObject<array-key, mixed>';
                    break;
                default:
                    // In case of an optional custom cast parameter , only evaluate
                    // the `$type` until the `:`
                    $type = strtok($type, ':');
                    $realType = class_exists($type) ? ('\\' . $type) : 'mixed';
                    $this->setProperty($name, null, true, true);

                    $params = strtok(':');
                    $params = $params ? explode(',', $params) : [];
                    break;
            }

            if (!isset($this->properties[$name])) {
                continue;
            }
            if ($this->isInboundCast($realType)) {
                continue;
            }

            if (Str::startsWith($type, AsCollection::class)) {
                $realType = $this->getTypeInModel($model, $params[0] ?? null) ?: '\Illuminate\Support\Collection';
                $relatedModel = $this->getTypeInModel($model, $params[1] ?? null);
                if ($relatedModel) {
                    $realType = $this->getCollectionTypeHint($realType, $relatedModel);
                }
            }

            if (Str::startsWith($type, AsEnumCollection::class)) {
                $realType = '\Illuminate\Support\Collection';
                $relatedModel = $this->getTypeInModel($model, $params[0] ?? null);
                if ($relatedModel) {
                    $realType = $this->getCollectionTypeHint($realType, $relatedModel);
                }
            }

            $realType = $this->checkForCastableCasts($realType, $params);
            $realType = $this->checkForCustomLaravelCasts($realType);
            $realType = $this->getTypeOverride($realType);
            $realType = $this->getTypeInModel($model, $realType);
            $realType = $this->applyNullability($realType, isset($this->nullableColumns[$name]));

            $this->properties[$name]['type'] = $realType;
        }
    }

    protected function applyNullability(?string $type, bool $isNullable): ?string
    {
        if (!$type) {
            return null;
        }

        $nullString = null;

        // Find instance of:
        // A) start of string or non-word character (like space or pipe) followed by 'null|'
        // B) '|null' followed by end of string or non-word character (like space or pipe)
        // This will find 'or null' instances at the beginning, middle or end of a type string,
        // but will exclude solo/pure null instances and null being part of a type's name (e.g. class 'Benull').
        if (preg_match('/(?:(?:^|\W)(null\|))|(\|null(?:$|\W))/', $type, $matches) === 1) {
            $nullString = array_pop($matches);
        }

        // Return the current type string if:
        // A) the type can be null and the type contains a null instance
        // B) the type can not be null and the type does not contain a null instance
        if (!($isNullable xor $nullString)) {
            return $type;
        }

        if ($isNullable) {
            $type = $this->wrapIntersectionType($type) . '|null';
        } else {
            $type = str_replace($nullString, '', $type);
        }

        return $type;
    }

    /**
     * Wraps a bare intersection type in parentheses for correct DNF syntax.
     *
     * For example, `A&B` becomes `(A&B)` so that adding `|null` produces
     * `(A&B)|null` instead of the ambiguous `A&B|null`.
     * Types that are already parenthesized or contain union types are returned as-is.
     */
    protected function wrapIntersectionType(string $type): string
    {
        if (str_contains($type, '&') && !str_contains($type, '|') && $type[0] !== '(') {
            return '(' . $type . ')';
        }

        return $type;
    }

    /**
     * Returns the override type for the give type.
     *
     * @param string $type
     * @return string|null
     */
    protected function getTypeOverride($type)
    {
        $typeOverrides = $this->laravel['config']->get('ide-helper.type_overrides', []);

        return $typeOverrides[$type] ?? $type;
    }

    /**
     * Laravel converts the name in a magic where to snake case, so it only works when that results in the column name.
     * For example, `whereCreatedAt()` always uses `created_at`, also when the column is called `createdAt`.
     */
    protected function supportsMagicWhere(string $column): bool
    {
        $name = substr(Str::camel('where_' . $column), strlen('where'));

        return strcasecmp(Str::snake($name), $column) === 0;
    }

    /**
     * Load the properties from the database table.
     *
     * @param Model $model
     *
     */
    public function getPropertiesFromTable($model)
    {
        $table = $model->getTable();
        $schema = $model->getConnection()->getSchemaBuilder();
        $columns = $schema->getColumns($table);
        $driverName = $model->getConnection()->getDriverName();


        if (!$columns) {
            return;
        }

        $this->setForeignKeys($schema, $table);
        foreach ($columns as $column) {
            $name = $column['name'];
            if (in_array($name, $model->getDates())) {
                $type = $this->dateClass;
            } else {
                // Match types to php equivalent
                $type = match ($column['type_name']) {
                    'tinyint', 'bit',
                    'integer', 'int', 'int4',
                    'smallint', 'int2',
                    'mediumint',
                    'bigint', 'int8' => 'int',

                    'boolean', 'bool' => 'bool',

                    'float', 'real', 'float4',
                    'double', 'float8' => 'float',

                    'decimal', 'numeric' => 'numeric',

                    default => 'string',
                };
            }

            if ($column['nullable']) {
                $this->nullableColumns[$name] = true;
            }
            $this->setProperty(
                $name,
                $this->getTypeInModel($model, $type),
                true,
                !isset($column['generation']),
                $column['comment'],
                $column['nullable']
            );
            if ($this->write_model_magic_where && $this->supportsMagicWhere($name)) {
                $builderClass = $this->write_model_external_builder_methods
                    ? get_class($model->newModelQuery())
                    : '\Illuminate\Database\Eloquent\Builder';
                $whereMethod = Str::camel('where_' . $name);

                // Existing methods like `whereDate()` are never forwarded to the magic where
                if (method_exists($builderClass, $whereMethod) || method_exists(QueryBuilder::class, $whereMethod)) {
                    continue;
                }

                $this->setMethod(
                    $whereMethod,
                    $this->getMethodType($model, $builderClass),
                    ['$value']
                );
            }
        }
    }

    /**
     * @param Model $model
     */
    public function getPropertiesFromMethods($model)
    {
        $reflectionClass = new ReflectionClass($model);
        $reflections = $reflectionClass->getMethods();
        if ($reflections) {
            // Filter out private methods because they can't be used to generate magic properties and HasAttributes'
            // methods that resemble mutators but aren't.
            $reflections = array_filter($reflections, function (\ReflectionMethod $methodReflection) {
                return !$methodReflection->isPrivate() && !(
                    $methodReflection->getDeclaringClass()->getName() === Model::class && (
                        $methodReflection->getName() === 'setClassCastableAttribute' ||
                        $methodReflection->getName() === 'setEnumCastableAttribute'
                    )
                );
            });
            // https://github.com/barryvdh/laravel-ide-helper/issues/1664
            $reflections = array_filter($reflections, function (\ReflectionMethod $methodReflection) {
                return !($methodReflection->getName() === 'getUseFactoryAttribute');
            });
            sort($reflections);
            foreach ($reflections as $reflection) {
                $type = $this->getReturnTypeFromReflection($reflection);
                $isAttribute = is_a($type, '\Illuminate\Database\Eloquent\Casts\Attribute', true);
                $method = $reflection->getName();
                if (
                    Str::startsWith($method, 'get') && Str::endsWith($method, 'Attribute') && $method !== 'getAttribute'
                ) {
                    //Magic get<name>Attribute
                    $name = Str::snake(substr($method, 3, -9));
                    if (!empty($name)) {
                        $type = $this->getReturnType($reflection);
                        $type = $this->getTypeInModel($model, $type);
                        $comment = $this->getCommentFromDocBlock($reflection);
                        $this->setProperty($name, $type, true, null, $comment);
                    }
                } elseif ($isAttribute) {
                    $types = $this->getAttributeTypes($model, $reflection);
                    $type = $this->getTypeInModel($model, $types->get('get') ?: $types->get('set')) ?: null;
                    $this->setProperty(
                        Str::snake($method),
                        $type,
                        $types->has('get') ?: null,
                        $types->has('set') ?: null,
                        $this->getCommentFromDocBlock($reflection)
                    );
                } elseif (
                    Str::startsWith($method, 'set') &&
                    Str::endsWith($method, 'Attribute') &&
                    $method !== 'setAttribute'
                ) {
                    //Magic set<name>Attribute
                    $name = Str::snake(substr($method, 3, -9));
                    if (!empty($name)) {
                        $comment = $this->getCommentFromDocBlock($reflection);
                        $this->setProperty($name, null, null, true, $comment);
                    }
                } elseif (!empty($reflection->getAttributes('Illuminate\Database\Eloquent\Attributes\Scope')) || (Str::startsWith($method, 'scope') && $method !== 'scopeQuery' && $method !== 'scope' && $method !== 'scopes')) {
                    $scopeUsingAttribute = !empty($reflection->getAttributes('Illuminate\Database\Eloquent\Attributes\Scope'));

                    //Magic scope<name>Attribute
                    $name = $scopeUsingAttribute ? $method : Str::camel(substr($method, 5));
                    if (!empty($name)) {
                        $comment = $this->getCommentFromDocBlock($reflection);
                        $args = $this->getParameters($reflection, $model);
                        //Remove the first ($query) argument
                        array_shift($args);
                        $this->setMethod(
                            $name,
                            $this->getMethodType($model, get_class($model->newModelQuery())),
                            $args,
                            $comment
                        );
                    }
                } elseif (in_array($method, ['query', 'newQuery', 'newModelQuery'])
                ) {
                    if ($this->laravel['config']->get('ide-helper.write_query_methods', true)) {
                        $this->setMethod($method, $this->getMethodType($model, get_class($model->newModelQuery())));
                    }

                    if ($this->write_model_external_builder_methods) {
                        $this->writeModelExternalBuilderMethods($model);
                    }
                } elseif (
                    !method_exists('Illuminate\Database\Eloquent\Model', $method)
                    && !Str::startsWith($method, 'get')
                ) {
                    //Use reflection to inspect the code, based on Illuminate/Support/SerializableClosure.php
                    if ($returnType = $reflection->getReturnType()) {
                        $type = $returnType instanceof ReflectionNamedType
                            ? $returnType->getName()
                            : (string)$returnType;
                    } else {
                        // php 7.x type or fallback to docblock
                        $type = (string)$this->getReturnTypeFromDocBlock($reflection);
                    }

                    $fileName = $reflection->getFileName();
                    if (!isset($this->fileCache[$fileName])) {
                        $this->fileCache[$fileName] = new \SplFileObject($fileName);
                    }
                    $file = $this->fileCache[$fileName];
                    $file->seek($reflection->getStartLine() - 1);

                    $lines = [];
                    while ($file->key() < $reflection->getEndLine()) {
                        $lines[] = $file->current();
                        $file->next();
                    }
                    $code = implode('', $lines);
                    $code = trim(preg_replace('/\s\s+/', '', $code));
                    $begin = strpos($code, 'function(');
                    $code = substr($code, $begin, strrpos($code, '}') - $begin + 1);

                    // Compare every part of a union type, e.g. `HasMany|PostQueryBuilder`
                    $returnTypes = array_map(fn ($part) => ltrim($part, '\\'), explode('|', (string)$type));

                    foreach (
                        $this->getRelationTypes() as $relation => $impl
                    ) {
                        $search = '$this->' . $relation . '(';
                        if (stripos($code, $search) || in_array(ltrim($impl, '\\'), $returnTypes, true)) {
                            //Resolve the relation's model to a Relation object.
                            if ($reflection->getNumberOfParameters()) {
                                continue;
                            }

                            $comment = $this->getCommentFromDocBlock($reflection);
                            // Adding constraints requires reading model properties which
                            // can cause errors. Since we don't need constraints we can
                            // disable them when we fetch the relation to avoid errors.
                            $relationObj = Relation::noConstraints(function () use ($model, $reflection) {
                                try {
                                    $methodName = $reflection->getName();
                                    return $model->$methodName();
                                } catch (Throwable $e) {
                                    $this->warn(sprintf('Error resolving relation model of %s:%s() : %s', get_class($model), $reflection->getName(), $e->getMessage()));

                                    return null;
                                }
                            });

                            if ($relationObj instanceof Relation) {
                                $relatedModel = $this->getClassNameInDestinationFile(
                                    $model,
                                    get_class($relationObj->getRelated())
                                );

                                $relationReturnType = $this->getRelationReturnTypes()[$relation] ?? false;

                                if (
                                    $relationReturnType === 'many' ||
                                    (
                                        !$relationReturnType &&
                                        str_contains(get_class($relationObj), 'Many')
                                    )
                                ) {
                                    if ($relationObj instanceof BelongsToMany) {
                                        $pivot = get_class($relationObj->newPivot());
                                        if (!in_array($pivot, [Pivot::class, MorphPivot::class])) {
                                            $pivot = $this->getClassNameInDestinationFile($model, $pivot);

                                            if ($existingPivot = ($this->properties[$relationObj->getPivotAccessor()] ?? null)) {
                                                $existingClasses = explode('|', $existingPivot['type']);

                                                if (!in_array($pivot, $existingClasses)) {
                                                    array_unshift($existingClasses, $pivot);
                                                }
                                            } else {
                                                // No existing pivot property, so we need to add a null type
                                                $existingClasses = [$pivot, 'null'];
                                            }

                                            // create a union type of all pivot classes
                                            $unionType = implode('|', $existingClasses);

                                            $this->setProperty(
                                                $relationObj->getPivotAccessor(),
                                                $unionType,
                                                true,
                                                false
                                            );
                                        }
                                    }

                                    //Collection or array of models (because Collection is Arrayable)
                                    $relatedClass = '\\' . get_class($relationObj->getRelated());
                                    $collectionClass = $this->getCollectionClass($relatedClass);
                                    $collectionClassNameInModel = $this->getClassNameInDestinationFile(
                                        $model,
                                        $collectionClass
                                    );
                                    $collectionTypeHint = $this->getCollectionTypeHint($collectionClassNameInModel, $relatedModel);
                                    $this->setProperty(
                                        $method,
                                        $collectionTypeHint,
                                        true,
                                        null,
                                        $comment
                                    );
                                    if ($this->write_model_relation_count_properties) {
                                        $this->setProperty(
                                            Str::snake($method) . '_count',
                                            'int|null',
                                            true,
                                            false
                                            // What kind of comments should be added to the relation count here?
                                        );
                                    }
                                    if ($this->write_model_relation_exists_properties) {
                                        $this->setProperty(
                                            Str::snake($method) . '_exists',
                                            'bool|null',
                                            true,
                                            false
                                            // What kind of comments should be added to the relation count here?
                                        );
                                    }
                                } elseif (
                                    $relationReturnType === 'morphTo' ||
                                    (
                                        !$relationReturnType &&
                                        $relation === 'morphTo'
                                    )
                                ) {
                                    $matches = [];
                                    $returnType = $this->getReturnTypeFromDocBlock($reflection);
                                    if ($returnType !== null) {
                                        preg_match('/MorphTo<(?:contravariant\s+)?(.+?)(?:,|>)/i', $returnType, $matches);
                                    }

                                    // Model isn't specified because relation is polymorphic
                                    $this->setProperty(
                                        $method,
                                        $matches[1] ?? $this->getClassNameInDestinationFile($model, Model::class) . '|\Eloquent',
                                        true,
                                        null,
                                        $comment,
                                        $this->isMorphToRelationNullable($relationObj)
                                    );
                                } else {
                                    //Single model is returned
                                    $this->setProperty(
                                        $method,
                                        $relatedModel,
                                        true,
                                        null,
                                        $comment,
                                        $this->isRelationNullable($relation, $relationObj)
                                    );
                                    if ($this->write_model_relation_exists_properties) {
                                        $this->setProperty(
                                            Str::snake($method) . '_exists',
                                            'bool|null',
                                            true,
                                            false
                                        );
                                    }
                                }
                            }
                        }
                    }
                }
            }
        }
    }

    /**
     * Check if the relation is nullable
     *
     * @param string   $relation
     * @param Relation $relationObj
     *
     * @return bool
     */
    protected function isRelationNullable(string $relation, Relation $relationObj): bool
    {
        $reflectionObj = new ReflectionObject($relationObj);

        if (in_array($relation, ['hasOne', 'hasOneThrough', 'morphOne'], true)) {
            $defaultProp = $reflectionObj->getProperty('withDefault');

            return !$defaultProp->getValue($relationObj);
        }

        if (!$reflectionObj->hasProperty('foreignKey')) {
            return false;
        }

        $fkProp = $reflectionObj->getProperty('foreignKey');

        $enforceNullableRelation = $this->laravel['config']->get('ide-helper.enforce_nullable_relationships', true);

        foreach (Arr::wrap($fkProp->getValue($relationObj)) as $foreignKey) {
            if (isset($this->nullableColumns[$foreignKey])) {
                return true;
            }

            if (!in_array($foreignKey, $this->foreignKeyConstraintsColumns, true)) {
                return $enforceNullableRelation;
            }
        }

        if (
            $this->relatedModelUsesSoftDeletes($relationObj)
            && !$this->relationIncludesNonTrashedParents($relationObj)
        ) {
            return true;
        }

        return false;
    }

    /**
     * Check whether the relation explicitly opts into returning non-soft-deleted parents
     * via ->withTrashed(), in which case the SoftDeletes-based nullability no longer applies.
     *
     * Returns false for ->onlyTrashed() and ->withoutTrashed(), which still leave the
     * relation potentially empty depending on the parent's soft-delete state.
     *
     * @param Relation $relationObj
     *
     * @return bool
     */
    protected function relationIncludesNonTrashedParents(Relation $relationObj): bool
    {
        $query = $relationObj->getQuery();

        if (!in_array(SoftDeletingScope::class, $query->removedScopes(), true)) {
            return false;
        }

        $relatedModel = $relationObj->getRelated();

        if (!method_exists($relatedModel, 'getQualifiedDeletedAtColumn')) {
            return true;
        }

        $deletedAtColumn = $relatedModel->getQualifiedDeletedAtColumn();

        foreach ($query->getQuery()->wheres ?? [] as $where) {
            if (
                ($where['column'] ?? null) === $deletedAtColumn
                && in_array($where['type'] ?? null, ['Null', 'NotNull'], true)
            ) {
                return false;
            }
        }

        return true;
    }

    /**
     * Check if the related model uses the SoftDeletes trait
     *
     * @param Relation $relationObj
     *
     * @return bool
     */
    protected function relatedModelUsesSoftDeletes(Relation $relationObj): bool
    {
        if (!$this->laravel['config']->get('ide-helper.soft_deletes_force_nullable', true)) {
            return false;
        }

        $relatedModel = $relationObj->getRelated();

        return in_array('Illuminate\\Database\\Eloquent\\SoftDeletes', class_uses_recursive($relatedModel));
    }

    /**
     * Check if the morphTo relation is nullable
     *
     * @param Relation $relationObj
     *
     * @return bool
     */
    protected function isMorphToRelationNullable(Relation $relationObj): bool
    {
        $reflectionObj = new ReflectionObject($relationObj);

        if (!$reflectionObj->hasProperty('foreignKey')) {
            return false;
        }

        $fkProp = $reflectionObj->getProperty('foreignKey');

        foreach (Arr::wrap($fkProp->getValue($relationObj)) as $foreignKey) {
            if (isset($this->nullableColumns[$foreignKey])) {
                return true;
            }
        }

        // A polymorphic key can never have a foreign key constraint, so the related model may not exist
        return $this->laravel['config']->get('ide-helper.enforce_nullable_relationships', true);
    }

    /**
     * @param string      $name
     * @param string|null $type
     * @param bool|null   $read
     * @param bool|null   $write
     * @param string|null $comment
     * @param bool        $nullable
     */
    public function setProperty($name, $type = null, $read = null, $write = null, $comment = '', $nullable = false)
    {
        if (!isset($this->properties[$name])) {
            $this->properties[$name] = [];
            $this->properties[$name]['type'] = 'mixed';
            $this->properties[$name]['read'] = false;
            $this->properties[$name]['write'] = false;
            $this->properties[$name]['comment'] = (string) $comment;
        } elseif ($this->runningModelHooks && (string) $comment !== '') {
            // Only hooks can replace the comment of an existing property
            $this->properties[$name]['comment'] = (string) $comment;
        }
        if ($type !== null) {
            $newType = $this->getTypeOverride($type);
            if ($nullable) {
                $newType = $this->wrapIntersectionType($newType) . '|null';
            }
            $this->properties[$name]['type'] = $newType;
        }
        if ($read !== null) {
            $this->properties[$name]['read'] = $read;
        }
        if ($write !== null) {
            $this->properties[$name]['write'] = $write;
        }
    }

    public function setMethod($name, $type = '', $arguments = [], $comment = '')
    {
        $methods = array_change_key_case($this->methods, CASE_LOWER);

        if (!isset($methods[strtolower($name)])) {
            $this->methods[$name] = [];
            $this->methods[$name]['type'] = $type;
            $this->methods[$name]['arguments'] = $arguments;
            $this->methods[$name]['comment'] = $comment;
        }
    }

    /**
     * Remove a property from the generated DocBlock.
     *
     * Model hooks run after the properties are generated, so they can use
     * this to drop properties of inherited casts or columns the model does
     * not actually have. The counterpart of setProperty(), as unsetMethod()
     * is to setMethod().
     *
     * @param string $name
     */
    public function unsetProperty($name)
    {
        unset($this->properties[$name]);
    }

    public function unsetMethod($name)
    {
        foreach ($this->methods as $k => $v) {
            if (strtolower($k) === strtolower($name)) {
                unset($this->methods[$k]);
                return;
            }
        }
    }

    public function getMethodType(Model $model, string $classType)
    {
        $builder = $this->getBuilderTypeInDestinationFile($model, $classType);

        if (!$this->write_model_in_builder_return_types) {
            return $builder;
        }

        return $builder . '|' . $this->getClassNameInDestinationFile($model, $this->getModelClassName($model));
    }

    /**
     * Get the builder type, adding the `<static>` generic only if the builder class declares a template itself.
     */
    protected function getBuilderTypeInDestinationFile(object $model, string $builderClass): string
    {
        $builder = $this->getClassNameInDestinationFile($model, $builderClass);

        return $this->isGenericClass($builderClass) ? $builder . '<static>' : $builder;
    }

    protected function isGenericClass(string $className): bool
    {
        $className = ltrim($className, '\\');

        return $this->genericClasses[$className] ??= (bool) preg_match(
            '/@(?:phpstan-|psalm-)?template(?:-covariant|-contravariant)?\s/',
            (new ReflectionClass($className))->getDocComment() ?: ''
        );
    }

    /**
     * @param string $class
     * @return string
     */
    protected function createPhpDocs($class)
    {
        $reflection = new ReflectionClass($class);
        $namespace = $reflection->getNamespaceName();
        $classname = $reflection->getShortName();
        $originalDoc = $reflection->getDocComment();
        $keyword = $this->getClassKeyword($reflection);
        $interfaceNames = array_diff_key(
            $reflection->getInterfaceNames(),
            $reflection->getParentClass()->getInterfaceNames()
        );

        $phpdoc = new DocBlock($reflection, new Context($namespace));
        if ($this->reset) {
            $phpdoc->setText(
                (new DocBlock($reflection, new Context($namespace)))->getText()
            );
            foreach ($phpdoc->getTags() as $tag) {
                if (
                    in_array($tag->getName(), ['property', 'property-read', 'property-write', 'method', 'mixin'])
                    || ($tag->getName() === 'noinspection' && in_array($tag->getContent(), ['PhpUnnecessaryFullyQualifiedNameInspection', 'PhpFullyQualifiedNameUsageInspection']))
                ) {
                    $phpdoc->deleteTag($tag);
                }
            }
        }

        $properties = [];
        $methods = [];
        foreach ($phpdoc->getTags() as $tag) {
            $name = $tag->getName();
            if ($name == 'property' || $name == 'property-read' || $name == 'property-write') {
                $properties[] = $tag->getVariableName();
            } elseif ($name == 'method') {
                $methods[] = $tag->getMethodName();
            }
        }

        foreach ($this->properties as $name => $property) {
            $name = "\$$name";

            if ($this->hasCamelCaseModelProperties()) {
                $name = Str::camel($name);
            }

            if (in_array($name, $properties)) {
                continue;
            }
            if ($property['read'] && $property['write']) {
                $attr = 'property';
            } elseif ($property['write']) {
                $attr = 'property-write';
            } else {
                $attr = 'property-read';
            }

            $tagLine = trim("@{$attr} {$property['type']} {$name} {$property['comment']}");
            $tag = Tag::createInstance($tagLine, $phpdoc);
            $phpdoc->appendTag($tag);
        }

        ksort($this->methods);

        foreach ($this->methods as $name => $method) {
            if (in_array($name, $methods)) {
                continue;
            }
            $arguments = implode(', ', $method['arguments']);
            $tagLine = "@method static {$method['type']} {$name}({$arguments})";
            if ($method['comment'] !== '') {
                $tagLine .= " {$method['comment']}";
            }
            $tag = Tag::createInstance($tagLine, $phpdoc);
            $phpdoc->appendTag($tag);
        }

        if ($this->write) {
            $eloquentClassNameInModel = $this->getClassNameInDestinationFile($reflection, 'Eloquent');

            // remove the already existing tag to prevent duplicates
            foreach ($phpdoc->getTagsByName('mixin') as $tag) {
                if ($tag->getContent() === $eloquentClassNameInModel) {
                    $phpdoc->deleteTag($tag);
                }
            }

            $phpdoc->appendTag(Tag::createInstance('@mixin ' . $eloquentClassNameInModel, $phpdoc));
        }

        if ($this->phpstorm_noinspections) {
            /**
             * Facades, Eloquent API
             * @see https://www.jetbrains.com/help/phpstorm/php-fully-qualified-name-usage.html
             */
            $phpdoc->appendTag(Tag::createInstance('@noinspection PhpFullyQualifiedNameUsageInspection', $phpdoc));
            /**
             * Relations, other models in the same namespace
             * @see https://www.jetbrains.com/help/phpstorm/php-unnecessary-fully-qualified-name.html
             */
            $phpdoc->appendTag(
                Tag::createInstance('@noinspection PhpUnnecessaryFullyQualifiedNameInspection', $phpdoc)
            );
        }

        $serializer = new DocBlockSerializer();
        $docComment = $serializer->getDocComment($phpdoc);
        $mixinClassName = null;

        if ($this->write_mixin) {
            $phpdocMixin = new DocBlock($reflection, new Context($namespace));
            // remove all mixin tags prefixed with IdeHelper
            foreach ($phpdocMixin->getTagsByName('mixin') as $tag) {
                if (Str::startsWith($tag->getContent(), 'IdeHelper')) {
                    $phpdocMixin->deleteTag($tag);
                }
            }

            $mixinClassName = "IdeHelper{$classname}";
            $phpdocMixin->appendTag(Tag::createInstance("@mixin {$mixinClassName}", $phpdocMixin));
            $mixinDocComment = $serializer->getDocComment($phpdocMixin);
            // remove blank lines if there's no text
            if (!$phpdocMixin->getText()) {
                $mixinDocComment = preg_replace("/\s\*\s*\n/", '', $mixinDocComment);
            }

            foreach ($phpdoc->getTagsByName('mixin') as $tag) {
                if (Str::startsWith($tag->getContent(), 'IdeHelper')) {
                    $phpdoc->deleteTag($tag);
                }
            }
            $docComment = $serializer->getDocComment($phpdoc);
        }

        if ($this->write) {
            $modelDocComment = $this->write_mixin ? $mixinDocComment : $docComment;
            $filename = $reflection->getFileName();
            $contents = $this->files->get($filename);
            if ($originalDoc) {
                $contents = str_replace($originalDoc, $modelDocComment, $contents);
            } else {
                $replace = "{$modelDocComment}\n";
                $pos = strpos($contents, "class {$classname}");
                // Include class modifiers (abstract, final, readonly) so the
                // docblock is inserted before them instead of after them.
                if (preg_match(
                    '/\b(?:(?:abstract|final|readonly)\s+)+class\s+' . preg_quote($classname, '/') . '\b/',
                    $contents,
                    $matches,
                    PREG_OFFSET_CAPTURE
                )) {
                    $pos = $matches[0][1];
                }
                if ($pos !== false) {
                    // If PHP 8 attributes (e.g. #[ObservedBy(...)]) precede the class
                    // declaration, insert the docblock before the first attribute so that
                    // the resulting order is: docblock → attributes → class.
                    $before = substr($contents, 0, $pos);
                    if (preg_match('/((?:#\[.+?\]\s*)+)$/s', $before, $matches)) {
                        $pos -= strlen($matches[1]);
                        $replace = "{$modelDocComment}\n";
                    }
                    $contents = substr_replace($contents, $replace, $pos, 0);
                }
            }
            if ($this->files->put($filename, $contents)) {
                $this->info('Written new phpDocBlock to ' . $filename);
            }
        }

        $classname = $this->write_mixin ? $mixinClassName : $classname;

        $allowDynamicAttributes = $this->write_mixin ? "#[\AllowDynamicProperties]\n\t" : '';
        $output = "namespace {$namespace}{\n{$docComment}\n\t{$allowDynamicAttributes}{$keyword}class {$classname} ";

        if (!$this->write_mixin) {
            $output .= "extends \Eloquent ";

            if ($interfaceNames) {
                $interfaces = implode(', \\', $interfaceNames);
                $output .= "implements \\{$interfaces} ";
            }
        }

        return $output . "{}\n}\n\n";
    }

    /**
     * Get the parameters and format them correctly
     *
     * @param $method
     * @param object|null $model The model whose file the parameters are written to, to use the class names it imports
     * @return array
     * @throws \ReflectionException
     */
    public function getParameters($method, ?object $model = null)
    {
        //Loop through the default values for parameters, and make the correct output string
        $paramsWithDefault = [];
        /** @var \ReflectionParameter $param */
        foreach ($method->getParameters() as $param) {
            $paramStr = $param->isVariadic() ? '...$' . $param->getName() : '$' . $param->getName();

            if ($paramType = $this->getParamType($method, $param, $model)) {
                $paramStr = $paramType . ' ' . $paramStr;
            }

            if ($param->isOptional() && $param->isDefaultValueAvailable()) {
                $default = $param->getDefaultValue();
                if (is_bool($default)) {
                    $default = $default ? 'true' : 'false';
                } elseif (is_array($default)) {
                    $default = Method::exportArray($default);
                } elseif (is_null($default)) {
                    $default = 'null';
                } elseif (is_int($default) || is_float($default)) {
                    //$default = $default;
                } elseif ($default instanceof \UnitEnum) {
                    $enumClass = $model !== null
                        ? $this->getClassNameInDestinationFile($model, get_class($default))
                        : '\\' . get_class($default);
                    $default = $enumClass . '::' . $default->name;
                } elseif (is_object($default)) {
                    $default = 'null';
                } else {
                    $default = "'" . trim($default) . "'";
                }

                $paramStr .= " = $default";
            }

            $paramsWithDefault[] = $paramStr;
        }
        return $paramsWithDefault;
    }

    /**
     * Determine a model classes' collection type.
     *
     * @see http://laravel.com/docs/eloquent-collections#custom-collections
     * @param Model|string $className
     * @return string
     */
    protected function getCollectionClass($className)
    {
        // Return something in the very very unlikely scenario the model doesn't
        // have a newCollection() method.
        if (!method_exists($className, 'newCollection')) {
            return '\Illuminate\Database\Eloquent\Collection';
        }

        if ($className instanceof Model) {
            $model = $className;
        } elseif ((new ReflectionClass($className))->isInstantiable()) {
            /** @var Model $model */
            $model = new $className();
        } else {
            $model = $this->makeAbstractModel(new ReflectionClass($className));

            if ($model === null) {
                return '\Illuminate\Database\Eloquent\Collection';
            }
        }

        return '\\' . get_class($model->newCollection());
    }

    /**
     * Determine a model classes' collection type hint.
     *
     * @param string $collectionClassNameInModel
     * @param string $relatedModel
     * @return string
     */
    protected function getCollectionTypeHint(string $collectionClassNameInModel, string $relatedModel): string
    {
        $useGenericsSyntax = $this->laravel['config']->get('ide-helper.use_generics_annotations', true);
        if ($useGenericsSyntax) {
            return $collectionClassNameInModel . '<int, ' . $relatedModel . '>';
        } else {
            return $collectionClassNameInModel . '|' . $relatedModel . '[]';
        }
    }

    /** @var array<class-string, bool> */
    protected array $genericClasses = [];
    protected ?array $cachedRelationTypes = null;
    protected ?array $cachedRelationReturnTypes = null;

    /**
     * Returns the available relation types
     */
    protected function getRelationTypes(): array
    {
        return $this->cachedRelationTypes ??= array_merge(
            self::RELATION_TYPES,
            $this->laravel['config']->get('ide-helper.additional_relation_types', [])
        );
    }

    /**
     * Returns the return types of relations
     */
    protected function getRelationReturnTypes(): array
    {
        return $this->cachedRelationReturnTypes ??= $this->laravel['config']->get('ide-helper.additional_relation_return_types', []);
    }

    /**
     * @return bool
     */
    protected function hasCamelCaseModelProperties()
    {
        return $this->laravel['config']->get('ide-helper.model_camel_case_properties', false);
    }

    /**
     * @psalm-suppress NoValue
     */
    protected function getAttributeTypes(Model $model, \ReflectionMethod $reflectionMethod): Collection
    {
        /** @var Attribute $attribute */
        $attribute = $reflectionMethod->invoke($model);

        $methods = new Collection();

        if ($attribute->get) {
            $methods['get'] = optional(new \ReflectionFunction($attribute->get))->getReturnType();
        }
        if ($attribute->set) {
            $function = optional(new \ReflectionFunction($attribute->set));
            if ($function->getNumberOfParameters() === 0) {
                $methods['set'] = null;
            } else {
                $methods['set'] = $function->getParameters()[0]->getType();
            }
        }

        $documentedTypes = $this->getAttributeTypesFromDocBlock($reflectionMethod);

        return $methods
            ->map(function ($type, $method) use ($documentedTypes) {
                if ($type === null) {
                    $types = collect([]);
                } elseif ($type instanceof \ReflectionUnionType) {
                    $types = collect($type->getTypes())
                        /** @var ReflectionType $reflectionType */
                        ->map(function ($reflectionType) {
                            return collect($this->extractReflectionTypes($reflectionType));
                        })
                        ->flatten();
                } else {
                    $types = collect($this->extractReflectionTypes($type));
                }

                if (isset($documentedTypes[$method])) {
                    return $this->qualifyDocumentedType($documentedTypes[$method], $types->all());
                }

                if ($type && $type->allowsNull()) {
                    $types->push('null');
                }

                return $types->join('|');
            });
    }

    /**
     * The DocBlock only resolves imported classes. Use the native types to find the
     * namespace of the others, e.g. for a class next to a trait in another namespace.
     *
     * @param array<int, string> $nativeTypes
     */
    protected function qualifyDocumentedType(string $documentedType, array $nativeTypes): string
    {
        foreach ($nativeTypes as $nativeType) {
            // Skip builtin and intersection types
            if (!preg_match('/^\\\\[\w\\\\]+$/', $nativeType)) {
                continue;
            }

            $documentedType = preg_replace_callback(
                '/(?<![\w\\\\$-])' . class_basename($nativeType) . '(?![\w\\\\-])/',
                fn () => $nativeType,
                $documentedType
            );
        }

        return $documentedType;
    }

    /**
     * @return array<string, string>
     */
    protected function getAttributeTypesFromDocBlock(\ReflectionMethod $reflection): array
    {
        $type = ltrim($this->getReturnTypeFromDocBlock($reflection) ?? '', '\\');
        $prefix = Attribute::class . '<';

        if (!str_starts_with($type, $prefix) || !str_ends_with($type, '>')) {
            return [];
        }

        $types = [];
        $current = '';
        $depth = 0;
        $quote = null;
        $escaped = false;

        foreach (str_split(substr($type, strlen($prefix), -1)) as $character) {
            if ($quote !== null) {
                $current .= $character;
                if ($character === $quote && !$escaped) {
                    $quote = null;
                }
                $escaped = $character === '\\' && !$escaped;
                continue;
            }

            if ($character === '"' || $character === "'") {
                $quote = $character;
            } elseif (str_contains('<([{', $character)) {
                $depth++;
            } elseif (str_contains('>)]}', $character)) {
                $depth--;
            } elseif ($character === ',' && $depth === 0) {
                $types[] = trim($current);
                $current = '';
                continue;
            }

            $current .= $character;
        }

        $types[] = trim($current);

        if (count($types) !== 2 || $depth !== 0 || $quote !== null || in_array('', $types, true)) {
            return [];
        }

        return ['get' => $types[0], 'set' => $types[1]];
    }

    protected function getReturnType(\ReflectionMethod $reflection): ?string
    {
        $type = $this->getReturnTypeFromDocBlock($reflection);
        if ($type) {
            return $type;
        }

        return $this->getReturnTypeFromReflection($reflection);
    }

    /**
     * Get method comment based on it DocBlock comment
     *
     * @param \ReflectionMethod $reflection
     *
     * @return null|string
     */
    protected function getCommentFromDocBlock(\ReflectionMethod $reflection)
    {
        $context = $this->getDocBlockContext($reflection);
        $comment = '';
        $phpdoc = new DocBlock($reflection, $context);

        if ($phpdoc->hasTag('comment')) {
            $comment = $phpdoc->getTagsByName('comment')[0]->getContent();
        }

        return $comment;
    }

    /**
     * Get method return type based on it DocBlock comment
     *
     * @param \ReflectionMethod $reflection
     * @param ?\Reflector $reflectorForContext
     *
     * @return null|string
     */
    protected function getReturnTypeFromDocBlock(\ReflectionMethod $reflection, ?\Reflector $reflectorForContext = null)
    {
        $context = $this->getDocBlockContext($reflectorForContext ?? $reflection);
        $type = null;
        $phpdoc = new DocBlock($reflection, $context);

        if ($phpdoc->hasTag('return')) {
            $returnTag = $phpdoc->getTagsByName('return')[0];

            $typeParser = new PhpDocReturnTypeParser($returnTag->getContent(), $context->getNamespaceAliases());
            if ($typeAlias = $typeParser->parse()) {
                return $typeAlias;
            }

            $localTypeAlias = strtok(trim($returnTag->getContent()), " \t\n\r");

            if ($localTypeAlias !== false
                && in_array($localTypeAlias, $this->getLocalTypeAliases($reflection->getDeclaringClass()), true)
            ) {
                return $localTypeAlias;
            }

            PhpDocReturnTypeParser::completeReturnTagType($returnTag);
            $type = $returnTag->getType();

            if (str_contains($type, '{')) {
                $type = $typeParser->resolveClassNames($type);
            }
        }

        return $type;
    }

    /**
     * Get the type aliases declared or imported on the given class and its parents.
     *
     * These are local names rather than classes, so they must be left as-is
     * instead of being resolved against the class namespace.
     *
     * @return array<int, string>
     */
    protected function getLocalTypeAliases(ReflectionClass $class): array
    {
        $key = $class->getName();

        if (isset($this->localTypeAliasCache[$key])) {
            return $this->localTypeAliasCache[$key];
        }

        $aliases = [];

        for ($current = $class; $current !== false; $current = $current->getParentClass()) {
            if (($docComment = $current->getDocComment()) === false) {
                continue;
            }

            preg_match_all(
                '/@(?:phpstan|psalm)-(?:import-)?type\s+([A-Za-z_\x80-\xff][A-Za-z0-9_\x80-\xff]*)/',
                $docComment,
                $matches
            );

            $aliases = array_merge($aliases, $matches[1]);
        }

        return $this->localTypeAliasCache[$key] = array_values(array_unique($aliases));
    }

    protected function getDocBlockContext(\Reflector $reflector): Context
    {
        if ($reflector instanceof \ReflectionMethod) {
            $key = $reflector->getDeclaringClass()->getName();
        } elseif ($reflector instanceof ReflectionClass) {
            $key = $reflector->getName();
        } else {
            $phpDocContext = (new ContextFactory())->createFromReflector($reflector);
            return new Context(
                $phpDocContext->getNamespace(),
                $phpDocContext->getNamespaceAliases()
            );
        }

        if (!isset($this->contextCache[$key])) {
            $phpDocContext = (new ContextFactory())->createFromReflector($reflector);
            $this->contextCache[$key] = new Context(
                $phpDocContext->getNamespace(),
                $phpDocContext->getNamespaceAliases()
            );
        }

        return $this->contextCache[$key];
    }

    protected function getReturnTypeFromReflection(\ReflectionMethod $reflection): ?string
    {
        $returnType = $reflection->getReturnType();
        if (!$returnType) {
            return null;
        }

        $types = $this->extractReflectionTypes($returnType);

        $type = implode('|', $types);

        if ($returnType->allowsNull()) {
            $type .= '|null';
        }

        return $type;
    }


    /**
     * Generates methods provided by the SoftDeletes trait
     * @param Model $model
     */
    protected function getSoftDeleteMethods($model)
    {
        $traits = class_uses_recursive($model);
        if (in_array('Illuminate\\Database\\Eloquent\\SoftDeletes', $traits)) {
            $type = $this->getMethodType($model, \Illuminate\Database\Eloquent\Builder::class);
            $this->setMethod('withTrashed', $type, ['bool $withTrashed = true']);
            $this->setMethod('withoutTrashed', $type, []);
            $this->setMethod('onlyTrashed', $type, []);
        }
    }

    /**
     * Generate factory method from "HasFactory" trait.
     *
     * @param Model $model
     */
    protected function getFactoryMethods($model)
    {
        if (!class_exists(Factory::class)) {
            return;
        }

        /** @var class-string<Model> $modelName */
        $modelName = $this->getModelClassName($model);


        $traits = class_uses_recursive($modelName);
        if (!in_array('Illuminate\\Database\\Eloquent\\Factories\\HasFactory', $traits)) {
            return;
        }

        if ($modelName::newFactory()) {
            $factory = get_class($modelName::newFactory());
        } else {
            $factory = Factory::resolveFactoryName($modelName);
        }

        $factory = '\\' . trim($factory, '\\');

        if (!class_exists($factory)) {
            return;
        }

        $this->setMethod('factory', $this->getClassNameInDestinationFile($model, $factory), ['$count = null, $state = []']);
    }

    /**
     * Generates methods that return collections
     * @param Model $model
     */
    protected function getCollectionMethods($model)
    {
        $collectionClass = $this->getCollectionClass($model);

        if ($collectionClass !== '\\' . \Illuminate\Database\Eloquent\Collection::class) {
            $collectionClassInModel = $this->getClassNameInDestinationFile($model, $collectionClass);

            $collectionTypeHint = $this->getCollectionTypeHint($collectionClassInModel, 'static');
            $this->setMethod('get', $collectionTypeHint, ['$columns = [\'*\']']);
            $this->setMethod('all', $collectionTypeHint, ['$columns = [\'*\']']);
        }
    }

    /**
     * @param ReflectionClass $reflection
     * @return string
     */
    protected function getClassKeyword(ReflectionClass $reflection)
    {
        if ($reflection->isFinal()) {
            $keyword = 'final ';
        } elseif ($reflection->isAbstract()) {
            $keyword = 'abstract ';
        } else {
            $keyword = '';
        }

        return $keyword;
    }

    protected function isInboundCast(string $type): bool
    {
        return class_exists($type) && is_subclass_of($type, CastsInboundAttributes::class);
    }

    protected function checkForCastableCasts(string $type, array $params = []): string
    {
        if (!class_exists($type) || !interface_exists(Castable::class)) {
            return $type;
        }

        $reflection = new ReflectionClass($type);

        if (!$reflection->implementsInterface(Castable::class)) {
            return $type;
        }

        $cast = call_user_func([$type, 'castUsing'], $params);

        if (is_string($cast) && !is_object($cast)) {
            return $cast;
        }

        $castReflection = new ReflectionObject($cast);

        $methodReflection = $castReflection->getMethod('get');

        $resolvedType = $this->getReturnTypeFromReflection($methodReflection) ??
            $this->getReturnTypeFromDocBlock($methodReflection, $reflection) ??
            $type;

        return $this->preferMoreSpecificCastableType($type, $resolvedType);
    }

    /**
     * A resolved Cast's `get()` method may only be able to declare the upper
     * bound of a generic template (e.g. spatie/laravel-data's
     * `DataEloquentCast<TData>` must declare `get(): BaseData|
     * TransformableData|null`, because PHP has no runtime generics to
     * express the concrete `TData` for a given `Castable`). When the
     * original Castable class is already at least as specific as one of the
     * resolved type's members, it is the more accurate answer — use it
     * instead. Nullability is intentionally left for the caller to
     * re-derive, since it is normalised from the model's own nullability
     * (e.g. the backing column) further down the pipeline regardless of
     * what the resolved type says.
     */
    protected function preferMoreSpecificCastableType(string $type, string $resolvedType): string
    {
        $classMembers = array_filter(
            explode('|', $resolvedType),
            static fn (string $member) => strtolower(ltrim($member, '?\\')) !== 'null'
        );

        foreach ($classMembers as $member) {
            if (is_a($type, ltrim($member, '\\'), true)) {
                return $type;
            }
        }

        return $resolvedType;
    }

    /**
     * @param  string  $type
     * @return string|null
     * @throws \ReflectionException
     */
    protected function checkForCustomLaravelCasts(string $type): ?string
    {
        if (!class_exists($type) || !interface_exists(CastsAttributes::class)) {
            return $type;
        }

        $reflection = new ReflectionClass($type);

        if (!$reflection->implementsInterface(CastsAttributes::class)) {
            return $type;
        }

        $methodReflection = new \ReflectionMethod($type, 'get');

        $reflectionType = $this->getReturnTypeFromReflection($methodReflection);
        $docBlockType = $this->getReturnTypeFromDocBlock($methodReflection);

        if ($reflectionType === null || ($docBlockType !== null && $this->isDocTypeRefiningNativeType((string) $docBlockType, $reflectionType))) {
            $reflectionType = $docBlockType;
        }

        if ($reflectionType === 'static' || $reflectionType === '$this') {
            $reflectionType = $type;
        }

        return $reflectionType;
    }

    /**
     * Whether a PHPDoc type only adds precision to a native type, e.g. `array<string, int>|null` for `?array`.
     */
    protected function isDocTypeRefiningNativeType(string $docType, string $nativeType): bool
    {
        $baseTypes = function (string $type): array {
            do {
                $type = preg_replace('/<[^<>]*>|\{[^{}]*\}/', '', $type, -1, $count);
            } while ($count > 0);

            $types = array_map(function (string $type): string {
                $type = strtolower(ltrim(trim($type), '\\'));

                return in_array($type, ['list', 'non-empty-list', 'non-empty-array'], true) ? 'array' : $type;
            }, explode('|', $type));
            $types = array_unique($types);
            sort($types);

            return $types;
        };

        return $docType !== $nativeType && $baseTypes($docType) === $baseTypes($nativeType);
    }

    protected function getTypeInModel(object $model, ?string $type): ?string
    {
        if ($type === null) {
            return null;
        }

        if (class_exists($type)) {
            $type = $this->getClassNameInDestinationFile($model, $type);
        }

        return $type;
    }

    protected function getClassNameInDestinationFile(object $model, string $className): string
    {
        $reflection = $model instanceof ReflectionClass
            ? $model
            : new ReflectionObject($model);

        // The anonymous subclass of an abstract model lives in this file,
        // resolve names against the abstract model file instead.
        if ($reflection->isAnonymous() && $reflection->getParentClass() !== false) {
            $reflection = $reflection->getParentClass();
        }

        $className = trim($className, '\\');
        $writingToExternalFile = !$this->write || $this->write_mixin;
        $classIsNotInExternalFile = $reflection->getName() !== $className;
        $forceFQCN = $this->laravel['config']->get('ide-helper.force_fqn', false);

        if (($writingToExternalFile && $classIsNotInExternalFile) || $forceFQCN) {
            return '\\' . $className;
        }

        $usedClassNames = $this->getUsedClassNames($reflection);
        return $usedClassNames[$className] ?? ('\\' . $className);
    }

    /**
     * @param ReflectionClass $reflection
     * @return string[]
     */
    protected function getUsedClassNames(ReflectionClass $reflection): array
    {
        $context = $this->getDocBlockContext($reflection);
        $namespaceAliases = array_flip(array_map(function ($alias) {
            return ltrim($alias, '\\');
        }, $context->getNamespaceAliases()));
        $namespaceAliases[$reflection->getName()] = $reflection->getShortName();

        return $namespaceAliases;
    }

    protected function writeModelExternalBuilderMethods(Model $model): void
    {
        $fullBuilderClass = '\\' . get_class($model->newModelQuery());
        $newBuilderMethods = get_class_methods($fullBuilderClass);
        $originalBuilderMethods = get_class_methods('\Illuminate\Database\Eloquent\Builder');

        // diff the methods between the new builder and original one
        // and create helpers for the ones that are new
        $newMethodsFromNewBuilder = array_diff($newBuilderMethods, $originalBuilderMethods);

        if (!$newMethodsFromNewBuilder) {
            return;
        }

        // after we have retrieved the builder's methods
        // get the class of the builder based on the FQCN option
        $type = $this->getMethodType($model, get_class($model->newModelQuery()));

        foreach ($newMethodsFromNewBuilder as $builderMethod) {
            $reflection = new \ReflectionMethod($fullBuilderClass, $builderMethod);
            $args = $this->getParameters($reflection, $model);

            $this->setMethod(
                $builderMethod,
                $type,
                $args
            );
        }
    }

    protected function getParamType(\ReflectionMethod $method, \ReflectionParameter $parameter, ?object $model = null): ?string
    {
        if ($paramType = $parameter->getType()) {
            $types = $this->extractReflectionTypes($paramType);

            if ($docType = $this->getParamTypeFromDocBlock($method, $parameter)) {
                $nativeType = implode('|', $types);

                if ($paramType->allowsNull()) {
                    $nativeType = $this->withNull($nativeType);
                    $docType = $this->withNull($docType);
                }

                // Type aliases and unrelated types can't be used, so only accept a more precise version of the native type
                if ($this->isDocTypeRefiningNativeType($docType, $nativeType)) {
                    return $docType;
                }
            }

            if ($model !== null) {
                $types = array_map(
                    fn (string $type): string => str_starts_with($type, '\\')
                        ? $this->getClassNameInDestinationFile($model, $type)
                        : $type,
                    $types
                );
            }

            $type = implode('|', $types);

            if ($paramType->allowsNull()) {
                // Use ?Type syntax only for single named types, not for intersection types
                if (count($types) == 1 && !str_starts_with($type, '(')) {
                    $type = '?' . $type;
                } else {
                    $type .= '|null';
                }
            }

            return $type;
        }

        $docComment = $method->getDocComment();

        if (!$docComment) {
            return null;
        }

        preg_match(
            '/@param ((?:(?:[\w?|\\\\<>])+(?:\[])?)+)/',
            $docComment,
            $matches
        );
        $type = $matches[1] ?? '';

        if (strpos($type, '|') !== false) {
            $types = explode('|', $type);

            // if we have more than 2 types
            // we return null as we cannot use unions in php yet
            if (count($types) > 2) {
                return null;
            }

            $hasNull = false;

            foreach ($types as $currentType) {
                if ($currentType === 'null') {
                    $hasNull = true;
                    continue;
                }

                // if we didn't find null assign the current type to the type we want
                $type = $currentType;
            }

            // if we haven't found null type set
            // we return null as we cannot use unions with different types yet
            if (!$hasNull) {
                return null;
            }

            $type = '?' . $type;
        }

        // convert to proper type hint types in php
        $type = str_replace(['boolean', 'integer'], ['bool', 'int'], $type);

        $allowedTypes = [
            'int',
            'bool',
            'string',
            'float',
        ];

        // we replace the ? with an empty string so we can check the actual type
        if (!in_array(str_replace('?', '', $type), $allowedTypes)) {
            return null;
        }

        // if we have a match on index 1
        // then we have found the type of the variable if not we return null
        return $type;
    }

    /**
     * Get the type of a parameter from the PHPDoc @param tag naming it, which may be more
     * precise than its native type (e.g. `array<string, int>` for `array`).
     */
    protected function getParamTypeFromDocBlock(\ReflectionMethod $method, \ReflectionParameter $parameter): ?string
    {
        if (!$method->getDocComment()) {
            return null;
        }

        $context = $this->getDocBlockContext($method);
        $phpdoc = new DocBlock($method, $context);

        foreach ($phpdoc->getTagsByName('param') as $tag) {
            if (!$tag instanceof Tag\ParamTag || $tag->getVariableName() !== '$' . $parameter->getName()) {
                continue;
            }

            $types = array_filter($tag->getTypes(), fn (string $type) => $type !== '');
            if ($types === []) {
                return null;
            }

            return implode('|', array_map(function (string $type) use ($context) {
                $typeParser = new PhpDocReturnTypeParser($type, $context->getNamespaceAliases());

                return $typeParser->parse() ?? $type;
            }, $types));
        }

        return null;
    }

    protected function withNull(string $type): string
    {
        $type = ltrim($type, '?');

        return $type === 'mixed' || in_array('null', explode('|', $type), true) ? $type : $type . '|null';
    }

    protected function extractReflectionTypes(ReflectionType $reflection_type): array
    {
        if ($reflection_type instanceof ReflectionNamedType) {
            return [$this->getReflectionNamedType($reflection_type)];
        }

        if ($reflection_type instanceof \ReflectionIntersectionType) {
            return [$this->formatIntersectionType($reflection_type)];
        }

        if ($reflection_type instanceof \ReflectionUnionType) {
            return $this->extractUnionTypes($reflection_type);
        }

        // Unknown type - return empty array as fallback
        return [];
    }

    protected function extractUnionTypes(\ReflectionUnionType $union_type): array
    {
        $types = [];

        foreach ($union_type->getTypes() as $inner_type) {
            if ($inner_type instanceof ReflectionNamedType) {
                if ($inner_type->getName() === 'null') {
                    continue;
                }
                $types[] = $this->getReflectionNamedType($inner_type);
            } elseif ($inner_type instanceof \ReflectionIntersectionType) {
                $types[] = $this->formatIntersectionType($inner_type);
            }
            // ReflectionUnionType cannot be nested per PHP's DNF rules
        }

        return $types;
    }

    protected function formatIntersectionType(\ReflectionIntersectionType $intersection_type): string
    {
        $parts = [];
        foreach ($intersection_type->getTypes() as $type) {
            $parts[] = $this->getReflectionNamedType($type);
        }

        return '(' . implode('&', $parts) . ')';
    }

    protected function getReflectionNamedType(ReflectionNamedType $paramType): string
    {
        $parameterName = $paramType->getName();
        if (!$paramType->isBuiltin() && $paramType->getName() !== 'static') {
            $parameterName = '\\' . $parameterName;
        }

        return $parameterName;
    }

    /**
     * @param Model $model
     * @throws \Illuminate\Contracts\Container\BindingResolutionException
     * @throws \RuntimeException
     */
    protected function runModelHooks($model): void
    {
        $hooks = $this->laravel['config']->get('ide-helper.model_hooks', []);

        foreach ($hooks as $hook) {
            $hookInstance = $this->laravel->make($hook);

            if (!$hookInstance instanceof ModelHookInterface) {
                throw new \RuntimeException(
                    'Your IDE helper model hook must implement Barryvdh\LaravelIdeHelper\Contracts\ModelHookInterface'
                );
            }

            $this->runningModelHooks = true;

            try {
                $hookInstance->run($this, $model);
            } finally {
                $this->runningModelHooks = false;
            }
        }
    }

    /**
     * @param Builder $schema
     * @param string $table
     */
    protected function setForeignKeys($schema, $table)
    {
        foreach ($schema->getForeignKeys($table) as $foreignKeyConstraint) {
            foreach ($foreignKeyConstraint['columns'] as $columnName) {
                $this->foreignKeyConstraintsColumns[] = $columnName;
            }
        }
    }
}
