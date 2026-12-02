<?php

declare(strict_types=1);

namespace GP10DevHTS\UgSms\Tests;

use GP10DevHTS\UgSms\Contracts\UgSmsClientInterface;
use GP10DevHTS\UgSms\Services\AccountService;
use GP10DevHTS\UgSms\Services\PaymentService;
use GP10DevHTS\UgSms\Services\SmsService;
use GP10DevHTS\UgSms\Support\UgSmsConfig;
use GP10DevHTS\UgSms\UgSms;
use GP10DevHTS\UgSms\UgSmsServiceProvider;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\Facades\Http;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    /**
     * @param  \Illuminate\Foundation\Application  $app
     * @return array<int, class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [
            UgSmsServiceProvider::class,
        ];
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->configureUgSms();

        Http::preventStrayRequests();
    }

    /**
     * Reconfigure the package and discard any resolved singleton instances.
     *
     * @param  array<string, mixed>  $overrides
     */
    protected function configureUgSms(array $overrides = []): void
    {
        $config = array_replace_recursive([
            'api_key' => 'test-api-key',
            'base_url' => 'https://www.ugsms.com/api/v2',
            'sender_id' => null,
            'sandbox' => false,
            'timeout' => 30,
            'connect_timeout' => 10,
            'retry' => [
                'times' => 0,
                'delay' => 0,
            ],
        ], $overrides);

        config(['ugsms' => $config]);

        foreach ([
            UgSmsConfig::class,
            UgSmsClientInterface::class,
            SmsService::class,
            AccountService::class,
            PaymentService::class,
            UgSms::class,
        ] as $abstract) {
            $this->app->forgetInstance($abstract);
        }

        Facade::clearResolvedInstances();
    }

    protected function ugSms(): UgSms
    {
        return $this->app->make(UgSms::class);
    }
}
