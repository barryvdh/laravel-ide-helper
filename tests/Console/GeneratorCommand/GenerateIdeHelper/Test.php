<?php

declare(strict_types=1);

namespace Barryvdh\LaravelIdeHelper\Tests\Console\GeneratorCommand\GenerateIdeHelper;

use Barryvdh\LaravelIdeHelper\Console\GeneratorCommand;
use Barryvdh\LaravelIdeHelper\Tests\Console\GeneratorCommand\AbstractGeneratorCommand;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class Test extends AbstractGeneratorCommand
{
    public function testGenerator(): void
    {
        Arr::macro('arr_custom_macro', function () {
        });
        DB::macro('db_custom_macro', function () {
        });
        $this->app['config']->set('ide-helper.include_complete_stubs', ['\\' . Arr::class]);
        $this->app['config']->set('ide-helper.macro_default_return_types', [Arr::class => 'Custom_Fake_Class']);

        $command = $this->app->make(GeneratorCommand::class);

        $tester = $this->runCommand($command);

        $this->assertSame(0, $tester->getStatusCode());

        $this->assertStringContainsString('A new helper file was written to _ide_helper.php', $tester->getDisplay());
        $this->assertStringContainsString('public static function configure($basePath = null)', $this->mockFilesystemOutput);
        $this->assertStringContainsString('* @return \Custom_Fake_Class', $this->mockFilesystemOutput);
        $this->assertStringContainsString('public static function arr_custom_macro()', $this->mockFilesystemOutput);
        $this->assertStringContainsString('public static function db_custom_macro()', $this->mockFilesystemOutput);
        $this->assertStringContainsString('return \Illuminate\Support\Arr::add', $this->mockFilesystemOutput);
        $this->assertStringNotContainsString('return \Illuminate\Support\Str::of', $this->mockFilesystemOutput);
    }

    public function testConstructorIsKeptForMacroableClasses(): void
    {
        Collection::macro('collection_custom_macro', function () {
        });

        $tester = $this->runCommand($this->app->make(GeneratorCommand::class));

        $this->assertSame(0, $tester->getStatusCode());

        $start = strpos($this->mockFilesystemOutput, "    class Collection {\n");
        $this->assertNotFalse($start);
        $class = substr($this->mockFilesystemOutput, $start, strpos($this->mockFilesystemOutput, "\n    }\n", $start) - $start);

        $this->assertStringContainsString('public function __construct($items = [])', $class);
        $this->assertStringContainsString('public static function collection_custom_macro()', $class);
        $this->assertStringNotContainsString('@static', substr($class, 0, strpos($class, '__construct')));

        // Facades don't get a constructor
        $this->assertStringNotContainsString('public function __construct($app)', $this->mockFilesystemOutput);
    }

    public function testArrayShapesInReturnTypes(): void
    {
        $this->runCommand($this->app->make(GeneratorCommand::class));

        $this->assertStringContainsString('@return list<array{name: string, ', $this->mockFilesystemOutput);
        $this->assertStringNotContainsString('\\array{', $this->mockFilesystemOutput);
        $this->assertStringNotContainsString('\\list<', $this->mockFilesystemOutput);
    }

    public function testFilename(): void
    {
        $command = $this->app->make(GeneratorCommand::class);

        $tester = $this->runCommand($command, [
            'filename' => 'foo.php',
        ]);

        $this->assertSame(0, $tester->getStatusCode());
        $this->assertStringContainsString('A new helper file was written to foo.php', $tester->getDisplay());
    }
}
