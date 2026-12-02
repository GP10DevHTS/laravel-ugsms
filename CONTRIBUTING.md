# Contributing

Thank you for contributing to `gp10devhts/laravel-ugsms`.

## Development setup

1. Clone the repository:

   ```bash
   git clone https://github.com/GP10DevHTS/laravel-ugsms.git
   cd laravel-ugsms
   ```

2. Install dependencies:

   ```bash
   composer install
   ```

3. Run the test suite:

   ```bash
   composer test
   ```

## Guidelines

- Follow PSR-12 and use `declare(strict_types=1);` in PHP files.
- Keep the package focused on documented UGSMS API v2 behavior.
- Do not add undocumented endpoints or speculative request fields.
- Use Laravel's HTTP Client for all API communication.
- Add or update tests for every behavior change.
- Tests must use Laravel HTTP fakes and must never send real SMS, make real
  payments, or contact the live UGSMS API.
- Do not commit API keys, `.env` files, or other credentials.
- Keep exception messages free of API keys and other secrets.
- Do not enable automatic retries for SMS or payment POST requests.
- Update `README.md` and `CHANGELOG.md` when behavior or documentation changes.
- Keep new dependencies to a minimum. Runtime dependencies should be limited to
  Laravel components.

## Pull requests

- Create a feature branch from `main`.
- Keep commits focused and descriptive.
- Include a clear summary of the change, the motivation, and the tests run.
- Confirm the full test suite passes before opening the pull request.

## Reporting issues

Include the package version, Laravel and PHP versions, a minimal reproduction,
and the expected versus actual behavior. Remove API keys and personal data from
logs and request dumps before posting.
