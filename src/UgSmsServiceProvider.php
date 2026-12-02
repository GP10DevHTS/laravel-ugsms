<?php

declare(strict_types=1);

namespace GP10DevHTS\UgSms;

use GP10DevHTS\UgSms\Contracts\UgSmsClientInterface;
use GP10DevHTS\UgSms\Http\UgSmsClient;
use GP10DevHTS\UgSms\Services\AccountService;
use GP10DevHTS\UgSms\Services\PaymentService;
use GP10DevHTS\UgSms\Services\SmsService;
use GP10DevHTS\UgSms\Support\UgSmsConfig;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\ServiceProvider;

final class UgSmsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(dirname(__DIR__).'/config/ugsms.php', 'ugsms');

        $this->app->singleton(UgSmsConfig::class, function (Application $app): UgSmsConfig {
            $config = $app->make('config')->get('ugsms', []);

            return UgSmsConfig::fromArray(is_array($config) ? $config : []);
        });

        $this->app->singleton(UgSmsClientInterface::class, function (Application $app): UgSmsClientInterface {
            return new UgSmsClient(
                $app->make(Factory::class),
                $app->make(UgSmsConfig::class),
            );
        });

        $this->app->singleton(SmsService::class, function (Application $app): SmsService {
            return new SmsService(
                $app->make(UgSmsClientInterface::class),
                $app->make(UgSmsConfig::class),
            );
        });

        $this->app->singleton(AccountService::class, function (Application $app): AccountService {
            return new AccountService(
                $app->make(UgSmsClientInterface::class),
                $app->make(UgSmsConfig::class),
            );
        });

        $this->app->singleton(PaymentService::class, function (Application $app): PaymentService {
            return new PaymentService(
                $app->make(UgSmsClientInterface::class),
                $app->make(UgSmsConfig::class),
            );
        });

        $this->app->singleton(UgSms::class, function (Application $app): UgSms {
            return new UgSms(
                $app->make(SmsService::class),
                $app->make(AccountService::class),
                $app->make(PaymentService::class),
            );
        });

        $this->app->alias(UgSms::class, 'ugsms');
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                dirname(__DIR__).'/config/ugsms.php' => config_path('ugsms.php'),
            ], 'ugsms-config');
        }
    }
}
