<?php
namespace Tests;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;
abstract class TestCase extends BaseTestCase
{
    public function createApplication()
    {
        $app = parent::createApplication();

        if ($app->configurationIsCached()) {
            throw new RuntimeException(
                'Testi apturēti: Laravel konfigurācija ir kešota. '
                . 'Palaidiet "php artisan config:clear" un mēģiniet vēlreiz.'
            );
        }

        $environment = $app->environment();
        $connection = $app['config']->get('database.default');
        $database = $app['config']
            ->get("database.connections.{$connection}.database");

        if ($environment !== 'testing') {
            throw new RuntimeException(
                "Testi apturēti: APP_ENV ir '{$environment}', nevis 'testing'."
            );
        }

        if ($database !== 'kosmetika_store_testing') {
            throw new RuntimeException(
                "Testi apturēti: tiek izmantota datubāze '{$database}'. "
                . "Testiem atļauta tikai 'kosmetika_store_testing'."
            );
        }

        return $app;
    }
}