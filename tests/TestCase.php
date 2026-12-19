<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    /** Última barreira: RefreshDatabase apaga tudo no banco em que estiver conectado. */
    public function createApplication()
    {
        $app = parent::createApplication();
        $database = $app['config']->get('database.connections.'.$app['config']->get('database.default').'.database');

        if (! str_ends_with($database, '_test')) {
            throw new RuntimeException("Testes bloqueados: \"{$database}\" não é um banco de testes.");
        }

        return $app;
    }
}
