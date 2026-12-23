<?php

namespace NawrasBukhari\Epay\Tests;

use Orchestra\Testbench\TestCase as Orchestra;
use NawrasBukhari\Epay\EpayServiceProvider;

abstract class TestCase extends Orchestra
{
    /**
     * Setup the test environment.
     *
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();

        // Set up test configuration with real ePayment test credentials
        config([
            'epay.env' => 'test',
            'epay.client_id' => 'test',
            'epay.client_secret' => 'yF587AV9Ms94qN2QShFzVR3vFnWkhjbAK3sG',
            'epay.terminal_id' => '67e34d63-102f-4bd1-898e-370781d0074d',
            'epay.shop_id' => '04f25a4b-d2bd-4dd8-b3a7-9390be4774c4',
            'epay.username' => 'halykfinanceUSD@halykbank.nb',
            'epay.password' => 'XVp36qar',
        ]);
    }

    /**
     * Get package providers.
     *
     * @param \Illuminate\Foundation\Application $app
     * @return array
     */
    protected function getPackageProviders($app): array
    {
        return [
            EpayServiceProvider::class,
        ];
    }

    /**
     * Define environment setup.
     *
     * @param \Illuminate\Foundation\Application $app
     * @return void
     */
    protected function defineEnvironment($app): void
    {
        $app['config']->set('database.default', 'testing');
        $app['config']->set('epay.api_middleware', ['web']);
        $app['config']->set('app.key', 'base64:' . base64_encode('A' . str_repeat('a', 31)));
    }
}

