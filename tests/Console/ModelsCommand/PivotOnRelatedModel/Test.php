<?php

declare(strict_types=1);

namespace Barryvdh\LaravelIdeHelper\Tests\Console\ModelsCommand\PivotOnRelatedModel;

use Barryvdh\LaravelIdeHelper\Console\ModelsCommand;
use Barryvdh\LaravelIdeHelper\Tests\Console\ModelsCommand\AbstractModelsCommand;
use Barryvdh\LaravelIdeHelper\Tests\Console\ModelsCommand\PivotOnRelatedModel\Models\Role;
use Barryvdh\LaravelIdeHelper\Tests\Console\ModelsCommand\PivotOnRelatedModel\Models\User;

class Test extends AbstractModelsCommand
{
    public function test(): void
    {
        $tester = $this->runCommand($this->app->make(ModelsCommand::class), [
            '--write' => true,
        ]);

        $this->assertSame(0, $tester->getStatusCode());
        $this->assertStringContainsString('Written new phpDocBlock to', $tester->getDisplay());
        $this->assertMatchesMockedSnapshot();
    }

    public function testSingleModelUsesTheRelationsOfOtherModels(): void
    {
        $tester = $this->runCommand($this->app->make(ModelsCommand::class), [
            'model' => [Role::class],
            '--write' => true,
        ]);

        $this->assertSame(0, $tester->getStatusCode());
        $this->assertStringNotContainsString('Broken', $tester->getDisplay());
        $this->assertStringContainsString('@property-read RolePivot|Pivot|null $pivot', $this->withoutNamespaces());
        $this->assertStringContainsString('@property-read TraitPivot|null $grant', $this->withoutNamespaces());
        $this->assertStringNotContainsString('class User', $this->mockFilesystemOutput);
    }

    public function testIgnoredModelsAreNotAnalyzed(): void
    {
        $this->runCommand($this->app->make(ModelsCommand::class), [
            'model' => [Role::class],
            '--ignore' => User::class,
            '--write' => true,
        ]);

        $this->assertStringNotContainsString('$pivot', $this->mockFilesystemOutput);
    }

    private function withoutNamespaces(): string
    {
        return preg_replace('/\\\\(?:\w+\\\\)+/', '', $this->mockFilesystemOutput);
    }
}
