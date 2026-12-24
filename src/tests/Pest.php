<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
 * Testes de Feature sobem a aplicação Laravel (TestCase) e recriam o banco a cada teste.
 * Testes de Unit ficam sem o framework, para rodarem rápido.
 * O TestCase desliga o @vite (ver tests/TestCase.php).
 */
pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');
