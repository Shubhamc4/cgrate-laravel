<?php

declare(strict_types=1);

namespace CGrate\Laravel\Events;

use CGrate\Php\DTOs\PaymentRequestDTO;
use CGrate\Php\Enums\ResponseCode;
use CGrate\Php\Exceptions\CGrateException;
use Error;
use Exception;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use ReflectionProperty;

/**
 * Event triggered when a payment fails.
 *
 * Dispatch it only when no money was moved, so when the outcome of the exception says isNoMoneyMoved().
 */
final readonly class PaymentFailed
{
    use Dispatchable;
    use SerializesModels {
        __serialize as private serializeProperties;
        __unserialize as private unserializeProperties;
    }

    /**
     * Create a new event instance.
     *
     * @param  PaymentRequestDTO  $request  The original payment request
     * @param  string  $errorMessage  The error message
     * @param  ResponseCode|null  $responseCode  The response code if available
     * @param  CGrateException|null  $exception  The exception that caused the failure if available
     */
    public function __construct(
        public PaymentRequestDTO $request,
        public string $errorMessage,
        public ?ResponseCode $responseCode = null,
        public ?CGrateException $exception = null,
    ) {}

    /**
     * Prepare the event for the queue.
     *
     * @return array<string, mixed>
     */
    public function __serialize(): array
    {
        $values = $this->serializeProperties();

        if ($this->exception !== null) {
            $values['exception'] = $this->serializeException($this->exception);
        }

        return $values;
    }

    /**
     * Restore the event from the queue.
     *
     * @param  array<string, mixed>  $values
     */
    public function __unserialize(array $values): void
    {
        // An event that was queued by version 2.1.0 or older holds the exception itself
        if (is_string($values['exception'] ?? null)) {
            $values['exception'] = unserialize($values['exception']);
        }

        $this->unserializeProperties($values);
    }

    /**
     * Serialize the exception without the arguments in its trace. They can hold secrets, and closures
     * that can not be serialized. The exception itself is left as it was.
     */
    private function serializeException(CGrateException $exception): string
    {
        $changed = [];

        try {
            for ($e = $exception; $e !== null; $e = $e->getPrevious()) {
                $property = new ReflectionProperty($e instanceof Error ? Error::class : Exception::class, 'trace');
                $trace = $e->getTrace();
                $changed[] = [$property, $e, $trace];
                $property->setValue($e, array_map(fn (array $call): array => array_diff_key($call, ['args' => true]), $trace));
            }

            return serialize($exception);
        } finally {
            foreach ($changed as [$property, $e, $trace]) {
                $property->setValue($e, $trace);
            }
        }
    }
}
