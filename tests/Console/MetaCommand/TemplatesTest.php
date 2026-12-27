<?php

declare(strict_types=1);

namespace Barryvdh\LaravelIdeHelper\Tests\Console\MetaCommand;

use Barryvdh\LaravelIdeHelper\IdeHelperServiceProvider;
use Barryvdh\LaravelIdeHelper\Tests\TestCase;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;

class TemplatesTest extends TestCase
{
    public function testTranslations(): void
    {
        $this->app->useLangPath(__DIR__ . '/lang');
        $this->app['translator']->addNamespace('courier', __DIR__ . '/../MetaCommand/package/lang');
        $this->app['translator']->addJsonPath(__DIR__ . '/json');

        $keys = $this->loadTemplate('translations')->keys()->all();

        self::assertContains('app.title', $keys);
        self::assertContains('courier::messages.mail.subject', $keys);
        self::assertContains('courier::auth/passwords.reset', $keys);

        // JSON translations of the app and of packages
        self::assertContains('Welcome back', $keys);
        self::assertContains('From a package', $keys);

        // Published file that doesn't exist in the package
        self::assertContains('courier::extra.only_published', $keys);
        self::assertSame([], preg_grep('/^vendor|^courier\/|MetaCommand/', $keys));
    }

    #[RunInSeparateProcess]
    public function testConfigs(): void
    {
        config([
            'app.hosts' => ['one', 'two'],
            'app.domains' => ['foo.example.com' => ['enabled' => true]],
        ]);

        $configs = $this->loadTemplate('configs');
        $values = $configs->pluck('value', 'name');

        self::assertSame($configs->count(), $values->count());

        // Leafs keep their type, and the parents are arrays
        self::assertIsString($values['app.name']);
        self::assertSame([], $values['app']);
        self::assertSame([], $values['database.connections']);
        self::assertSame([], $values['app.hosts']);
        self::assertTrue($values['app.domains.foo.example.com.enabled']);
        self::assertArrayNotHasKey('app.domains.foo', $values->all());
    }

    #[RunInSeparateProcess]
    public function testMiddleware(): void
    {
        $router = $this->app['router'];
        $router->aliasMiddleware('invokable', InvokableMiddleware::class);
        $router->aliasMiddleware('missing', 'App\Http\Middleware\Missing');

        $middleware = $this->loadTemplate('middleware');

        self::assertSame(InvokableMiddleware::class, $middleware['invokable']['class']);
        self::assertSame('App\Http\Middleware\Missing', $middleware['missing']['class']);
    }

    #[RunInSeparateProcess]
    public function testAuth(): void
    {
        Gate::define('closure', fn () => true);
        Gate::define('invokable', new InvokableAbility());
        Gate::define('from-policy', [PostPolicy::class, 'publish']);
        Gate::guessPolicyNamesUsing(fn (string $class) => $class === Post::class ? PostPolicy::class : []);
        class_exists(Post::class);

        $abilities = $this->loadTemplate('auth');

        self::assertTrue($abilities->has(['closure', 'invokable', 'from-policy', 'publish']));
        self::assertSame(PostPolicy::class, $abilities['from-policy'][0]['policy_class']);
        self::assertSame(Post::class, $abilities['publish'][0]['model']);
    }

    public function testRoutes(): void
    {
        Route::get('/home', fn () => 'home')->name('home');
        Artisan::command('folio:list {--json}', function () {
            $this->line(json_encode([
                ['method' => 'GET', 'uri' => '/about', 'name' => 'about', 'view' => 'about.blade.php'],
            ]));
        });

        $names = $this->loadTemplate('routes')->pluck('name')->all();

        self::assertContains('home', $names);
        self::assertContains('about', $names);
    }

    public function testViews(): void
    {
        $views = __DIR__ . '/views';
        $this->app['view']->addLocation($views);
        $this->app['view']->addNamespace('courier', $views);
        $this->app['view']->addNamespace(hash('xxh128', 'components'), $views);

        $keys = $this->loadTemplate('views')->pluck('key')->map(fn ($key) => (string) $key);

        self::assertContains('mail.welcome', $keys);
        self::assertContains('courier::mail.welcome', $keys);
        self::assertCount(2, $keys->filter(fn ($key) => str_ends_with($key, 'mail.welcome')));
    }

    protected function loadTemplate(string $name): Collection
    {
        return require __DIR__ . '/../../../php-templates/' . $name . '.php';
    }

    protected function getPackageProviders($app)
    {
        return [IdeHelperServiceProvider::class];
    }
}

class InvokableMiddleware
{
    public function __invoke($request, $next)
    {
        return $next($request);
    }
}

class InvokableAbility
{
    public function __invoke()
    {
        return true;
    }
}

class Post extends \Illuminate\Database\Eloquent\Model
{
}

class PostPolicy
{
    public function publish()
    {
        return true;
    }
}
