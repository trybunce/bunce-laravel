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

## Configuration

Set the secret key of your Bunce workspace in `.env`. The other keys are optional:

```dotenv
BUNCE_SECRET_KEY=your-secret-key
BUNCE_BASE_URL=https://api.bunce.so/v1
BUNCE_TIMEOUT=30
BUNCE_CONNECT_TIMEOUT=10
```

To change the settings in a file, publish the config:

```bash
php artisan vendor:publish --tag=bunce-config
```

This creates `config/bunce.php`:

| Key               | Environment variable    | Default                   | Description                                                                          |
| ----------------- | ----------------------- | ------------------------- | ------------------------------------------------------------------------------------ |
| `secret_key`      | `BUNCE_SECRET_KEY`      | none                      | The secret key, sent in the `X-Authorization` header.                                |
| `base_url`        | `BUNCE_BASE_URL`        | `https://api.bunce.so/v1` | The API root. A missing `/v1` is added. Plain `http` is only allowed for `localhost`, `127.0.0.1` and `[::1]`. |
| `timeout`         | `BUNCE_TIMEOUT`         | `30`                      | The request timeout in seconds. It must be greater than zero.                        |
| `connect_timeout` | `BUNCE_CONNECT_TIMEOUT` | `10`                      | The connection timeout in seconds. It must be greater than zero.                     |

The package reads the secret key when a request is sent, so Artisan commands run without it. Sending a request with no key throws a `MissingSecretKeyException`. A key with control characters, or a base URL that is not https, throws a `BunceConfigurationException`.

## Contributing

Contributions are welcome. Read the [contributing guide](CONTRIBUTING.md) first.

## License

The MIT License (MIT). See the [LICENSE](LICENSE) file for details.
