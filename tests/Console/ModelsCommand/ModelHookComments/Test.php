<?php

declare(strict_types=1);

namespace Barryvdh\LaravelIdeHelper\Tests\Console\ModelsCommand\ModelHookComments;

use Barryvdh\LaravelIdeHelper\Console\ModelsCommand;
use Barryvdh\LaravelIdeHelper\Tests\Console\ModelsCommand\AbstractModelsCommand;
use Barryvdh\LaravelIdeHelper\Tests\Console\ModelsCommand\ModelHookComments\Hooks\CommentHook;

class Test extends AbstractModelsCommand
{
    protected function getEnvironmentSetUp($app)
    {
        parent::getEnvironmentSetUp($app);

        $app['config']->set('ide-helper.model_hooks', [CommentHook::class]);
    }

    public function testHookCanReplaceComments(): void
    {
        $tester = $this->runCommand($this->app->make(ModelsCommand::class), ['--write' => true]);

        $this->assertSame(0, $tester->getStatusCode());
        $this->assertStringContainsString('@property int $id Comment for a column', $this->mockFilesystemOutput);
        $this->assertStringContainsString('@property-read string $full_name Comment from the hook', $this->mockFilesystemOutput);
        $this->assertStringContainsString('@property-read string|null $nickname Unchanged comment', $this->mockFilesystemOutput);
    }
}
