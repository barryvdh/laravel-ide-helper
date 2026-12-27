<?php

declare(strict_types=1);

namespace Barryvdh\LaravelIdeHelper\Tests\Console\ModelsCommand\GeneratePhpdocWithForcedFqnMixin;

use Barryvdh\LaravelIdeHelper\Console\ModelsCommand;
use Barryvdh\LaravelIdeHelper\Tests\Console\ModelsCommand\AbstractModelsCommand;
use Barryvdh\LaravelIdeHelper\Tests\Console\ModelsCommand\GeneratePhpdocWithForcedFqnMixin\Models\Post;

class Test extends AbstractModelsCommand
{
    protected function getEnvironmentSetUp($app)
    {
        parent::getEnvironmentSetUp($app);

        $app['config']->set('ide-helper.force_fqn', true);
    }

    public function test(): void
    {
        // Not autoloadable, because it has no namespace
        require_once __DIR__ . '/Models/ModelWithoutNamespace.php';

        $command = $this->app->make(ModelsCommand::class);

        $tester = $this->runCommand($command, [
            '--write-mixin' => true,
        ]);

        $this->assertSame(0, $tester->getStatusCode());
        $this->assertStringContainsString('Written new phpDocBlock to', $tester->getDisplay());

        // The model file is written before the helper file
        [$modelFiles] = explode('// @formatter:off', $this->mockFilesystemOutput);

        $this->assertStringContainsString(' * @mixin \\' . Post::class . "\n", str_replace('IdeHelperPost', 'Post', $modelFiles));
        $this->assertStringContainsString(" * @mixin \\IdeHelperModelWithoutNamespace\n", $modelFiles);
        // The existing short tag is replaced
        $this->assertStringNotContainsString('@mixin IdeHelper', $modelFiles);
    }
}
