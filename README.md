# Bunce Laravel SDK

[![Pull Request Checks](https://github.com/trybunce/bunce-laravel/actions/workflows/pr.yml/badge.svg)](https://github.com/trybunce/bunce-laravel/actions/workflows/pr.yml)

A strictly typed Laravel client for the Bunce REST API, built on Saloon 4.

> [!NOTE]
> This package is under development and is not on Packagist yet.

<!--ts-->
* [Features](#features)
* [Requirements](#requirements)
* [Installation](#installation)
* [Configuration](#configuration)
* [Error handling](#error-handling)
* [Sending mail](#sending-mail)
* [Artisan commands](#artisan-commands)
  * [bunce:install](#bunceinstall)
  * [bunce:test](#buncetest)
  * [bunce:import-customers](#bunceimport-customers)
* [Usage](#usage)
* [Modules](#modules)
  * [Customers](#customers)
  * [Events](#events)
  * [Messaging](#messaging)
  * [Segments](#segments)
  * [Attributes](#attributes)
  * [Broadcasts](#broadcasts)
* [Things to know](#things-to-know)
* [Coming from bunce-php or @bunce/node](#coming-from-bunce-php-or-buncenode)
* [Testing your code](#testing-your-code)
* [Contributing](#contributing)
* [License](#license)
<!--te-->

## Features

- A typed `Bunce` facade and `BunceConnector`, built on Saloon 4, with one request class per Bunce endpoint
- Typed input objects (`*Data`) and typed response resources (`Customer`, `Segment`, `CursorPage`, `BulkResult` and more), checked by Larastan at level max
- Typed exceptions for the common error statuses (any other error response throws `BunceApiException`), with the status code, the response body and the retry delay
- A `bunce` mail transport, so `Mail::send()` goes through Bunce
- Three Artisan commands: `bunce:install`, `bunce:test` and `bunce:import-customers`
- Customers, events, messaging, segments, attributes and broadcasts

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

The timeouts are read once, when the connector sends its first request. The `Bunce` facade and the container share one connector, so a later change to `bunce.timeout` or `bunce.connect_timeout` does not apply to it.

## Error handling

Every error response throws a `BunceApiException`, or one of its subclasses for the common statuses:

| Status            | Exception                      |
| ----------------- | ------------------------------ |
| 400               | `BunceBadRequestException`     |
| 401               | `BunceAuthenticationException` |
| 404               | `BunceNotFoundException`       |
| 422               | `BunceValidationException`     |
| 429               | `BunceRateLimitException`      |
| 500 to 599        | `BunceServerException`         |
| any other 3xx/4xx | `BunceApiException`            |

```php
use Bunce\Laravel\Exceptions\BunceApiException;
use Bunce\Laravel\Exceptions\BunceRateLimitException;
use Bunce\Laravel\Exceptions\BunceTransportException;
use Bunce\Laravel\Exceptions\BunceValidationException;

try {
    // Any Bunce::...() call
} catch (BunceValidationException $exception) {
    $exception->getErrors();       // array<int|string, mixed>, the `errors` of the response
} catch (BunceRateLimitException $exception) {
    $exception->getRetryAfter();   // ?int, seconds from the Retry-After header
} catch (BunceApiException $exception) {
    $exception->getStatusCode();   // int
    $exception->getMessage();      // the `message` of the response, or a message with the status code
    $exception->getResponseBody(); // ?array, the decoded body when it is a JSON object
    $exception->getRawBody();      // string
} catch (BunceTransportException $exception) {
    // No complete response arrived: a DNS failure, a refused connection or a timeout.
}
```

All of them extend `BunceException`, which also covers configuration errors and unsafe IDs.

The exceptions never keep the request, because it holds the secret key in the `X-Authorization` header. A `BunceTransportException` keeps the class name and message of the network error in a plain `RuntimeException` (`getPrevious()`), and the package exceptions drop the call arguments from their stack trace.

## Sending mail

The package registers a `bunce` mail transport. Each message goes to the Bunce transactional email endpoint through the connector, so it uses your `BUNCE_SECRET_KEY` and `BUNCE_BASE_URL`. Set the mailer in `.env`:

```dotenv
MAIL_MAILER=bunce
MAIL_FROM_ADDRESS=hello@example.com
MAIL_FROM_NAME=Example
```

Then send mail the usual way:

```php
use Illuminate\Support\Facades\Mail;

Mail::to('ada@example.com')->send(new WelcomeMail);
```

The sender domain must be verified in Bunce, or the API rejects the email and the transport throws.

The message type of the email defaults to `transactional`. To change it, set `message_type` on the mailer in `config/mail.php`:

```php
'mailers' => [
    'bunce' => [
        'transport' => 'bunce',
        'message_type' => 'otp',
    ],
],
```

The package defines the `bunce` mailer when your `config/mail.php` has none, and it keeps the one you define.

The email has an HTML body, a text body, or both. The transport sends one request per `To` address, in the order of the addresses, and each recipient gets its own email. If a request fails, the transport throws and the addresses after it get nothing, but the emails to the addresses before it were already sent. Send to one address per message when you need to retry a single recipient.

The Bunce endpoint takes one recipient and no attachments, so the transport does not support `cc`, `bcc`, `Reply-To` addresses (`replyTo()` on a mailable) or attachments (including inline images). A message with any of them, a message without a `From`, `To` or subject, or a message without a body throws a `Symfony\Component\Mailer\Exception\TransportException` before it sends anything.

A failed send also throws a `TransportException`: the message is the one of the Bunce exception, and the Bunce exception is not chained, so a dump of the exception never shows the secret key. It also throws when the API does not confirm the send.

## Artisan commands

The package registers three commands when the application runs in the console.

### bunce:install

```bash
php artisan bunce:install
```

The command sets the package up:

1. It publishes `config/bunce.php`. When the file exists, it asks before it overwrites it, and without interaction it keeps the file.
2. It asks for your secret key with a hidden prompt, or reads it from `--key`. The key is required and must not contain control characters.
3. It writes `BUNCE_SECRET_KEY` to the `.env` file of the application: it replaces the line when there is one, otherwise it appends the line, and it creates the file when it does not exist. A new file is only readable by its owner. The key is never printed.
4. It asks whether to set `MAIL_MAILER=bunce`. Skip the question with `--mailer`.
5. When Bunce is the mailer, it asks whether to send a test email and then runs `bunce:test`. Send it without the question with `--test`, or skip the question and the test with `--no-test`.

| Option      | Description                                                    |
| ----------- | -------------------------------------------------------------- |
| `--key=`    | The Bunce secret key. Skips the prompt.                        |
| `--mailer`  | Sets `MAIL_MAILER=bunce` without asking.                       |
| `--test`    | Sends the test email without asking, also without interaction. |
| `--no-test` | Does not offer or send a test email. Wins over `--test`.       |

Without interaction (`--no-interaction`, for a deploy script or CI) the command asks nothing: it needs `--key` and fails with a message when it is missing, it only sets the mailer with `--mailer`, and it sends no test email unless you add `--test` (the test email then goes to the from address, and Bunce must be the mailer):

```bash
php artisan bunce:install --key="$BUNCE_SECRET_KEY" --mailer --no-interaction
php artisan bunce:install --key="$BUNCE_SECRET_KEY" --mailer --test --no-interaction
```

A value with a space, a `#`, a quote, a backslash or a `$` is written in double quotes. When the `.env` file cannot be written, the command says so and exits with a failure, so you can add the variable yourself. When the test email fails, the key and mailer are saved, and the command exits with a failure.

### bunce:test

```bash
php artisan bunce:test
php artisan bunce:test --to=ada@example.com
```

The command sends a test email through the `bunce` mailer, so Bunce does not have to be the default mailer (`MAIL_MAILER`). It fails with a message unless the `bunce` mailer is configured (`mail.mailers.bunce`, which the package adds when it is missing) and `MAIL_FROM_ADDRESS` (`mail.from.address`) is set.

The recipient is the `--to` address. Without `--to`, an interactive run asks for it (the from address is the default), and a run without interaction uses the from address. The address must be a valid email address.

On success the command prints the recipient. When the send fails, for example because the sender domain is not verified in Bunce, it prints the message of the error, never a stack trace or the secret key, and exits with a failure.

### bunce:import-customers

```bash
php artisan bunce:import-customers
php artisan bunce:import-customers --model="App\Models\Member" --phone-column=mobile --id-column=id
```

The command reads the rows of an Eloquent model in chunks and creates a Bunce customer for each one, with `Bunce::bulkCreateCustomers()`.

| Option             | Default           | Description                                                               |
| ------------------ | ----------------- | ------------------------------------------------------------------------- |
| `--model=`         | `App\Models\User` | The model. The class must exist and extend `Illuminate\Database\Eloquent\Model`. |
| `--chunk=`         | `500`             | Rows per request, from 1 to 500.                                          |
| `--email-column=`  | `email`           | The column with the email.                                                |
| `--name-column=`   | `name`            | The column with the full name. It is split at the first space into the first and last name. |
| `--phone-column=`  | `phone`           | The column with the phone number.                                         |
| `--id-column=`     | none              | The column that becomes the customer ID. Optional.                        |

Bunce requires a first name, a last name and a phone number, and a customer ID or an email. A row that lacks one of them is skipped, not sent: a name with one word has no last name, so it is skipped. The command prints why for the first 10 skipped rows.

The command prints the number of imported, failed and skipped rows. When Bunce rejects a chunk with a validation error (422), a list of errors counts as failed (one row per error) and the other rows of the chunk count as imported, because Bunce saved them. When the answer has no list of errors, the whole chunk counts as failed. The messages are printed, and the import goes on with the next chunk. Any other Bunce error, such as an invalid key or a rate limit, stops the import and is printed. The command exits with a failure when any row failed or the import stopped, and with success when rows were only skipped.

The command does the same work as the `Bunce\Laravel\Actions\ImportCustomersAction`, which you can call from your code and which returns an `ImportCustomersResult` with `imported`, `failed`, `skipped`, `errors`, `skipReasons` and `stoppedBy`.

## Usage

The `Bunce` facade resolves the `BunceConnector` singleton:

```php
use Bunce\Laravel\Facades\Bunce;
```

The facade is fully typed: it lists every connector method with its parameters and return type, so your editor and Larastan check `Bunce::createCustomer(...)` calls.

You can also inject the connector:

```php
use Bunce\Laravel\BunceConnector;

class SyncCustomers
{
    public function __construct(private readonly BunceConnector $bunce) {}
}
```

Do not keep the connector in the constructor of a queued job. The job is serialized when it is queued, and a connector that has sent a request holds closures, which cannot be serialized. Resolve the connector in `handle()`, or use the facade:

```php
use Bunce\Laravel\BunceConnector;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;

class SyncCustomer implements ShouldQueue
{
    use Dispatchable;
    use Queueable;

    public function __construct(private readonly int $userId) {}

    public function handle(BunceConnector $bunce): void
    {
        // $bunce->createCustomer(...)
    }
}
```

The connector methods return typed objects. A method that returns one record returns its resource class. A list with cursor pagination returns a `CursorPage` of resources, which you can count and loop over. A plain list returns a `list` of resources. A method that only confirms an action returns `bool`. A bulk method returns a `BulkResult` with the saved rows and the errors.

To read the full response, send a request class yourself. The response is a `BunceApiResponse`:

```php
$response = Bunce::send($request);

$response->success();    // bool
$response->message();    // ?string
$response->dataObject(); // array<string, mixed>
$response->dataList();   // list<array<string, mixed>>
```

Every ID that goes into a URL path is checked first. An empty ID, `.`, `..` or an ID with a `/` throws an `InvalidPathSegmentException` before a request is sent.

## Modules

### Customers

Create, read, update and delete customers, and manage their devices.

<!-- module:customers -->

#### createCustomer()

Creates a customer and returns it as a `Customer`. The API requires the first name, last name and phone number, and a customer ID or an email.

```php
use Bunce\Laravel\DataTransferObjects\Customers\CreateCustomerData;
use Bunce\Laravel\Facades\Bunce;

$customer = Bunce::createCustomer(new CreateCustomerData(
    firstName: 'Ada',
    lastName: 'Lovelace',
    phoneNo: '+2348012345678',
    email: 'ada@example.com',
));

$customer->customerId;
```

#### bulkCreateCustomers()

Creates several customers in one request and returns a `list` of `Customer`. Pass a collection of `CreateCustomerData`.

```php
use Bunce\Laravel\DataTransferObjects\Customers\CreateCustomerData;
use Bunce\Laravel\Facades\Bunce;
use Illuminate\Support\Collection;

$customers = Bunce::bulkCreateCustomers(new Collection([
    new CreateCustomerData(firstName: 'Ada', lastName: 'Lovelace', phoneNo: '+2348012345678', customerId: 'cust_1'),
    new CreateCustomerData(firstName: 'Alan', lastName: 'Turing', phoneNo: '+2348087654321', email: 'alan@example.com'),
]));
```

#### getCustomers()

Lists customers one page at a time and returns a `CursorPage` of `Customer`. All the filters are optional. `customerIds` and `emails` take a list, and the SDK sends them comma separated.

```php
use Bunce\Laravel\DataTransferObjects\Customers\GetCustomersData;
use Bunce\Laravel\Facades\Bunce;

$page = Bunce::getCustomers(new GetCustomersData(perPage: 50, emails: ['ada@example.com']));

foreach ($page as $customer) {
    $customer->customerId;
}

if ($page->hasNextPage) {
    $next = Bunce::getCustomers(new GetCustomersData(cursor: $page->nextCursor));
}
```

#### getCustomer()

Gets one customer by its customer ID and returns a `Customer`. It throws a `BunceNotFoundException` when there is no such customer.

```php
use Bunce\Laravel\Facades\Bunce;

$customer = Bunce::getCustomer('cust_1');

$customer->email;
$customer->devices; // list<Device>
```

#### updateCustomer()

Updates a customer by its customer ID. Every field of `UpdateCustomerData` is optional, and the fields you leave out stay unchanged. It returns `true` when the API confirms the update.

```php
use Bunce\Laravel\DataTransferObjects\Customers\UpdateCustomerData;
use Bunce\Laravel\Facades\Bunce;

Bunce::updateCustomer('cust_1', new UpdateCustomerData(
    firstName: 'Ada',
    phoneNo: '+2348012345678',
));
```

#### bulkUpdateCustomers()

Updates several customers in one request and returns a `list` of `Customer`. Pass a collection of `BulkUpdateCustomerData`; each item names its customer by customer ID.

```php
use Bunce\Laravel\DataTransferObjects\Customers\BulkUpdateCustomerData;
use Bunce\Laravel\Facades\Bunce;
use Illuminate\Support\Collection;

$customers = Bunce::bulkUpdateCustomers(new Collection([
    new BulkUpdateCustomerData(customerId: 'cust_1', firstName: 'Ada'),
    new BulkUpdateCustomerData(customerId: 'cust_2', email: 'alan@example.com'),
]));
```

#### createCustomerDevices()

Adds devices (push tokens) to a customer and returns a `list` of `Device`. Pass a collection of `DeviceData`; the device type is a `DeviceType` case or a string.

```php
use Bunce\Laravel\DataTransferObjects\Customers\DeviceData;
use Bunce\Laravel\Enums\DeviceType;
use Bunce\Laravel\Facades\Bunce;
use Illuminate\Support\Collection;

$devices = Bunce::createCustomerDevices('cust_1', new Collection([
    new DeviceData(DeviceType::IOS, 'apns-token'),
    new DeviceData(DeviceType::ANDROID, 'fcm-token'),
]));
```

#### getCustomerDevices()

Lists the devices (push tokens) of a customer and returns a `list` of `Device`. It throws a `BunceNotFoundException` when there is no such customer.

```php
use Bunce\Laravel\Facades\Bunce;

foreach (Bunce::getCustomerDevices('cust_1') as $device) {
    $device->deviceType;
    $device->token;
}
```

#### updateCustomerDevice()

Changes the type or the token of one device of a customer and returns the `Device`. The current device token says which device to change.

```php
use Bunce\Laravel\DataTransferObjects\Customers\UpdateDeviceData;
use Bunce\Laravel\Enums\DeviceType;
use Bunce\Laravel\Facades\Bunce;

$device = Bunce::updateCustomerDevice('cust_1', new UpdateDeviceData(
    currentDeviceToken: 'old-token',
    deviceType: DeviceType::ANDROID,
    deviceToken: 'new-token',
));
```

### Events

Trigger events for your customers.

<!-- module:events -->

#### createEvent()

```php
use Bunce\Laravel\DataTransferObjects\Events\CreateEventData;
use Bunce\Laravel\DataTransferObjects\Events\EventParameterData;
use Bunce\Laravel\Enums\EventParameterType;
use Bunce\Laravel\Facades\Bunce;

$event = Bunce::createEvent(new CreateEventData(
    name: 'Successful Purchase',
    description: 'Triggered when a customer pays',
    parameters: [
        new EventParameterData('amount', EventParameterType::NUMERIC, required: true),
        new EventParameterData('purchased_at', EventParameterType::TIMESTAMP, required: false),
    ],
));

$event->id; // string
```

#### getEvents()

```php
use Bunce\Laravel\Facades\Bunce;

$page = Bunce::getEvents(perPage: 20);

foreach ($page as $event) {
    $event->name; // string
}

if ($page->hasNextPage) {
    $next = Bunce::getEvents(perPage: 20, cursor: $page->nextCursor);
}
```

#### getEvent()

```php
use Bunce\Laravel\Facades\Bunce;

$event = Bunce::getEvent('9bb6212d-42f4-446d-8a9c-0436d276ec04');

foreach ($event->parameters as $parameter) {
    $parameter->name; // string
}
```

#### triggerEvent()

```php
use Bunce\Laravel\DataTransferObjects\Customers\CustomerData;
use Bunce\Laravel\DataTransferObjects\Events\TriggerEventData;
use Bunce\Laravel\Facades\Bunce;

$triggered = Bunce::triggerEvent(new TriggerEventData(
    eventId: '9bb6215c-e2b1-4e51-abff-3a96ca185088',
    customer: new CustomerData(customerId: '7745648734', email: 'johndoe@example.com'),
    parameters: [
        'amount' => 20,
        'date_purchased' => '2012-09-03T14:30:00Z', // timestamps are UTC, YYYY-MM-DDTHH:MM:SSZ
    ],
)); // bool
```

Pass `email` instead of `customer` to trigger the event for an email address. The event parameters go in `parameters`.

#### deleteEvent()

```php
use Bunce\Laravel\Facades\Bunce;

$deleted = Bunce::deleteEvent('9bb6212d-42f4-446d-8a9c-0436d276ec04'); // bool
```

#### EventParameterType

The type of an event parameter, for `EventParameterData`. When you trigger the event, the value of a timestamp parameter must be `YYYY-MM-DDTHH:MM:SSZ` (UTC), or the API skips it.

```php
use Bunce\Laravel\Enums\EventParameterType;

EventParameterType::TEXT;      // 'text'
EventParameterType::NUMERIC;   // 'numeric'
EventParameterType::TIMESTAMP; // 'timestamp'
```

`EventParameterData` also accepts a plain string for a type the enum does not list.

### Messaging

Send transactional messages and manage templates.

<!-- module:messaging -->

#### createTemplate()

Creates a message template and returns the `Template`. The channel is a `TemplateChannel` case or the string `email` or `sms`.

```php
use Bunce\Laravel\DataTransferObjects\Messaging\CreateTemplateData;
use Bunce\Laravel\Enums\TemplateChannel;
use Bunce\Laravel\Facades\Bunce;

$template = Bunce::createTemplate(new CreateTemplateData(
    subject: 'Mobile Verification Code',
    message: 'Your verification code is {{code}}',
    channel: TemplateChannel::SMS,
));

$template->id;
$template->channel; // TemplateChannel::SMS
```

#### getTemplates()

Returns one page of templates as a `CursorPage` of `Template` objects. Pass `perPage` and `cursor` to move through the pages.

```php
use Bunce\Laravel\Facades\Bunce;

$page = Bunce::getTemplates(perPage: 20);

foreach ($page as $template) {
    $template->subject;
}

if ($page->hasNextPage) {
    $next = Bunce::getTemplates(perPage: 20, cursor: $page->nextCursor);
}
```

#### getTemplate()

Returns one `Template` by its ID. An unknown ID throws a `BunceNotFoundException`.

```php
use Bunce\Laravel\Facades\Bunce;

$template = Bunce::getTemplate('01jkbxtnaf8z5e1k39444m3m6a');

$template->subject;
$template->message;
```

#### sendEmail()

Sends a transactional email and returns `true` when the API confirms it. Give at least one of `text`, `html`, `templateId` and `emailTemplateId`, or `SendEmailData` throws an `InvalidArgumentException`. `emailTemplateId` is the ID of an email template and replaces `templateId`, `html` and `text`. Empty `variables` are sent as `{}`.

```php
use Bunce\Laravel\DataTransferObjects\Customers\CustomerData;
use Bunce\Laravel\DataTransferObjects\Messaging\SendEmailData;
use Bunce\Laravel\Facades\Bunce;

$sent = Bunce::sendEmail(new SendEmailData(
    senderEmail: 'hello@example.com',
    senderName: 'Example',
    email: 'ada@example.com',
    messageType: 'otp',
    subject: 'Reset Password OTP',
    text: 'Your OTP is {{otp}}',
    variables: ['otp' => '0000'],
    customer: new CustomerData(email: 'ada@example.com', firstName: 'Ada'),
));
```

#### sendSms()

Sends a transactional SMS and returns `true` when the API confirms it. Identify the recipient with `email`, `customerId` or `customer`. `phoneNo` is required when the customer has no saved phone number, and it must be in international format. Empty `variables` are sent as `{}`.

```php
use Bunce\Laravel\DataTransferObjects\Messaging\SendSmsData;
use Bunce\Laravel\Facades\Bunce;

$sent = Bunce::sendSms(new SendSmsData(
    senderId: 'Example',
    subject: 'Reset Password OTP',
    message: 'Your OTP is {{otp}}',
    email: 'ada@example.com',
    phoneNo: '+2348012345678',
    variables: ['otp' => '0000'],
));
```

#### sendPushNotification()

Sends a transactional push notification and returns `true` when the API confirms it. Identify the recipient with `email`, `customerId` or `customer`. `deviceToken` and `deviceType` are required when the customer does not exist yet or has no device. The provider is `PushProvider::FIREBASE` unless you pass another one.

```php
use Bunce\Laravel\DataTransferObjects\Messaging\SendPushNotificationData;
use Bunce\Laravel\Enums\DeviceType;
use Bunce\Laravel\Facades\Bunce;

$sent = Bunce::sendPushNotification(new SendPushNotificationData(
    title: 'Another Event',
    message: 'Push notification from API',
    customerId: 'cus_1',
    deviceToken: 'device-token',
    deviceType: DeviceType::ANDROID,
));
```

#### sendWhatsapp()

Sends a transactional WhatsApp message from a WhatsApp template and returns `true` when the API confirms it. `phoneNo` is required when the customer has no saved phone number, and it must be in international format. For an authentication template, pass the OTP code as `message`. Empty `variables` are sent as `{}`.

```php
use Bunce\Laravel\DataTransferObjects\Messaging\SendWhatsappData;
use Bunce\Laravel\Facades\Bunce;

$sent = Bunce::sendWhatsapp(new SendWhatsappData(
    whatsappTemplateId: 'wa_tpl_1',
    phoneNo: '+2348012345678',
    variables: ['name' => 'Ada'],
));
```

#### getMessages()

Returns one page of transactional messages as a `CursorPage` of `Message` objects. Each message has its `MessageChannel` and its delivery counts (`totalSent`, `totalDelivered`, `totalFailed`, `totalComplained`, `totalBounced`).

```php
use Bunce\Laravel\Facades\Bunce;

$page = Bunce::getMessages(perPage: 20);

foreach ($page as $message) {
    $message->channel;
    $message->totalDelivered;
}

if ($page->hasNextPage) {
    $next = Bunce::getMessages(perPage: 20, cursor: $page->nextCursor);
}
```

#### getMessage()

Returns one transactional `Message` by its ID. An unknown ID throws a `BunceNotFoundException`.

```php
use Bunce\Laravel\Facades\Bunce;

$message = Bunce::getMessage('9c030d4e-b773-4492-8321-aa247abfdc0b');

$message->channel;
$message->totalDelivered;
```

#### TemplateChannel

The channel of a template, for `CreateTemplateData`. A `Template` returned by the API carries a `TemplateChannel` case, or the raw string when the API sends a channel this package does not list.

| Case    | Value   |
| ------- | ------- |
| `EMAIL` | `email` |
| `SMS`   | `sms`   |

#### MessageChannel

The channel of a transactional `Message`. A message carries a `MessageChannel` case, or the raw string when the API sends a channel this package does not list.

| Case                | Value               |
| ------------------- | ------------------- |
| `EMAIL`             | `email`             |
| `SMS`               | `sms`               |
| `PUSH_NOTIFICATION` | `push-notification` |
| `WHATSAPP`          | `whatsapp`          |

#### PushProvider

The provider that sends a push notification, for `SendPushNotificationData`. It defaults to `FIREBASE`.

| Case       | Value      |
| ---------- | ---------- |
| `FIREBASE` | `firebase` |

### Segments

List segments and manage the customers in them.

<!-- module:segments -->

#### createSegment()

Creates a segment and returns it as a `Segment`. Set `addAllCustomers` to put every customer in the new segment.

```php
use Bunce\Laravel\DataTransferObjects\Segments\CreateSegmentData;
use Bunce\Laravel\Facades\Bunce;

$segment = Bunce::createSegment(new CreateSegmentData(
    name: 'VIP customers',
    description: 'Customers with more than ten orders',
    addAllCustomers: false,
));

$segment->id;
$segment->type; // SegmentType::AUTOMATIC or SegmentType::MANUAL
```

#### getSegments()

Lists segments. The list is page-based: pass `page` and `perPage` to choose a page, or nothing for the API defaults (page 1, 20 per page). It returns a plain `list<Segment>` with no cursor.

```php
use Bunce\Laravel\Facades\Bunce;

$segments = Bunce::getSegments(page: 1, perPage: 20);

foreach ($segments as $segment) {
    echo $segment->name;
}
```

#### getSegment()

Gets one segment by its ID. A segment that does not exist throws a `BunceNotFoundException`.

```php
use Bunce\Laravel\Facades\Bunce;

$segment = Bunce::getSegment('9da67caa-b803-4691-a2b6-bdcd58008aaf');

$segment->customersCount; // ?int, only set when you get one segment
```

#### updateSegment()

Updates the name or the description of a segment and returns the updated `Segment`. A field you leave out stays unchanged.

```php
use Bunce\Laravel\DataTransferObjects\Segments\UpdateSegmentData;
use Bunce\Laravel\Facades\Bunce;

$segment = Bunce::updateSegment(
    '9da67caa-b803-4691-a2b6-bdcd58008aaf',
    new UpdateSegmentData(name: 'Loyal customers'),
);
```

#### addSegmentCustomers()

Adds customers to a segment from a collection of `CustomerData`. A customer that does not exist yet is created, and one that exists (same `customerId` or `email`) is updated. It returns `true` when the API accepts the request.

```php
use Bunce\Laravel\DataTransferObjects\Customers\CustomerData;
use Bunce\Laravel\Facades\Bunce;

Bunce::addSegmentCustomers('9da67caa-b803-4691-a2b6-bdcd58008aaf', collect([
    new CustomerData(email: 'abdul@example.com', firstName: 'Abdul'),
    new CustomerData(customerId: '8998223462384236'),
]));
```

#### addAllSegmentCustomers()

Adds every customer to a segment. The request body is an empty JSON object (`{}`). It returns `true` when the API accepts the request.

```php
use Bunce\Laravel\Facades\Bunce;

Bunce::addAllSegmentCustomers('9da67caa-b803-4691-a2b6-bdcd58008aaf');
```

#### removeSegmentCustomers()

Removes customers from a segment. Pass the customer IDs or emails as a list of strings. The request is a `DELETE` with a JSON body. It returns `true` when the API accepts the request.

```php
use Bunce\Laravel\Facades\Bunce;

Bunce::removeSegmentCustomers('9da67caa-b803-4691-a2b6-bdcd58008aaf', ['979832rh2', 'ada@example.com']);
```

#### SegmentType

The `type` of a `Segment` is a `Bunce\Laravel\Enums\SegmentType`.

| Case | Value |
| --- | --- |
| `SegmentType::AUTOMATIC` | `automatic` |
| `SegmentType::MANUAL` | `manual` |

A type this SDK does not know yet stays a plain string on `$segment->type`, so compare with `SegmentType::MANUAL === $segment->type`.

### Attributes

Manage customer attributes.

<!-- module:attributes -->

#### createAttribute()

Creates an attribute and returns it as an `Attribute`. The data type is an `AttributeDataType` case or its string value.

```php
use Bunce\Laravel\DataTransferObjects\Attributes\CreateAttributeData;
use Bunce\Laravel\Enums\AttributeDataType;
use Bunce\Laravel\Facades\Bunce;

$attribute = Bunce::createAttribute(new CreateAttributeData(
    name: 'Date of Birth',
    dataType: AttributeDataType::TIMESTAMP,
));

$attribute->id;       // ?string
$attribute->name;     // ?string
$attribute->dataType; // AttributeDataType|string|null
```

#### getAttributes()

Gets one page of attributes as a `CursorPage` of `Attribute`. Pass the `nextCursor` of a page to read the next one.

```php
use Bunce\Laravel\Facades\Bunce;

$page = Bunce::getAttributes(perPage: 20);

foreach ($page as $attribute) {
    echo $attribute->name;
}

if ($page->hasNextPage) {
    $next = Bunce::getAttributes(perPage: 20, cursor: $page->nextCursor);
}
```

#### updateAttribute()

Updates the name or the data type of an attribute and returns it as an `Attribute`. Fields you leave out stay as they are.

```php
use Bunce\Laravel\DataTransferObjects\Attributes\UpdateAttributeData;
use Bunce\Laravel\Facades\Bunce;

$attribute = Bunce::updateAttribute('attribute-id', new UpdateAttributeData(name: 'Birthday'));
```

#### deleteAttribute()

Deletes an attribute. It returns `true` when the API confirms the delete.

```php
use Bunce\Laravel\Facades\Bunce;

$deleted = Bunce::deleteAttribute('attribute-id');
```

#### setCustomerAttributeValues()

Sets attribute values for customers in one request and returns a `BulkResult`. Pass a `Collection` of `CustomerAttributeValueData`. Identify each customer in exactly one way: `customerId`, `customerEmail` or a `customer` (`CustomerData`). Any other combination throws an `InvalidArgumentException` when you build the row.

A row the API rejects does not throw. It comes back in `$result->errors`, so check `hasErrors()`.

The value of a `timestamp` attribute must be written as `YYYY-MM-DDTHH:MM:SSZ` in UTC, for example `1990-05-17T00:00:00Z`. Bunce skips a timestamp in any other format.

```php
use Bunce\Laravel\DataTransferObjects\Attributes\CustomerAttributeValueData;
use Bunce\Laravel\Facades\Bunce;
use Illuminate\Support\Collection;

$result = Bunce::setCustomerAttributeValues(new Collection([
    new CustomerAttributeValueData(id: 'attribute-id', value: 'Gold', customerEmail: 'ada@example.test'),
    new CustomerAttributeValueData(id: 'birthday-attribute-id', value: '1990-05-17T00:00:00Z', customerId: 'cus_2'),
]));

$result->saved;        // list<array<string, mixed>>
$result->errors;       // array<int|string, string>, keyed by the position of the row
$result->hasErrors();  // bool
```

#### AttributeDataType

The data type of an attribute. `CreateAttributeData` and `UpdateAttributeData` accept a case or its string value, and `Attribute::$dataType` holds a case. A type the enum does not know stays a string.

| Case        | Value       | Holds                                                    |
| ----------- | ----------- | -------------------------------------------------------- |
| `TEXT`      | `text`      | Free text                                                |
| `TIMESTAMP` | `timestamp` | A date and time, written as `YYYY-MM-DDTHH:MM:SSZ` in UTC |
| `NUMERIC`   | `numeric`   | A number                                                 |

```php
use Bunce\Laravel\Enums\AttributeDataType;

AttributeDataType::TIMESTAMP->value; // 'timestamp'
```

### Broadcasts

Create and manage broadcasts.

<!-- module:broadcasts -->

#### sendBroadcastEmail()

Sends an email broadcast and returns `true` when the API reports success. Send to every customer with `allCustomers`, or pass `recipients`. Set the schedule type to `ScheduleType::SEND_LATER` and give a `scheduleDate` (with a `timezone`, UTC by default) to send later.

```php
use Bunce\Laravel\DataTransferObjects\Broadcasts\BroadcastData;
use Bunce\Laravel\DataTransferObjects\Broadcasts\BroadcastEmailData;
use Bunce\Laravel\Enums\ScheduleType;
use Bunce\Laravel\Facades\Bunce;

$sent = Bunce::sendBroadcastEmail(new BroadcastEmailData(
    broadcast: new BroadcastData(
        subject: 'Spring sale',
        message: '<p>Everything is 20% off.</p>',
        scheduleType: ScheduleType::SEND_NOW,
        allCustomers: true,
    ),
    senderEmail: 'news@example.com',
    senderName: 'Bunce News',
    messageType: 'notification',
));
```

#### sendBroadcastSms()

Sends an SMS broadcast and returns `true` when the API reports success. `trackLinks` and `includeUnsubscribeLink` are required by the API.

```php
use Bunce\Laravel\DataTransferObjects\Broadcasts\BroadcastData;
use Bunce\Laravel\DataTransferObjects\Broadcasts\BroadcastRecipientsData;
use Bunce\Laravel\DataTransferObjects\Broadcasts\BroadcastSmsData;
use Bunce\Laravel\Enums\RecipientType;
use Bunce\Laravel\Enums\ScheduleType;
use Bunce\Laravel\Facades\Bunce;

$sent = Bunce::sendBroadcastSms(new BroadcastSmsData(
    broadcast: new BroadcastData(
        subject: 'Delivery update',
        message: 'Your order ships today.',
        scheduleType: ScheduleType::SEND_NOW,
        recipients: new BroadcastRecipientsData(RecipientType::SEGMENT, segments: ['segment-id']),
    ),
    trackLinks: true,
    includeUnsubscribeLink: false,
));
```

#### sendBroadcastPushNotification()

Sends a push notification broadcast and returns `true` when the API reports success.

```php
use Bunce\Laravel\DataTransferObjects\Broadcasts\BroadcastData;
use Bunce\Laravel\DataTransferObjects\Broadcasts\BroadcastPushNotificationData;
use Bunce\Laravel\Enums\ScheduleType;
use Bunce\Laravel\Facades\Bunce;

$sent = Bunce::sendBroadcastPushNotification(new BroadcastPushNotificationData(
    new BroadcastData(
        subject: 'New feature',
        message: 'Open the app to try it.',
        scheduleType: ScheduleType::SEND_LATER,
        allCustomers: true,
        scheduleDate: '2026-12-12 09:00:00',
        timezone: 'Africa/Lagos',
    ),
));
```

#### sendBroadcastWhatsapp()

Sends a WhatsApp broadcast and returns `true` when the API reports success. `whatsappTemplateId` is required by the API.

```php
use Bunce\Laravel\DataTransferObjects\Broadcasts\BroadcastData;
use Bunce\Laravel\DataTransferObjects\Broadcasts\BroadcastRecipientsData;
use Bunce\Laravel\DataTransferObjects\Broadcasts\BroadcastWhatsappData;
use Bunce\Laravel\DataTransferObjects\Customers\CustomerData;
use Bunce\Laravel\Enums\RecipientType;
use Bunce\Laravel\Enums\ScheduleType;
use Bunce\Laravel\Facades\Bunce;

$sent = Bunce::sendBroadcastWhatsapp(new BroadcastWhatsappData(
    broadcast: new BroadcastData(
        subject: 'Order update',
        message: 'Your order is on its way.',
        scheduleType: ScheduleType::SEND_NOW,
        recipients: new BroadcastRecipientsData(RecipientType::CUSTOMER, [
            new CustomerData(customerId: 'customer-1', phoneNo: '+2348012345678'),
        ]),
    ),
    whatsappTemplateId: '77384334',
));
```

#### getBroadcasts()

Lists broadcasts and returns a `CursorPage` of `Broadcast` resources. Pass `perPage` and `cursor` to move through the pages. The list leaves `links` empty; `getBroadcast()` returns them.

```php
use Bunce\Laravel\Facades\Bunce;

$page = Bunce::getBroadcasts(perPage: 20);

foreach ($page as $broadcast) {
    $broadcast->id;
    $broadcast->channel; // BroadcastChannel::EMAIL, ...
    $broadcast->totalSent;
}

if ($page->hasNextPage) {
    $next = Bunce::getBroadcasts(cursor: $page->nextCursor);
}
```

#### getBroadcast()

Gets one broadcast as a `Broadcast`, with its `links` and click counts. An SMS broadcast also returns its `trackLinks` and `includeUnsubscribeLink` settings; they are `null` on the other channels. An unknown ID throws a `BunceNotFoundException`.

```php
use Bunce\Laravel\Facades\Bunce;

$broadcast = Bunce::getBroadcast('9c030d4e-b773-4492-8321-aa247abfdc0b');

foreach ($broadcast->links as $link) {
    $link->url;
    $link->clicks;
}
```

#### getBroadcastLogs()

Gets the delivery and engagement logs of your broadcasts, newest first, as a `CursorPage` of `BroadcastLog` resources. The API keeps logs for the last 3 months. Every filter of `GetBroadcastLogsData` is optional and they combine with AND. A log's `broadcast` and `customer` are `null` when the record can no longer be resolved.

```php
use Bunce\Laravel\DataTransferObjects\Broadcasts\GetBroadcastLogsData;
use Bunce\Laravel\Enums\BroadcastChannel;
use Bunce\Laravel\Enums\BroadcastLogStatus;
use Bunce\Laravel\Facades\Bunce;

$page = Bunce::getBroadcastLogs(new GetBroadcastLogsData(
    statuses: [BroadcastLogStatus::OPENED, BroadcastLogStatus::CLICKED],
    channel: BroadcastChannel::EMAIL,
    from: '2026-12-01',
    to: '2026-12-07',
    perPage: 50,
));

foreach ($page as $log) {
    $log->status;
    $log->actionAt;
    $log->customer?->email;
}
```

#### ScheduleType

`Bunce\Laravel\Enums\ScheduleType` sets when a broadcast goes out: `SEND_NOW` (`send-now`) or `SEND_LATER` (`send-later`). `SEND_LATER` needs a `scheduleDate` on `BroadcastData`.

#### RecipientType

`Bunce\Laravel\Enums\RecipientType` sets who a `BroadcastRecipientsData` targets: `CUSTOMER` (`customer`, with `customers`) or `SEGMENT` (`segment`, with `segments` IDs).

#### BroadcastChannel

`Bunce\Laravel\Enums\BroadcastChannel` names the channel of a broadcast: `EMAIL` (`email`), `SMS` (`sms`), `WHATSAPP` (`whatsapp`) or `PUSH_NOTIFICATION` (`push_notification`). `Broadcast::$channel` is a `BroadcastChannel`, or a string when the API returns a channel this package does not know. You can filter the logs with it.

#### BroadcastLogStatus

`Bunce\Laravel\Enums\BroadcastLogStatus` is the type of a log event: `SENT`, `DELIVERED`, `OPENED`, `CLICKED`, `BOUNCED`, `FAILED`, `COMPLAINED` or `UNSUBSCRIBED` (the lowercase values of the API). `BroadcastLog::$status` is a `BroadcastLogStatus`, or a string for a status this package does not know. You can filter the logs with a list of them.

## Things to know

- **One unique customer identifier per company.** A company identifies its customers by one field, either `email` or `customer_id`, and sets it on the Settings page in Bunce. Bunce allows only one unique identifier at a time, so use the same field for every customer.
- **Customer objects create or update the customer.** When you pass a `CustomerData` in the recipients of a broadcast (`sendBroadcastEmail()`, `sendBroadcastSms()`, `sendBroadcastPushNotification()`, `sendBroadcastWhatsapp()`) or to `addSegmentCustomers()`, Bunce creates the customer, or updates it when a customer with the same `email` or `customerId` exists. The API documents this for those calls only.
- **Timestamps are `YYYY-MM-DDTHH:MM:SSZ` in UTC.** This applies to the value of a `timestamp` event parameter in `triggerEvent()` and to the value of a `timestamp` attribute in `setCustomerAttributeValues()`, for example `2012-09-03T14:30:00Z`. Bunce skips a timestamp in any other format.
- **Phone numbers use the international format.** Write `phone_no` the way the examples do, for example `+2348012345678`. The API documents this for `sendSms()` and `sendWhatsapp()`; use it for every phone number you send.
- **Sends use your plan quota or wallet balance.** Triggering an event and sending a message use the quota of your plan or your wallet balance. When either is too low, the send fails. Top up the wallet or upgrade the plan in the Bunce dashboard.
- **A bulk call can succeed in part.** When some customers of `bulkCreateCustomers()` fail, Bunce saves the others and answers with 422, so the call throws a `BunceValidationException`. Read `getErrors()` for the failures. `setCustomerAttributeValues()` does not throw for a rejected row: it returns a `BulkResult`, so check `hasErrors()` and read `$result->errors`.
- **Saloon 4 is required.** The package needs `saloonphp/saloon` `^4.0`. Saloon 3 is blocked by the security advisories CVE-2026-33942, CVE-2026-33182 and CVE-2026-33183, so Composer does not install it.
- **Laravel 10 and 11 are past security support.** Composer blocks every release of them through security advisories, so installing the package there needs `composer config audit.block-insecure false`. Upgrade to Laravel 12 or 13 when you can.

## Coming from bunce-php or @bunce/node

The [bunce-php](https://github.com/trybunce/bunce-php) and [@bunce/node](https://github.com/trybunce/bunce-node) SDKs call the same API. This table shows the call of each SDK next to the `Bunce` facade call of this package. A dash means the SDK has no such call.

| Node (`bunce.<module>.<method>()`) | PHP SDK (`$bunce-><Module>-><method>()`) | Laravel facade |
| ---------------------------------- | ---------------------------------------- | -------------- |
| `customers.create()`               | `Customers->create()`                    | `Bunce::createCustomer()` |
| `customers.bulkCreate()`           | `Customers->bulkCreate()`                | `Bunce::bulkCreateCustomers()` |
| `customers.list()`                 | `Customers->list()`                      | `Bunce::getCustomers()` |
| `customers.get()`                  | `Customers->get()`                       | `Bunce::getCustomer()` |
| `customers.update()`               | `Customers->update()`                    | `Bunce::updateCustomer()` |
| `customers.bulkUpdate()`           | `Customers->bulkUpdate()`                | `Bunce::bulkUpdateCustomers()` |
| `customers.createDevices()`        | `Customers->createDevices()`             | `Bunce::createCustomerDevices()` |
| `customers.getDevices()`           | `Customers->getDevices()`                | `Bunce::getCustomerDevices()` |
| `customers.updateDevice()`         | `Customers->updateDevice()`              | `Bunce::updateCustomerDevice()` |
| `events.create()`                  | `Events->create()`                       | `Bunce::createEvent()` |
| `events.list()`                    | `Events->list()`                         | `Bunce::getEvents()` |
| `events.get()`                     | `Events->get()`                          | `Bunce::getEvent()` |
| `events.trigger()`                 | `Events->trigger()`                      | `Bunce::triggerEvent()` |
| `events.delete()`                  | `Events->delete()`                       | `Bunce::deleteEvent()` |
| `messaging.createTemplate()`       | `Messaging->createTemplate()`            | `Bunce::createTemplate()` |
| `messaging.listTemplates()`        | `Messaging->listTemplates()`             | `Bunce::getTemplates()` |
| `messaging.getTemplate()`          | `Messaging->getTemplate()`               | `Bunce::getTemplate()` |
| `messaging.sendEmail()`            | `Messaging->sendEmail()`                 | `Bunce::sendEmail()` |
| `messaging.sendSms()`              | `Messaging->sendSms()`                   | `Bunce::sendSms()` |
| `messaging.sendPushNotification()` | `Messaging->sendPushNotification()`      | `Bunce::sendPushNotification()` |
| `messaging.sendWhatsapp()`         | `Messaging->sendWhatsapp()`              | `Bunce::sendWhatsapp()` |
| `messaging.list()`                 | `Messaging->list()`                      | `Bunce::getMessages()` |
| `messaging.get()`                  | `Messaging->get()`                       | `Bunce::getMessage()` |
| `segments.create()`                | `Segments->create()`                     | `Bunce::createSegment()` |
| `segments.list()`                  | `Segments->list()`                       | `Bunce::getSegments()` |
| `segments.get()`                   | `Segments->get()`                        | `Bunce::getSegment()` |
| `segments.update()`                | `Segments->update()`                     | `Bunce::updateSegment()` |
| `segments.addCustomers()`          | `Segments->addCustomers()`               | `Bunce::addSegmentCustomers()` |
| `segments.addAllCustomers()`       | `Segments->addAllCustomers()`            | `Bunce::addAllSegmentCustomers()` |
| `segments.removeCustomers()`       | `Segments->removeCustomers()`            | `Bunce::removeSegmentCustomers()` |
| -                                  | `Attributes->create()`                   | `Bunce::createAttribute()` |
| -                                  | `Attributes->list()`                     | `Bunce::getAttributes()` |
| -                                  | `Attributes->update()`                   | `Bunce::updateAttribute()` |
| -                                  | `Attributes->delete()`                   | `Bunce::deleteAttribute()` |
| -                                  | `Attributes->setCustomerValues()`        | `Bunce::setCustomerAttributeValues()` |
| -                                  | `Broadcasts->sendEmail()`                | `Bunce::sendBroadcastEmail()` |
| -                                  | `Broadcasts->sendSms()`                  | `Bunce::sendBroadcastSms()` |
| -                                  | `Broadcasts->sendPushNotification()`     | `Bunce::sendBroadcastPushNotification()` |
| -                                  | `Broadcasts->sendWhatsapp()`             | `Bunce::sendBroadcastWhatsapp()` |
| -                                  | `Broadcasts->list()`                     | `Bunce::getBroadcasts()` |
| -                                  | `Broadcasts->get()`                      | `Bunce::getBroadcast()` |
| -                                  | `Broadcasts->listLogs()`                 | `Bunce::getBroadcastLogs()` |

Three things differ from the other SDKs:

- The facade methods return typed resources (`Customer`, `Segment`, a `CursorPage` of `Template`, and so on), `bool` or a `BulkResult`. They do not return raw arrays or raw responses, and the input is a `*Data` object, not an array. Send a request class through `Bunce::send()` when you need the full `BunceApiResponse`.
- The Node SDK reads and lists templates from `/transactions/templates`, which does not exist. The template routes are `/messaging/transactional/templates` and `/messaging/transactional/templates/{id}`, and this package and the PHP SDK use them.
- The PHP SDK also parses webhook payloads. This package does not cover webhooks.

## Testing your code

The package sends every request through Saloon, so you fake the API with a Saloon `MockClient`. A global mock client applies to the connector behind the `Bunce` facade, so you do not need to swap anything in the container. Key it by the request classes of this package (`Bunce\Laravel\Requests\<Module>\<VerbNoun>`) and give each one a `MockResponse` with the JSON body Bunce sends. Call `Config::preventStrayRequests()` once in your test setup (in `tests/Pest.php`, for example) so a call without a mock fails instead of reaching the network.

```php
use Bunce\Laravel\Facades\Bunce;
use Bunce\Laravel\Requests\Customers\GetCustomer;
use Saloon\Config;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;

Config::preventStrayRequests();

it('reads a customer', function (): void {
    MockClient::global([
        GetCustomer::class => MockResponse::make([
            'success' => true,
            'message' => 'Customer fetched successfully.',
            'data' => ['customer_id' => 'cust_1', 'first_name' => 'Ada', 'email' => 'ada@example.com'],
        ]),
    ]);

    expect(Bunce::getCustomer('cust_1')->email)->toBe('ada@example.com');
});
```

Pass a status code as the second argument of `MockResponse::make()` to test an error, for example `422` to get a `BunceValidationException`. Call `MockClient::destroyGlobal()` before each test, so one test's mocks do not leak into the next.

## Contributing

Contributions are welcome. Read the [contributing guide](CONTRIBUTING.md) first.

## License

The MIT License (MIT). See the [LICENSE](LICENSE) file for details.
