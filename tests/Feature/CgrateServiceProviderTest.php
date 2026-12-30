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

it('uses the last fake everywhere', function (string $first, string $second, bool $usedBefore): void {
    if ($usedBefore) {
        CGrate::getFacadeRoot();
    }

    foreach ([$first, $second] as $how) {
        $fake = Mockery::mock(CGrateServiceInterface::class);
        match ($how) {
            'swap' => CGrate::swap($fake),
            'name' => app()->instance('CGrate', $fake),
            'interface' => app()->instance(CGrateServiceInterface::class, $fake),
        };

        expect(CGrate::getFacadeRoot())->toBe($fake)
            ->and(app(CGrateServiceInterface::class))->toBe($fake)
            ->and(app('CGrate'))->toBe($fake);
    }
})->with(['swap', 'name', 'interface'])->with(['swap', 'name', 'interface'])->with([false, true]);

it('uses a fake that is bound to the interface or the name', function (string $abstract, string $method, bool $usedBefore, string $first): void {
    if ($usedBefore) {
        app(CGrateServiceInterface::class);
    }

    $fake = Mockery::mock(CGrateServiceInterface::class);
    app()->{$method}($abstract, fn () => $fake);

    $services = [
        'facade' => fn () => CGrate::getFacadeRoot(),
        'interface' => fn () => app(CGrateServiceInterface::class),
        'name' => fn () => app('CGrate'),
    ];

    expect($services[$first]())->toBe($fake);

    foreach ($services as $service) {
        expect($service())->toBe($fake);
    }
})->with([CGrateServiceInterface::class, 'CGrate'])->with(['bind', 'singleton'])->with([false, true])->with(['facade', 'interface', 'name']);

it('lets an application wrap the service once', function (string $first): void {
    app()->bind(CGrateServiceInterface::class, function () {
        $wrapper = Mockery::mock(CGrateServiceInterface::class);
        $wrapper->wrapped = app('CGrate');

        return $wrapper;
    });

    $wrapper = app($first);

    expect($wrapper->wrapped)->toBeInstanceOf(CGrateService::class)
        ->and(app('CGrate'))->toBe($wrapper)
        ->and(app(CGrateServiceInterface::class))->toBe($wrapper);
})->with([CGrateServiceInterface::class, 'CGrate']);

it('can be mocked through the facade', function (): void {
    CGrate::shouldReceive('getAvailableCashDepositIssuers')->once()->andReturn(['Airtel']);

    expect(app(CGrateServiceInterface::class)->getAvailableCashDepositIssuers())->toBe(['Airtel']);
});

it('can be spied on through the facade', function (): void {
    $spy = CGrate::spy();

    expect(app('CGrate'))->toBe($spy);
});

it('still makes references and finds issuers when the service is a fake', function (): void {
    CGrate::swap(Mockery::mock(CGrateServiceInterface::class));

    expect(CGrate::generateTransactionReference('INVOICE'))->toStartWith('INVOICE-')
        ->and(CGrate::getCustomerIssuerName('260970000000'))->toBe(CGrateService::getCustomerIssuerName('260970000000'));

    CGrate::shouldReceive('generateTransactionReference')->once()->with('INVOICE')->andReturn('INVOICE-1');

    expect(CGrate::generateTransactionReference('INVOICE'))->toBe('INVOICE-1');
});

it('refuses a configuration without test mode, and needs no options', function (): void {
    config()->set('cgrate', ['username' => 'user', 'password' => 'secret']);

    expect(fn () => app('CGrate'))->toThrow(ValidationException::class);

    config()->set('cgrate.test_mode', true);

    expect(app('CGrate'))->toBeInstanceOf(CGrateService::class);
});

it('keeps one mock when the facade is given several expectations', function (): void {
    CGrate::swap(Mockery::mock(CGrateServiceInterface::class));
    CGrate::shouldReceive('generateTransactionReference')->once()->andReturn('CG-1');
    CGrate::shouldReceive('getCustomerIssuerName')->once()->andReturn('Airtel');

    expect(CGrate::generateTransactionReference())->toBe('CG-1')
        ->and(app('CGrate')->getCustomerIssuerName('260970000000'))->toBe('Airtel');
});

it('does not create the service before it is used', function (): void {
    expect(app()->resolved('CGrate'))->toBeFalse();
});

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
