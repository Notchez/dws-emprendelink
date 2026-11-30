<?php

namespace Tests;

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    public function createApplication(): Application
    {
        $app = parent::createApplication();
        $connection = $app->make('db')->connection();
        $database = $connection->getDatabaseName();

        // Laravel configura la conexión antes de ejecutar RefreshDatabase.
        if (! $app->environment('testing')
            || $connection->getDriverName() !== 'mysql'
            || ! (str_ends_with($database, '_test') || str_ends_with($database, '_testing'))) {
            throw new RuntimeException(
                'La suite requiere APP_ENV=testing y una conexión MySQL a una base con sufijo _test o _testing.',
            );
        }

        return $app;
    }
}
