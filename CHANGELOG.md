# Changelog

All notable changes to `cgrate-laravel` will be documented in this file.

## 2.2.0 - 2026-12-30

### Changed
- Requires Laravel 11 or higher in `composer.json`, as the README already said. Projects on Laravel 10 stay on 2.1.0

### Fixed
- `PaymentFailed` with an exception could not be queued when PHP keeps arguments in traces (`zend.exception_ignore_args` is off). They are now left out of the queue
- After the service was replaced through `CGrate::swap()` or the interface, `app('CGrate')` still gave the real service, so a test that used it could reach CGrate
- After `CGrate::swap()`, the facade ignored a fake that was put in the container later
- `CGrate::shouldReceive()` and `CGrate::spy()` failed, because the service is final
- `CGrate::generateTransactionReference()` and `CGrate::getCustomerIssuerName()` failed when the service was a fake
- `cgrate:balance` now also shows why a connection failed
- A configuration without `test_mode` is refused with a `ValidationException`, no longer with a PHP error

## 2.1.0 - 2026-12-30

### Added
- `timeout` in `config/cgrate.php`, set with `CGRATE_TIMEOUT`: how many seconds to wait for an answer
- The service can be injected as `CGrate\Php\Contracts\CGrateServiceInterface`, and replaced by a fake in tests

### Fixed
- Missing credentials and other wrong configuration values caused a `TypeError`. They are now a `ValidationException`, which `cgrate:balance` reports
- The facade kept the first service it used, so a test that replaced the service later could still reach CGrate
- The README said that payments can be reversed, which the package does not support

### Changed
- Requires `shubhamc4/cgrate-php` 2.1, which no longer reads an unclear answer as paid, and tells with `getOutcome()` whether money may have been moved. Read its [upgrade notes](https://github.com/shubhamc4/cgrate-php/blob/main/CHANGELOG.md)
- The service connects at the first request, no longer when it is resolved
- The specification and tests are no longer part of the Composer download

## 2.0.3 - 2026-04-10

### Fixed
- Removed `ReversePaymentResponseDTOTest` — the `ReversePaymentResponseDTO` class was removed in v2.0.2 and the test was causing a class-not-found failure

### Changed
- Removed `cache_wsdl` and `trace` from the published `config/cgrate.php` options — these are now driven automatically by `CGrateConfig::getDefaultOptions()` based on `test_mode`, so production gets `WSDL_CACHE_DISK` and test mode gets `WSDL_CACHE_NONE`
- Updated `CGrate` facade `@method` docblock for `getAvailableCashDepositIssuers()` return type from `array` to `string[]`

### Requires
- `shubhamc4/cgrate-php` >= 2.0.3

## 2.0.2 - 2025-07-16

- Added getAvailableCashDepositIssuers method to the list of all the valid cash deposit issuer
- Added processCashDeposit method to process cash deposit
- Added queryCustomerPayment method to query the customer payment status
- Removed invalid queryTransactionStatus and reverseCustomerPayment method

## 2.0.1 - 2025-07-15

- minor fixes

## 2.0.0 - 2025-05-12

feat: Introduce PHP 8.2+ compatible shubhamc4/cgrate-php v2.0

- This release adds shubhamc4/cgrate-php (version 2.0) to the project's composer dependencies. This version is required for full compatibility and optimal performance on PHP 8.2 and subsequent releases.

## 1.0.0 - 2025-05-08

### Added

- Initial release
- Support for CGrate payment service integration
- Core functionality:
  - Get account balance
  - Process customer payments
  - Query transaction status
  - Reverse payments
- Event system for payment endpoints (PaymentProcessed, PaymentFailed, PaymentReversed)
- Comprehensive exception handling
- Data Transfer Objects for convenient API interaction
- Artisan command for checking account balance
- Validation for payment requests
- WS-Security authentication for SOAP API
- Detailed documentation and usage examples
