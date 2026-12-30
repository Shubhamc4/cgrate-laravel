<?php

declare(strict_types=1);

namespace CGrate\Laravel;

use CGrate\Laravel\Console\Commands\CheckAccountBalance;
use CGrate\Php\Config\CGrateConfig;
use CGrate\Php\Contracts\CGrateServiceInterface;
use CGrate\Php\Services\CGrateService;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\ServiceProvider;

final class CGrateServiceProvider extends ServiceProvider
{
    protected array $commands = [
        CheckAccountBalance::class,
    ];

    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/cgrate.php', 'cgrate');

        $this->app->singleton('CGrate', function (): CGrateService {
            $config = Config::get('cgrate');
            $timeout = $config['timeout'] ?? null;

            // A value from the environment is text. Anything but a whole number stays as it is, and is refused
            if (is_string($timeout)) {
                $timeout = $timeout === '' ? null : filter_var($timeout, FILTER_VALIDATE_INT, ['options' => ['default' => $timeout]]);
            }

            // Not through CGrateConfig::create(), which stops with a TypeError on a wrong type
            return new CGrateService([
                'username' => $config['username'] ?? null,
                'password' => $config['password'] ?? null,
                'endpoint' => CGrateConfig::ENDPOINT,
                'testEndpoint' => CGrateConfig::TEST_ENDPOINT,
                'testMode' => $config['test_mode'],
                'timeout' => $timeout,
                'options' => $config['options'],
            ]);
        });

        $this->app->alias('CGrate', CGrateServiceInterface::class);
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/cgrate.php' => config_path(path: 'cgrate.php'),
            ], 'config');

            $this->commands($this->commands);
        }
    }
}
