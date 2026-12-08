# Bunce Laravel SDK

A strictly typed Laravel client for the Bunce REST API, built on Saloon 4.

> [!NOTE]
> This package is under development and is not on Packagist yet.

## Features

The package is built in stages. These are its goals:

- A Saloon 4 connector with one request class per Bunce endpoint
- Typed input objects and typed response resources, checked by Larastan at level max
- A `Bunce` facade
- A `bunce` mail transport
- Artisan commands for installing the package and importing customers

## Requirements

- PHP 8.2 or higher
- Laravel 10, 11, 12 or 13

Laravel 13 requires PHP 8.3.

Laravel 10 and 11 are past their security support window. Composer blocks every release of them through security advisories, so installing on those versions needs `composer config audit.block-insecure false`. Upgrade to Laravel 12 or 13 when you can.

## Installation

The package is not on Packagist yet. Until it is published, install it from the GitHub repository:

```bash
composer config repositories.bunce-laravel vcs https://github.com/trybunce/bunce-laravel
composer require trybunce/bunce-laravel:dev-main
```

Once it is published, install it with:

```bash
composer require trybunce/bunce-laravel
```

Add your secret key to `.env`:

```dotenv
BUNCE_SECRET_KEY=your-secret-key
```

## Contributing

Contributions are welcome. Read the [contributing guide](CONTRIBUTING.md) first.

## License

The MIT License (MIT). See the [LICENSE](LICENSE) file for details.
