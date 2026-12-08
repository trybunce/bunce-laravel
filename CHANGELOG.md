# Changelog

All notable changes to this project are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [0.1.0] - Unreleased

First release of the Laravel SDK for the Bunce v1 API.

### Added

- A typed `Bunce` facade and `BunceConnector`, built on Saloon 4, with one request class per Bunce endpoint and a `bunce` config file.
- Modules for customers, events, messaging, segments, attributes and broadcasts. Every call has a typed input object (`*Data`) and returns a typed resource, a `CursorPage`, a `BulkResult` or a `bool`.
- Enums for the allowed values, such as `DeviceType`, `TemplateChannel`, `SegmentType` and `AttributeDataType`.
- Typed exceptions that extend `BunceException`: `BunceApiException` for any error response, with `BunceBadRequestException`, `BunceAuthenticationException`, `BunceNotFoundException`, `BunceValidationException`, `BunceRateLimitException` (with `getRetryAfter()`) and `BunceServerException` for the common statuses, `BunceTransportException` for a request that fails before a complete response arrives, plus `MissingSecretKeyException`, `BunceConfigurationException` and `InvalidPathSegmentException`.
- A `bunce` mail transport, so `Mail::send()` goes through Bunce.
- Three Artisan commands: `bunce:install`, `bunce:test` and `bunce:import-customers`.
- Support for PHP 8.2 and 8.3 with Laravel 10, 11, 12 and 13.

### Security

- The base URL must use `https`. Plain `http` is only accepted for `localhost`, `127.0.0.1` and `[::1]`.
- Every ID that goes into a URL path is validated and percent-encoded. Empty and whitespace-only IDs, `.`, `..` and any ID that contains `/` throw `InvalidPathSegmentException` before a request is sent.
- The secret key is sent in the `X-Authorization` header only. It stays out of exception messages, dumps of the connector and mail transport errors.

### Notes

- Template calls use the `/messaging/transactional/templates` routes, because the `/transactions/templates` routes in the Node SDK and the docs return 404.
- Bunce does not sign webhooks, and this package has no webhook receiver.
- The package does not retry requests, and it does not cover the Transactions API.
- Laravel 10 and 11 are past security support. Composer blocks every release of them through security advisories, so installing the package there needs `composer config audit.block-insecure false`.
