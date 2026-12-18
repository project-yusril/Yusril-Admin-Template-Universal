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
        $config = $app['config'];

        if ($app->configurationIsCached()
            || ! $app->environment('testing')
            || $config->get('database.default') !== 'pgsql'
            || filled($config->get('database.connections.pgsql.url'))
            || $config->get('database.connections.pgsql.database') !== 'yatu_test'
            || $config->get('database.connections.pgsql.username') !== 'yatu_test_user') {
            throw new RuntimeException('Tests require uncached configuration and PostgreSQL database yatu_test with role yatu_test_user and no DB_URL.');
        }

        return $app;
    }
}
