<?php

declare(strict_types=1);

use CGrate\Laravel\Facades\CGrate;
use CGrate\Php\Contracts\CGrateServiceInterface;
use CGrate\Php\DTOs\BalanceResponseDTO;
use CGrate\Php\Exceptions\ConnectionException;
use CGrate\Php\Exceptions\InvalidResponseException;
use Illuminate\Support\Facades\Artisan;

it('shows the balance', function (): void {
    $fake = Mockery::mock(CGrateServiceInterface::class);
    $fake->shouldReceive('getAccountBalance')->once()->andReturn(BalanceResponseDTO::fromResponse(['responseCode' => 0, 'balance' => '12.34']));
    CGrate::swap($fake);

    expect(Artisan::call('cgrate:balance'))->toBe(0)
        ->and(Artisan::output())->toContain('ZMW 12.34');
});

it('fails when the balance is not known', function (): void {
    $fake = Mockery::mock(CGrateServiceInterface::class);
    $fake->shouldReceive('getAccountBalance')->once()->andThrow(InvalidResponseException::unexpectedFormat());
    CGrate::swap($fake);

    expect(Artisan::call('cgrate:balance'))->toBe(1)
        ->and(Artisan::output())->toContain('Invalid Response');
});

it('tells why the connection failed', function (): void {
    $fake = Mockery::mock(CGrateServiceInterface::class);
    $fake->shouldReceive('getAccountBalance')->once()
        ->andThrow(ConnectionException::fromThrowable(new RuntimeException('Could not connect to host'), 'Failed to get account balance'));
    CGrate::swap($fake);

    expect(Artisan::call('cgrate:balance'))->toBe(1)
        ->and(Artisan::output())->toContain('Failed to get account balance')->toContain('Could not connect to host');
});
