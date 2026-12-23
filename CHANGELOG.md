# Changelog

## 2.0.0 (23 December 2026)

This is a security release. Everyone on 1.0.0 should upgrade.

### Security

- Payment notifications are confirmed with the bank before any event is sent. In 1.0.0 the "signature validation" only checked that an invoice number and an amount were present, so anyone could send a notification and have an order marked as paid.
- The invoice and status endpoints no longer exist until you set `api_middleware`. In 1.0.0 they had no access check. They also crashed before answering, so they are not known to have exposed anything.
- Logs no longer contain customers' contact details.

### Fixed

- A completed payment (`CHARGE`) was reported as pending.
- A cancelled payment (`CANCEL_OLD`) and a card check (`VERIFIED`) were reported as paid, because the bank sends reason code 0 for those too.
- The pay button was refused by Laravel's CSRF protection and never opened, and it sent the customer to the notification address after paying.
- `<x-epay-button>` works as documented.
- The bank's notifications were refused on Laravel 10.
- The invoice, status and widget endpoints failed with a type error.
- The bank's test environment has moved to new addresses.
- Bank result codes such as 102 were sent as HTTP statuses.

### Added

- Laravel 13.

### Removed

- `validate_signature`, `PaymentStatus::fromCode()`, `PaymentStatus::fromReasonCode()` and `EpayException::invalidSignature()`.

See [Upgrading from 1.x](README.md#upgrading-from-1x).

## 1.0.0 (30 November 2025)

First release. Do not use it: see 2.0.0.
