<?php

declare(strict_types=1);

namespace Barryvdh\LaravelIdeHelper\Tests\Console\ModelsCommand\ArrayShapes;

use Barryvdh\LaravelIdeHelper\Console\ModelsCommand;
use Barryvdh\LaravelIdeHelper\Tests\Console\ModelsCommand\AbstractModelsCommand;

class Test extends AbstractModelsCommand
{
    public function testArrayShapesArePreserved(): void
    {
        $tester = $this->runCommand($this->app->make(ModelsCommand::class), ['--write' => true]);

        $this->assertSame(0, $tester->getStatusCode());
        $this->assertStringContainsString('@property-read array{longitude: float|null, latitude: float|null} $center', $this->mockFilesystemOutput);
        $this->assertStringContainsString('@property-read array{ Carbon: string, date?: \Illuminate\Support\Carbon }|null $visit', $this->mockFilesystemOutput);
        $this->assertStringContainsString('@property-read list<array{id: int, date: \Illuminate\Support\Carbon}> $visits', $this->mockFilesystemOutput);
    }
}
