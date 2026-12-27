<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Filename
    |--------------------------------------------------------------------------
    |
    | The default filename.
    |
    */

    'filename' => '_ide_helper.php',

    /*
    |--------------------------------------------------------------------------
    | Models filename
    |--------------------------------------------------------------------------
    |
    | The default filename for the models helper file.
    |
    */

    'models_filename' => '_ide_helper_models.php',

    /*
    |--------------------------------------------------------------------------
    | PhpStorm meta filename
    |--------------------------------------------------------------------------
    |
    | PhpStorm also supports the directory `.phpstorm.meta.php/` with arbitrary
    | files in it, should you need additional files for your project; e.g.
    | `.phpstorm.meta.php/laravel_ide_Helper.php'.
    |
    */
    'meta_filename' => '.phpstorm.meta.php',

    /*
    |--------------------------------------------------------------------------
    | Write meta views
    |--------------------------------------------------------------------------
    |
    | Set to false to leave the views out of the generated PhpStorm meta file,
    | e.g. when another plugin already provides view name completion.
    |
    */

    'meta_views' => true,

    /*
    |--------------------------------------------------------------------------
    | PhpStorm meta relative config keys
    |--------------------------------------------------------------------------
    |
    | Write config keys that start with the base path (e.g. the absolute path
    | in 'filesystems.links') relative to it, with forward slashes, so the meta
    | file is the same on every machine and OS. Set to false to keep the
    | absolute path in those keys.
    |
    */

    'meta_relative_config_keys' => true,

    /*
    |--------------------------------------------------------------------------
    | Fluent helpers
    |--------------------------------------------------------------------------
    |
    | Set to true to generate commonly used Fluent methods.
    |
    */

    'include_fluent' => false,

    /*
    |--------------------------------------------------------------------------
    | Complete stub generation
    |--------------------------------------------------------------------------
    |
    | Set to true to generate complete class stubs including all methods,
    | can also detail the classes with an array; e.g.
    | `[\Illuminate\Http\Request::class]`
    |
    */

    'include_complete_stubs' => false,

    /*
    |--------------------------------------------------------------------------
    | Write model query methods
    |--------------------------------------------------------------------------
    |
    | Set to false to disable generated docs for the 'query()', 'newQuery()' and 'newModelQuery()' methods.
    |
    */

    'write_query_methods' => true,

    /*
    |--------------------------------------------------------------------------
    | Write model magic methods
    |--------------------------------------------------------------------------
    |
    | Set to false to disable write magic methods of model.
    |
    */

    'write_model_magic_where' => true,

    /*
    |--------------------------------------------------------------------------
    | Write model external Eloquent builder methods
    |--------------------------------------------------------------------------
    |
    | Set to false to disable write external Eloquent builder methods.
    |
    */

    'write_model_external_builder_methods' => true,

    /*
    |--------------------------------------------------------------------------
    | Write the model in builder return types
    |--------------------------------------------------------------------------
    |
    | Set to false to write `Builder<static>` instead of `Builder<static>|Model`
    | as return type of query methods, scopes, magic where and builder methods.
    | Recommended when using Larastan, as the union breaks its type inference.
    |
    */

    'write_model_in_builder_return_types' => true,

    /*
    |--------------------------------------------------------------------------
    | Write model relation count and exists properties
    |--------------------------------------------------------------------------
    |
    | Set to false to disable writing of relation count and exists properties
    | to model DocBlocks.
    |
    */

    'write_model_relation_count_properties' => true,
    'write_model_relation_exists_properties' => false,

    /*
    |--------------------------------------------------------------------------
    | Write Eloquent model mixins
    |--------------------------------------------------------------------------
    |
    | This will add the necessary DocBlock mixins to the model class
    | contained in the Laravel framework. This helps the IDE with
    | auto-completion.
    |
    | Please be aware that this setting changes a file within the /vendor directory.
    |
    */

    'write_eloquent_model_mixins' => false,

    /*
    |--------------------------------------------------------------------------
    | Helper files to include
    |--------------------------------------------------------------------------
    |
    | Include helper files. By default not included, but can be toggled with the
    | -- helpers (-H) option. Extra helper files can be included.
    |
    */

    'include_helpers' => false,

    'helper_files' => [
        base_path() . '/vendor/laravel/framework/src/Illuminate/Support/helpers.php',
        base_path() . '/vendor/laravel/framework/src/Illuminate/Foundation/helpers.php',
    ],

    /*
    |--------------------------------------------------------------------------
    | Model locations to include
    |--------------------------------------------------------------------------
    |
    | Define in which directories the ide-helper:models command should look
    | for models.
    |
    | glob patterns are supported to easier reach models in sub-directories,
    | e.g. `app/Services/* /Models` (without the space).
    |
    */

    'model_locations' => [
        'app',
    ],

    /*
    |--------------------------------------------------------------------------
    | Models to ignore
    |--------------------------------------------------------------------------
    |
    | Define which models should be ignored.
    |
    */

    'ignored_models' => [
        // App\MyModel::class,
    ],

    /*
    |--------------------------------------------------------------------------
    | Models hooks
    |--------------------------------------------------------------------------
    |
    | Define which hook classes you want to run for models to add custom information.
    |
    | Hooks should implement Barryvdh\LaravelIdeHelper\Contracts\ModelHookInterface.
    |
    */

    'model_hooks' => [
        // App\Support\IdeHelper\MyModelHook::class
    ],

    /*
    |--------------------------------------------------------------------------
    | Model connection resolver
    |--------------------------------------------------------------------------
    |
    | A class that resolves/configures the database connection before
    | ide-helper introspects each model's table columns. This is called
    | before getPropertiesFromTable() so you can set the correct schema,
    | search_path, or tenant context.
    |
    | The class must implement:
    | Barryvdh\LaravelIdeHelper\Contracts\ModelConnectionResolverInterface
    |
    | Example use case: Stancl Tenancy with PostgreSQL schemas-per-tenant.
    | Set this to a class that initialises a tenant context before column
    | introspection, then reverts it after.
    |
    */

    'model_connection_resolver' => null,
    // 'model_connection_resolver' => App\Support\IdeHelper\TenantConnectionResolver::class,

    /*
    |--------------------------------------------------------------------------
    | Extra classes
    |--------------------------------------------------------------------------
    |
    | These implementations are not really extended, but called with magic functions.
    |
    */

    'extra' => [
        'Eloquent' => ['Illuminate\Database\Eloquent\Builder', 'Illuminate\Database\Query\Builder'],
        'Session' => ['Illuminate\Session\Store'],
    ],

    'magic' => [],

    /*
    |--------------------------------------------------------------------------
    | Interface implementations
    |--------------------------------------------------------------------------
    |
    | These interfaces will be replaced with the implementing class. Some interfaces
    | are detected by the helpers, others can be listed below.
    |
    */

    'interfaces' => [
        // App\MyInterface::class => App\MyImplementation::class,
    ],

    /*
    |--------------------------------------------------------------------------
    | Support for camel cased models
    |--------------------------------------------------------------------------
    |
    | There are some Laravel packages (such as Eloquence) that allow for accessing
    | Eloquent model properties via camel case, instead of snake case.
    |
    | Enabling this option will support these packages by saving all model
    | properties as camel case, instead of snake case.
    |
    | For example, normally you would see this:
    |
    |  * @property \Illuminate\Support\Carbon $created_at
    |  * @property \Illuminate\Support\Carbon $updated_at
    |
    | With this enabled, the properties will be this:
    |
    |  * @property \Illuminate\Support\Carbon $createdAt
    |  * @property \Illuminate\Support\Carbon $updatedAt
    |
    | Note, it is currently an all-or-nothing option.
    |
    */
    'model_camel_case_properties' => false,

    /*
    |--------------------------------------------------------------------------
    | Property casts
    |--------------------------------------------------------------------------
    |
    | Cast the given "real type" to the given "type".
    |
    */
    'type_overrides' => [
        'integer' => 'int',
        'boolean' => 'bool',
    ],

    /*
    |--------------------------------------------------------------------------
    | Include DocBlocks from classes
    |--------------------------------------------------------------------------
    |
    | Include DocBlocks from classes to allow additional code inspection for
    | magic methods and properties.
    |
    */
    'include_class_docblocks' => false,

    /*
    |--------------------------------------------------------------------------
    | Force FQN usage
    |--------------------------------------------------------------------------
    |
    | Use the fully qualified (class) name in DocBlocks,
    | even if the class exists in the same namespace
    | or there is an import (use className) of the class.
    |
    */
    'force_fqn' => false,

    /*
    |--------------------------------------------------------------------------
    | Use generics syntax
    |--------------------------------------------------------------------------
    |
    | Use generics syntax within DocBlocks,
    | e.g. `Collection<User>` instead of `Collection|User[]`.
    |
    */
    'use_generics_annotations' => true,

    /*
    |--------------------------------------------------------------------------
    | Default return types for macros
    |--------------------------------------------------------------------------
    |
    | Define default return types for macros without explicit return types.
    | e.g. `\Illuminate\Database\Query\Builder::class => 'static'`,
    |      `\Illuminate\Support\Str::class => 'string'`
    |
    */
    'macro_default_return_types' => [
        Illuminate\Http\Client\Factory::class => Illuminate\Http\Client\PendingRequest::class,
    ],

    /*
    |--------------------------------------------------------------------------
    | Additional relation types
    |--------------------------------------------------------------------------
    |
    | Sometimes it's needed to create custom relation types. The key of the array
    | is the relationship method name. The value of the array is the fully-qualified
    | class name of the relationship, e.g. `'relationName' => RelationShipClass::class`.
    |
    */
    'additional_relation_types' => [],

    /*
    |--------------------------------------------------------------------------
    | Additional relation return types
    |--------------------------------------------------------------------------
    |
    | When using custom relation types its possible for the class name to not contain
    | the proper return type of the relation. The key of the array is the relationship
    | method name. The value of the array is the return type of the relation ('many'
    | or 'morphTo').
    | e.g. `'relationName' => 'many'`.
    |
    */
    'additional_relation_return_types' => [],

    /*
    |--------------------------------------------------------------------------
    | Enforce nullable Eloquent relationships on not null columns
    |--------------------------------------------------------------------------
    |
    | When set to true (default), this option enforces nullable Eloquent relationships.
    | However, in cases where the application logic ensures the presence of related
    | records it may be desirable to set this option to false to avoid unwanted null warnings.
    |
    | Polymorphic (morphTo) keys never have a foreign key constraint, so they follow
    | the same rule.
    |
    | Default: true
    | A not null column with no foreign key constraint will have a "nullable" relationship.
    |  * @property int $not_null_column_with_no_foreign_key_constraint
    |  * @property-read BelongsToVariation|null $notNullColumnWithNoForeignKeyConstraint
    |
    | Option: false
    | A not null column with no foreign key constraint will have a "not nullable" relationship.
    |  * @property int $not_null_column_with_no_foreign_key_constraint
    |  * @property-read BelongsToVariation $notNullColumnWithNoForeignKeyConstraint
    |
    */

    'enforce_nullable_relationships' => true,

    /*
    |--------------------------------------------------------------------------
    | Make soft deletable relations nullable
    |--------------------------------------------------------------------------
    |
    | When set to true (default), relationships to models using SoftDeletes trait
    | will be marked as nullable. This is because soft-deleted records are excluded
    | from queries by default, meaning even non-nullable foreign keys can return
    | null when the related model is soft-deleted.
    |
    | Default: true
    | A relationship to a soft-deletable model will include |null in the type:
    |  * @property-read Team|null $team
    |
    | Option: false
    | A relationship to a soft-deletable model will NOT include |null (unless
    | nullable for other reasons such as nullable foreign key column):
    |  * @property-read Team $team
    |
    */

    'soft_deletes_force_nullable' => true,

    /*
    |--------------------------------------------------------------------------
    | Run artisan commands after migrations to generate model helpers
    |--------------------------------------------------------------------------
    |
    | The specified commands should run after migrations are finished running.
    |
    */
    'post_migrate' => [
        // 'ide-helper:models --nowrite',
    ],

];
