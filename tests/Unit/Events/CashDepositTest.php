<?php

declare(strict_types=1);

use CGrate\Laravel\Events\CashDeposit;
use CGrate\Php\DTOs\CashDepositResponseDTO;
use CGrate\Php\Enums\PaymentOutcome;

it('keeps the outcome when it is queued', function (string $received, PaymentOutcome $outcome): void {
    $response = CashDepositResponseDTO::fromResponse(['responseCode' => 0, 'depositorReference' => $received], 'CD-1');

    $event = unserialize(serialize(new CashDeposit($response, [])));

    expect($event->response->getOutcome())->toBe($outcome);
})->with([['CD-1', PaymentOutcome::PAID], ['OTHER', PaymentOutcome::UNCLEAR]]);
