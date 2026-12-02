<?php

declare(strict_types=1);

namespace GP10DevHTS\UgSms\Tests\Feature;

use GP10DevHTS\UgSms\Exceptions\InvalidConfigurationException;
use GP10DevHTS\UgSms\Facades\UgSms as UgSmsFacade;
use GP10DevHTS\UgSms\Tests\TestCase;
use GP10DevHTS\UgSms\UgSms;
use GP10DevHTS\UgSms\UgSmsServiceProvider;
use Illuminate\Support\ServiceProvider;

final class ServiceProviderTest extends TestCase
{
    public function test_it_binds_the_manager_as_a_singleton_and_alias(): void
    {
        $manager = $this->app->make(UgSms::class);

        $this->assertInstanceOf(UgSms::class, $manager);
        $this->assertSame($manager, $this->app->make(UgSms::class));
        $this->assertSame($manager, $this->app->make('ugsms'));
    }

    public function test_the_facade_resolves_the_manager(): void
    {
        $this->assertInstanceOf(UgSms::class, UgSmsFacade::getFacadeRoot());
    }

    public function test_the_config_file_is_publishable(): void
    {
        $paths = ServiceProvider::pathsToPublish(UgSmsServiceProvider::class, 'ugsms-config');

        $this->assertNotEmpty($paths);
        $this->assertArrayHasKey(
            realpath(__DIR__.'/../../config/ugsms.php'),
            $paths,
        );
    }

    public function test_the_package_metadata_declares_auto_discovery(): void
    {
        $composer = json_decode(
            (string) file_get_contents(__DIR__.'/../../composer.json'),
            true,
            flags: JSON_THROW_ON_ERROR,
        );

        $this->assertSame(
            [UgSmsServiceProvider::class],
            $composer['extra']['laravel']['providers'],
        );
        $this->assertSame(
            UgSmsFacade::class,
            $composer['extra']['laravel']['aliases']['UgSms'],
        );
    }

    public function test_it_throws_when_the_api_key_is_missing(): void
    {
        $this->configureUgSms(['api_key' => '']);

        $this->expectException(InvalidConfigurationException::class);

        $this->app->make(UgSms::class);
    }

    public function test_it_throws_when_the_base_url_is_invalid(): void
    {
        $this->configureUgSms(['base_url' => 'not-a-url']);

        $this->expectException(InvalidConfigurationException::class);

        $this->app->make(UgSms::class);
    }
}
