<?php

declare(strict_types=1);

namespace CGrate\Laravel;

use CGrate\Laravel\Console\Commands\CheckAccountBalance;
use CGrate\Php\Config\CGrateConfig;
use CGrate\Php\Contracts\CGrateServiceInterface;
use CGrate\Php\Services\CGrateService;
use Illuminate\Contracts\Foundation\Application;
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
                'testMode' => $config['test_mode'] ?? null,
                'timeout' => $timeout,
                'options' => $config['options'] ?? [],
            ]);
        });

        // Must come before alias(), or it would create the service now
        $this->linkReplacements();

        $this->app->alias('CGrate', CGrateServiceInterface::class);
    }

    /**
     * Replacing the interface cuts its link to the name 'CGrate', which would keep the real service.
     * Replace that too and link them again, so a fake is used everywhere.
     */
    private function linkReplacements(): void
    {
        // After instance() and CGrate::swap()
        $this->app->rebinding(CGrateServiceInterface::class, function (Application $app, CGrateServiceInterface $service): void {
            $app->instance('CGrate', $service);
            $app->alias('CGrate', CGrateServiceInterface::class);
        });

        // After bind() and singleton(), which Laravel does not report, so look when the service is asked for.
        // While the replacement is made it can ask for 'CGrate' itself, to wrap the real service
        $isLinking = false;
        $link = function (string $abstract, array $parameters, Application $app) use (&$isLinking): void {
            if ($isLinking || $app->isAlias(CGrateServiceInterface::class)) {
                return;
            }

            $isLinking = true;

            try {
                $app->instance(CGrateServiceInterface::class, $app->make(CGrateServiceInterface::class));
            } finally {
                $isLinking = false;
            }
        };

        $this->app->beforeResolving(CGrateServiceInterface::class, $link);
        $this->app->beforeResolving('CGrate', $link);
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
