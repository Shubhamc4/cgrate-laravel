<?php

declare(strict_types=1);

use CGrate\Laravel\Events\PaymentFailed;
use CGrate\Php\DTOs\PaymentRequestDTO;
use CGrate\Php\Enums\PaymentOutcome;
use CGrate\Php\Enums\ResponseCode;
use CGrate\Php\Exceptions\ConnectionException;
use CGrate\Php\Exceptions\InvalidResponseException;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

it('uses Dispatchable and SerializesModels traits', function () {
    $traits = class_uses(PaymentFailed::class);

    expect($traits)->toHaveKey(Dispatchable::class);
    expect($traits)->toHaveKey(SerializesModels::class);
});

it('can be instantiated with payment request and error message', function () {
    $request = new PaymentRequestDTO(
        transactionAmount: 10.00,
        customerMobile: '260970000000',
        paymentReference: 'INVOICE-123'
    );

    $event = new PaymentFailed($request, 'Payment failed');

    expect($event->request)->toBe($request);
    expect($event->errorMessage)->toBe('Payment failed');
    expect($event->responseCode)->toBeNull();
    expect($event->exception)->toBeNull();
});

it('can be instantiated with response code', function () {
    $request = new PaymentRequestDTO(
        transactionAmount: 10.00,
        customerMobile: '260970000000',
        paymentReference: 'INVOICE-123'
    );

    $event = new PaymentFailed(
        $request,
        'Insufficient balance',
        ResponseCode::from(1)
    );

    expect($event->request)->toBe($request);
    expect($event->errorMessage)->toBe('Insufficient balance');
    expect($event->responseCode)->toBe(ResponseCode::from(1));
    expect($event->exception)->toBeNull();
});

it('can be instantiated with exception', function () {
    $request = new PaymentRequestDTO(
        transactionAmount: 10.00,
        customerMobile: '260970000000',
        paymentReference: 'INVOICE-123'
    );

    $exception = new InvalidResponseException('Connection error', code: 1);

    $event = new PaymentFailed(
        $request,
        'Connection error',
        null,
        $exception
    );

    expect($event->request)->toBe($request);
    expect($event->errorMessage)->toBe('Connection error');
    expect($event->responseCode)->toBeNull();
    expect($event->exception)->toBe($exception);
});

it('can be dispatched and listened to', function () {
    $request = new PaymentRequestDTO(
        transactionAmount: 10.00,
        customerMobile: '260970000000',
        paymentReference: 'INVOICE-123'
    );

    // Fake Event facade
    Event::fake([
        PaymentFailed::class,
    ]);

    // Dispatch the event
    PaymentFailed::dispatch($request, 'Payment failed');

    // Assert it was dispatched
    Event::assertDispatched(PaymentFailed::class, function ($event) use ($request) {
        return $event->request === $request &&
            $event->errorMessage === 'Payment failed';
    });
});

it('can be queued with the exception, without the arguments in its trace', function () {
    $before = ini_set('zend.exception_ignore_args', '0');

    // A closure can not be serialized, and the arguments can hold secrets
    $fail = fn (Closure $closure, string $secret) => new RuntimeException('Could not connect to host');
    $exception = ConnectionException::fromThrowable($fail(fn () => null, 'my-secret'), 'Failed', PaymentOutcome::NOT_SENT);
    ini_set('zend.exception_ignore_args', $before);
    $trace = $exception->getPrevious()->getTrace();
    expect($trace[0]['args'][1])->toBe('my-secret');

    $request = new PaymentRequestDTO(10.00, '260970000000', 'INVOICE-123');
    $queued = serialize(new PaymentFailed($request, 'Failed', ResponseCode::UNKNOWN, $exception));
    $event = unserialize($queued);

    expect($queued)->not->toContain('my-secret')
        ->and($event->request)->toEqual($request)
        ->and($event->errorMessage)->toBe('Failed')
        ->and($event->responseCode)->toBe(ResponseCode::UNKNOWN)
        ->and($event->exception)->toBeInstanceOf(ConnectionException::class)
        ->and($event->exception->getOutcome())->toBe(PaymentOutcome::NOT_SENT)
        ->and($event->exception->getLine())->toBe($exception->getLine())
        ->and($event->exception->getPrevious()->getMessage())->toBe('Could not connect to host')
        ->and($exception->getPrevious()->getTrace())->toBe($trace);
});

it('can be queued without an exception', function () {
    $event = new PaymentFailed(new PaymentRequestDTO(10.00, '260970000000', 'INVOICE-123'), 'Failed');

    expect(unserialize(serialize($event)))->toEqual($event);
});
