# Changelog

All notable changes to `cgrate-laravel` will be documented in this file.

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
