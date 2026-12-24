<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // O @vite das views vira no-op. Sem isso, renderizar uma página falha no CI,
        // onde não há public/build/manifest.json nem public/hot (o Vite não roda nos testes).
        $this->withoutVite();
    }
}
