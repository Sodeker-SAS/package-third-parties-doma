<?php

declare(strict_types=1);

namespace Sodeker\ThirdParties\Tests;

use Orchestra\Testbench\TestCase as Orchestra;
use Sodeker\ThirdParties\DomaThirdPartiesServiceProvider;

/**
 * Base de las pruebas del paquete. Las conexiones `tenant` y `landlord` son
 * SQLite en memoria: las pruebas crean solo las tablas que necesitan.
 */
abstract class TestCase extends Orchestra
{
    /**
     * @param  mixed  $app
     * @return list<class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [DomaThirdPartiesServiceProvider::class];
    }

    /**
     * @param  mixed  $app
     */
    protected function defineEnvironment($app): void
    {
        foreach (['tenant', 'landlord'] as $connection) {
            $app['config']->set("database.connections.{$connection}", [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
                'foreign_key_constraints' => true,
            ]);
        }
    }
}
