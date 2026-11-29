<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Http;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Regla del proyecto: las pruebas nunca tocan redes externas.
        // Cualquier llamada HTTP no simulada con Http::fake() falla de
        // inmediato, en lugar de consumir tokens reales de las APIs.
        Http::preventStrayRequests();
    }
}
