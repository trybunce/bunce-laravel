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

## Releasing

Only maintainers release. A release is a manual run of the **Release** workflow, and it releases the tip of `main`.

1. Merge everything that belongs in the release into `main`.
2. Set `BunceConnector::VERSION` in `src/BunceConnector.php` to the new version, for example `0.1.0`, and merge that change.
3. In `CHANGELOG.md`, replace `Unreleased` in the heading of the new version with the release date, and move any new entries under it. Merge that change too.
4. Open **Actions**, choose **Release**, select **Run workflow**, and enter the version without a `v` prefix (`0.1.0`, not `v0.1.0`).

The workflow stops at the first failing step. It has two jobs.

The `verify` job has a read-only token, and the checkout does not keep it. In order, it:

1. Checks that the input looks like `1.2.3`.
2. Checks out `main` and records the commit it tests.
3. Installs the dependencies with Laravel 12 on PHP 8.3, then fails when `BunceConnector::VERSION` differs from the input.
4. Runs `composer test`, `composer analyse` and `composer lint`.

The `release` job starts only when `verify` passes. It has the write token and never runs Composer. In order, it:

1. Checks out the commit that `verify` tested, with its full history, and fails when that commit is no longer on `main`.
2. Fails when the tag `v<version>` already exists.
3. Generates the release notes from the commit subjects since the previous `v*` tag, grouped by type (`feat`, `fix`, `docs`, `chore`, `ci`, `test`, `refactor` and other). A `(#123)` in a subject becomes a link to the pull request. Run `node .github/scripts/generate-release-notes.js 1.2.3` to preview the notes locally, and `node .github/scripts/generate-release-notes.js --self-check` to run the script's own checks.
4. Creates and pushes the annotated tag `v<version>` on that commit. Nothing else is pushed.
5. Creates the GitHub release with those notes.
6. Tells Packagist to update the package.

Versions follow [Semantic Versioning](https://semver.org/). The first release is `0.1.0`.

The workflow needs the repository secrets `PACKAGIST_USERNAME` and `PACKAGIST_TOKEN`. The Packagist package `trybunce/bunce-laravel` must already be submitted, with the repository `https://github.com/trybunce/bunce-laravel`.

If the workflow fails after the tag is pushed, do not rerun it with the same version. Fix the problem, then either finish the remaining steps by hand (the GitHub release, the Packagist update) or delete the tag and release and run the workflow again.
