# Contributing

Thank you for helping with the Bunce Laravel SDK.

## Setup

Fork and clone the repository, then install the dependencies:

```bash
composer install
```

The package supports PHP 8.2 and 8.3 with Laravel 10, 11, 12 and 13. Do not use syntax that needs PHP 8.3 or newer.

## Scripts

| Command | What it does |
| --- | --- |
| `composer test` | Runs the Pest test suite |
| `composer analyse` | Runs Larastan at level max |
| `composer lint` | Checks the code style with Pint |
| `composer lint:fix` | Fixes the code style with Pint |

Run `composer test`, `composer analyse` and `composer lint` before you push. Every commit must pass all three.

## Code style

- Every PHP file starts with `declare(strict_types=1);`.
- Type every property, parameter and return value.
- Describe arrays with PHPStan shapes or generics.
- Format code with Pint using its default Laravel preset.

## Tests

- Write tests with Pest.
- Tests never call the network. Mock requests with Saloon's `MockClient`.
- Add a test with every behaviour change.

## Commits

Use `type(scope): imperative summary`:

- Types: `feat`, `fix`, `test`, `docs`, `chore`, `ci`, `refactor`.
- Write the summary in lowercase after the colon.
- Keep the subject to 72 characters or fewer.
- Write the subject only, with no body.
- Make each commit one change that passes the checks on its own.

Examples:

```text
feat(customers): add GetCustomer request
fix(connector): reject unsafe path segments
docs(readme): document the install command
```

## Pull requests

- Open one branch per pull request, branched from `main`.
- Fill in the pull request template.
- Merge with a merge commit. Do not squash or rebase.
- Delete the branch after it is merged.
