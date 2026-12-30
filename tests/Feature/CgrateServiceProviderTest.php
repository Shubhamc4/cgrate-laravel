<?php

declare(strict_types=1);

use CGrate\Laravel\Facades\CGrate;
use CGrate\Php\Contracts\CGrateServiceInterface;
use CGrate\Php\DTOs\PaymentRequestDTO;
use CGrate\Php\Enums\PaymentOutcome;
use CGrate\Php\Exceptions\ConnectionException;
use CGrate\Php\Exceptions\ValidationException;
use CGrate\Php\Services\CGrateService;

it('registers the CGrate service', function (): void {
    $service = app('CGrate');
    expect($service)->toBeInstanceOf(CGrateService::class);
});

it('gives the same service for the interface and the facade', function (): void {
    expect(app(CGrateServiceInterface::class))->toBe(app('CGrate'))
        ->and(CGrate::getFacadeRoot())->toBe(app('CGrate'));
});

it('uses a fake everywhere, also when the facade was used before', function (string $how): void {
    CGrate::getFacadeRoot();
    app(CGrateServiceInterface::class);

    $fake = Mockery::mock(CGrateServiceInterface::class);
    match ($how) {
        'swap' => CGrate::swap($fake),
        'name' => app()->instance('CGrate', $fake),
        'interface' => app()->instance(CGrateServiceInterface::class, $fake),
    };

    expect(CGrate::getFacadeRoot())->toBe($fake)
        ->and(app(CGrateServiceInterface::class))->toBe($fake);
})->with(['swap', 'name', 'interface']);

it('accepts a valid configuration', function (string $key, mixed $value): void {
    config()->set("cgrate.{$key}", $value);

    expect(app('CGrate'))->toBeInstanceOf(CGrateService::class);
})->with([
    ['timeout', null], ['timeout', ''], ['timeout', '60'], ['timeout', 60], ['test_mode', false],
]);

it('refuses an invalid configuration with a validation error', function (string $key, mixed $value, string $error): void {
    config()->set("cgrate.{$key}", $value);

    try {
        app('CGrate');
    } catch (ValidationException $e) {
        expect(array_keys($e->errors()))->toBe([$error]);

        $this->artisan('cgrate:balance')->assertFailed();

        return;
    }

    $this->fail('The configuration was accepted');
})->with([
    ['timeout', '0', 'timeout'], ['timeout', '-5', 'timeout'], ['timeout', '1.5', 'timeout'], ['timeout', 1.5, 'timeout'],
    ['timeout', '5seconds', 'timeout'], ['timeout', 'abc', 'timeout'], ['timeout', true, 'timeout'],
    ['test_mode', 'false', 'testMode'], ['test_mode', 'yes', 'testMode'], ['test_mode', null, 'testMode'],
    ['options', 'bad', 'options'],
    ['username', null, 'username'], ['username', 123, 'username'], ['password', '', 'password'],
]);

it('passes the timeout and options to the connection', function (): void {
    // Accepts a connection but never answers
    $server = stream_socket_server('tcp://127.0.0.1:0');
    config()->set('cgrate.options.proxy_port', (int) substr(strrchr(stream_socket_get_name($server, false), ':'), 1));
    config()->set('cgrate.timeout', '1');
    $start = microtime(true);

    try {
        @CGrate::processCustomerPayment(PaymentRequestDTO::create(10.5, '260970000000', 'ORDER-1'));
        $this->fail('The payment did not fail');
    } catch (ConnectionException $e) {
        expect($e->getOutcome())->toBe(PaymentOutcome::NOT_SENT)
            ->and(microtime(true) - $start)->toBeGreaterThan(0.9)->toBeLessThan(5);
    } finally {
        fclose($server);
    }
});

it('works with a published configuration of an older version', function (): void {
    $config = config('cgrate');
    unset($config['timeout']);
    config()->set('cgrate', $config);

    expect(app('CGrate'))->toBeInstanceOf(CGrateService::class);
});

it('can access the CGrate service through the facade', function (): void {
    expect(fn () => CGrate::getFacadeRoot())
        ->not->toThrow(Exception::class);
});

it('merges the CGrate configuration', function (): void {
    $config = config('cgrate');
    expect($config)->toBeArray()
        ->and($config)->toHaveKeys(['username', 'password', 'test_mode', 'options'])
        ->and($config['test_mode'])->toBeTrue();
});
