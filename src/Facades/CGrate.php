<?php

declare(strict_types=1);

namespace CGrate\Laravel\Facades;

use CGrate\Php\Contracts\CGrateServiceInterface;
use CGrate\Php\Services\CGrateService;
use Illuminate\Support\Facades\Facade;

/**
 * Facade for interacting with the CGrate payment service.
 *
 * This facade provides a simple interface to interact with the CGrate payment gateway.
 * It handles payment processing, payment status check, cash deposits, and account balance queries.
 *
 * @method  static  \CGrate\Php\DTOs\BalanceResponseDTO
 * getAccountBalance()  Get the account balance from CGrate
 * @method static string[] getAvailableCashDepositIssuers() List all supporting cash deposit issuers
 * @method  static  \CGrate\Php\DTOs\PaymentResponseDTO
 * processCustomerPayment(\CGrate\Php\DTOs\PaymentRequestDTO $request)
 * Process a payment for a customer
 * @method  static  \CGrate\Php\DTOs\PaymentResponseDTO
 * queryCustomerPayment(string $transactionReference)  Query the status of a customer payment
 * @method  static  \CGrate\Php\DTOs\CashDepositResponseDTO
 * processCashDeposit(\CGrate\Php\DTOs\CashDepositRequestDTO $cashDeposit)
 * Cash deposit to a customer account
 * @method static string generateTransactionReference(string $prefix = 'CG')
 *                                                                           Generate a unique transaction reference
 * @method static string getCustomerIssuerName(string $customerAccount)
 *                                                                      Determines the issuer name for a 543 payment service based on the customer's contact number
 *
 * @see CGrateService
 */
final class CGrate extends Facade
{
    /**
     * Get the registered name of the component.
     */
    protected static function getFacadeAccessor(): string
    {
        return CGrateServiceInterface::class;
    }

    /**
     * Ask the container each time, so the facade also uses a fake that was put there after the facade was used or swapped.
     *
     * @param  string  $name
     */
    protected static function resolveFacadeInstance($name): mixed
    {
        return self::$app ? self::$app[$name] : parent::resolveFacadeInstance($name);
    }
}
