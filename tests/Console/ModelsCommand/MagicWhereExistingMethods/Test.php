<?php

declare(strict_types=1);

namespace Barryvdh\LaravelIdeHelper\Tests\Console\ModelsCommand\MagicWhereExistingMethods;

use Barryvdh\LaravelIdeHelper\Console\ModelsCommand;
use Barryvdh\LaravelIdeHelper\Tests\Console\ModelsCommand\AbstractModelsCommand;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class Test extends AbstractModelsCommand
{
    public function testMagicWhereMethods(): void
    {
        Schema::create('magic_where', function (Blueprint $table) {
            $table->string('date');
            $table->string('key');
            $table->string('title');
        });

        $tester = $this->runCommand($this->app->make(ModelsCommand::class), ['--write' => true]);

        $this->assertSame(0, $tester->getStatusCode());
        $this->assertStringContainsString('@property string $date', $this->mockFilesystemOutput);
        $this->assertStringNotContainsString('whereDate(', $this->mockFilesystemOutput);
        $this->assertStringNotContainsString('whereKey(', $this->mockFilesystemOutput);
        $this->assertStringContainsString('whereTitle($value)', $this->mockFilesystemOutput);
    }
}
