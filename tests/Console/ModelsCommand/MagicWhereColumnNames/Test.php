<?php

declare(strict_types=1);

namespace Barryvdh\LaravelIdeHelper\Tests\Console\ModelsCommand\MagicWhereColumnNames;

use Barryvdh\LaravelIdeHelper\Console\ModelsCommand;
use Barryvdh\LaravelIdeHelper\Tests\Console\ModelsCommand\AbstractModelsCommand;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class Test extends AbstractModelsCommand
{
    public function testMagicWhereMethods(): void
    {
        Schema::create('magic_where', function (Blueprint $table) {
            $table->string('name');
            $table->string('Title');
            $table->string('first_name');
            $table->string('createdAt');
            $table->string('address_1');
        });

        $tester = $this->runCommand($this->app->make(ModelsCommand::class), ['--write' => true]);

        $this->assertSame(0, $tester->getStatusCode());
        $this->assertStringContainsString('whereName($value)', $this->mockFilesystemOutput);
        $this->assertStringContainsString('whereTitle($value)', $this->mockFilesystemOutput);
        $this->assertStringContainsString('whereFirstName($value)', $this->mockFilesystemOutput);
        $this->assertStringContainsString('@property string $createdAt', $this->mockFilesystemOutput);
        $this->assertStringNotContainsString('whereCreatedAt(', $this->mockFilesystemOutput);
        $this->assertStringNotContainsString('whereAddress1(', $this->mockFilesystemOutput);
    }
}
