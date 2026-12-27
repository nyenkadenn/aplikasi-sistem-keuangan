<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    public function createApplication()
    {
        $app = parent::createApplication();
        // Jangan pernah berjalan terhadap basis data asli.
        if ($app['config']['database.connections.pgsql.host'] !== '127.0.0.1') {
            throw new \RuntimeException('Tes hanya boleh memakai basis data lokal (DB_HOST=127.0.0.1).');
        }

        return $app;
    }
}
