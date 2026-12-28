<?php

declare(strict_types=1);

namespace Barryvdh\LaravelIdeHelper\Tests\Console\ModelsCommand\AbstractModels;

use Barryvdh\LaravelIdeHelper\Console\ModelsCommand;
use Barryvdh\LaravelIdeHelper\Tests\Console\ModelsCommand\AbstractModelsCommand;

final class Test extends AbstractModelsCommand
{
    public function test(): void
    {
        $command = $this->app->make(ModelsCommand::class);

        $tester = $this->runCommand($command, [
            '--write' => true,
        ]);

        $this->assertSame(0, $tester->getStatusCode());
        $this->assertStringContainsString('Written new phpDocBlock to', $tester->getDisplay());

        // The abstract model is annotated, the one with an abstract method is skipped.
        $this->assertStringContainsString('@property int $id', $this->mockFilesystemOutput);
        $this->assertStringContainsString('active()', $this->mockFilesystemOutput);
        $this->assertStringNotContainsString('WithAbstractMethod', $this->mockFilesystemOutput);
        $this->assertStringNotContainsString('class@anonymous', $this->mockFilesystemOutput);

        $this->assertMatchesMockedSnapshot();
    }
}
