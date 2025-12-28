# Contributing

Thanks for considering a contribution.

## Reporting bugs

Open an issue with the smallest reproduction you can manage: the table class, the
column/filter definition, and what you expected versus what happened. Include your PHP,
Laravel and Livewire versions.

Please do **not** open a public issue for a security vulnerability: see [SECURITY.md](SECURITY.md).

## Development setup

```bash
git clone <your-fork>
cd datatable
composer install
```

## Before opening a pull request

```bash
composer test      # Pest: must be green
composer lint      # Pint, --test mode
composer analyse   # PHPStan/Larastan
```

`composer format` applies the Pint fixes for you.

## Releasing

Maintainers publish a version by pushing a SemVer tag such as `v1.2.3`. The release
workflow validates the Composer package, runs tests and quality checks, then creates a
GitHub release with generated release notes. Configure the Packagist GitHub hook once so
Packagist discovers pushed tags automatically.

## Expectations for a pull request

- **Every behavioural change ships with a test** that fails before the change and passes
  after. Bug fixes get a regression test; security fixes get an attack-shaped test (the
  hostile payload, asserted to no longer work).
- Keep `declare(strict_types=1)`, explicit return types, and PHPDoc array shapes/generics.
- Don't change the public API without saying so in the PR description: this package is
  extended by user code, so a renamed method or reordered parameter is a breaking change.
- Preserve the `dt-*` class names in Blade output. Consumers style against them, and the
  test suite asserts them.
- One logical change per pull request.

## Testing against multiple Laravel versions

The suite runs on Testbench. To check a different framework version locally:

```bash
composer require --dev "laravel/framework:^12.0" --with-all-dependencies
composer test
```

## Security-sensitive areas

Changes touching any of these need particular care and explicit tests:

- action dispatch and authorization (`src/Actions`, the dispatch paths in the component)
- row-scope resolution: anything that turns a client-supplied id into a model
- the query pipeline (`src/Concerns/Has*`, `ResolvesRelationColumns`): client-supplied
  column, sort and filter keys must never reach the builder unvalidated
- query caching: the cache key must isolate actors and tenants
- export/import: CSV formula neutralisation and mass assignment
