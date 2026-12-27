<?php

declare(strict_types=1);

namespace Barryvdh\LaravelIdeHelper\Tests\Console\ModelsCommand\UnionRelations;

use Barryvdh\LaravelIdeHelper\Console\ModelsCommand;
use Barryvdh\LaravelIdeHelper\Tests\Console\ModelsCommand\AbstractModelsCommand;

class Test extends AbstractModelsCommand
{
    public function testRelationsWithUnionReturnTypes(): void
    {
        $tester = $this->runCommand($this->app->make(ModelsCommand::class), ['--write' => true]);

        $this->assertSame(0, $tester->getStatusCode());
        $this->assertStringContainsString('@property-read \Illuminate\Database\Eloquent\Collection<int, Simple> $activeChildren', $this->mockFilesystemOutput);
        $this->assertStringContainsString('@property-read int|null $active_children_count', $this->mockFilesystemOutput);
        $this->assertStringContainsString('@property-read Simple|null $activeChild', $this->mockFilesystemOutput);
        $this->assertStringNotContainsString('$notARelation', $this->mockFilesystemOutput);
    }
}
