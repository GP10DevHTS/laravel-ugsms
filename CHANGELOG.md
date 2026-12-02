# Changelog

All notable changes to `gp10devhts/laravel-ugsms` are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project follows [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Added

- Laravel package for UGSMS API v2 with auto-discovery, configuration publishing,
  service-container bindings, and a facade.
- SMS sending to one or multiple recipients.
- Personalized bulk SMS with optional reference and `Idempotency-Key` header.
- SMS transaction status lookup.
- Account balance and usage statistics.
- Mobile money payment initiation with optional callback URL.
- Documented sandbox endpoints for SMS send, bulk SMS, and account balance.
- Typed response DTOs for SMS, bulk SMS, balance, usage, and payments.
- Specific exceptions for authentication, validation, insufficient balance,
  not found, conflict, rate limiting, server errors, connection failures,
  unexpected responses, invalid configuration, and unsupported sandbox calls.
- API key redaction and header-only authentication.
- Opt-in retries limited to safe GET requests; SMS and payment POST requests are
  never retried.
- PHPUnit/Orchestra Testbench test suite using Laravel HTTP fakes.

### Security

- API keys are never placed in URLs, request bodies, logs, or exception messages.
- Retries cannot duplicate SMS deliveries or payment requests.
