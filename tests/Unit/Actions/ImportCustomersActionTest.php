<?php

declare(strict_types=1);

use Bunce\Laravel\Actions\ImportCustomersAction;
use Bunce\Laravel\BunceConnector;
use Bunce\Laravel\Requests\Customers\BulkCreateCustomers;
use Bunce\Laravel\Tests\Support\ImportableUser;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\Request;
use Saloon\Http\Response;

beforeEach(function (): void {
    ImportableUser::createTable();
});

/**
 * @return array<string, mixed>
 */
function bulkCreated(): array
{
    return ['success' => true, 'message' => 'Customers created successfully.', 'data' => []];
}

it('sends the rows of a model to the bulk create endpoint', function (): void {
    ImportableUser::seed([
        ['name' => 'Ada Lovelace', 'email' => 'ada@example.test', 'phone' => '+2348100000001'],
        ['name' => 'Alan Turing', 'email' => 'alan@example.test', 'phone' => '+2348100000002'],
    ]);
    $mockClient = MockClient::global([BulkCreateCustomers::class => MockResponse::make(bulkCreated())]);

    $result = (new ImportCustomersAction(new BunceConnector))->execute(ImportableUser::class);

    expect($result->imported)->toBe(2)
        ->and($result->failed)->toBe(0)
        ->and($result->skipped)->toBe(0);
    $mockClient->assertSentCount(1);
    $mockClient->assertSent(fn (Request $request, Response $response): bool => (string) $response->getPsrRequest()->getBody() === '{"customers":[{"email":"ada@example.test","first_name":"Ada","last_name":"Lovelace","phone_no":"+2348100000001"},{"email":"alan@example.test","first_name":"Alan","last_name":"Turing","phone_no":"+2348100000002"}]}');
});

it('skips a row without a phone number and says why', function (): void {
    ImportableUser::seed([
        ['name' => 'Ada Lovelace', 'email' => 'ada@example.test', 'phone' => '+2348100000001'],
        ['name' => 'Alan Turing', 'email' => 'alan@example.test', 'phone' => null],
        ['name' => 'Grace Hopper', 'email' => 'grace@example.test', 'phone' => '  '],
    ]);
    $mockClient = MockClient::global([BulkCreateCustomers::class => MockResponse::make(bulkCreated())]);

    $result = (new ImportCustomersAction(new BunceConnector))->execute(ImportableUser::class);

    expect($result->imported)->toBe(1)
        ->and($result->skipped)->toBe(2)
        ->and($result->skipReasons)->toBe(['Row 2: the phone number is empty.', 'Row 3: the phone number is empty.']);
    $mockClient->assertSent(fn (Request $request, Response $response): bool => str_contains((string) $response->getPsrRequest()->getBody(), 'ada@example.test') && ! str_contains((string) $response->getPsrRequest()->getBody(), 'alan@example.test'));
});

it('sends no request when every row is skipped', function (): void {
    ImportableUser::seed([['name' => 'Alan Turing', 'email' => 'alan@example.test', 'phone' => null]]);
    $mockClient = MockClient::global([]);

    $result = (new ImportCustomersAction(new BunceConnector))->execute(ImportableUser::class);

    expect($result->imported)->toBe(0)
        ->and($result->skipped)->toBe(1);
    $mockClient->assertNothingSent();
});

it('skips a row whose name is empty or has no last name', function (): void {
    ImportableUser::seed([
        ['name' => null, 'email' => 'a@example.test', 'phone' => '1'],
        ['name' => '   ', 'email' => 'b@example.test', 'phone' => '1'],
        ['name' => 'Cher', 'email' => 'c@example.test', 'phone' => '1'],
        ['name' => 'Ada Lovelace', 'email' => 'ada@example.test', 'phone' => '1'],
    ]);
    MockClient::global([BulkCreateCustomers::class => MockResponse::make(bulkCreated())]);

    $result = (new ImportCustomersAction(new BunceConnector))->execute(ImportableUser::class);

    expect($result->imported)->toBe(1)
        ->and($result->skipped)->toBe(3)
        ->and($result->skipReasons)->toBe([
            'Row 1: the name is empty.',
            'Row 2: the name is empty.',
            'Row 3: the name needs a first and a last name.',
        ]);
});

it('splits the name at the first run of white space', function (): void {
    ImportableUser::seed([
        ['name' => "  Ada   King  Lovelace\t", 'email' => 'ada@example.test', 'phone' => '1'],
    ]);
    $mockClient = MockClient::global([BulkCreateCustomers::class => MockResponse::make(bulkCreated())]);

    (new ImportCustomersAction(new BunceConnector))->execute(ImportableUser::class);

    $mockClient->assertSent(fn (Request $request, Response $response): bool => (string) $response->getPsrRequest()->getBody() === '{"customers":[{"email":"ada@example.test","first_name":"Ada","last_name":"King  Lovelace","phone_no":"1"}]}');
});

it('skips a row that has neither an email nor a customer id', function (): void {
    ImportableUser::seed([
        ['name' => 'Ada Lovelace', 'email' => null, 'phone' => '1'],
        ['name' => 'Alan Turing', 'email' => '', 'phone' => '1'],
    ]);
    $mockClient = MockClient::global([]);

    $result = (new ImportCustomersAction(new BunceConnector))->execute(ImportableUser::class);

    expect($result->skipped)->toBe(2)
        ->and($result->skipReasons)->toBe(['Row 1: the row has neither an email nor a customer ID.', 'Row 2: the row has neither an email nor a customer ID.']);
    $mockClient->assertNothingSent();
});

it('sends the id column as the customer id', function (): void {
    ImportableUser::seed([
        ['name' => 'Ada Lovelace', 'email' => 'ada@example.test', 'phone' => '1', 'external_id' => 'usr_1'],
        ['name' => 'Alan Turing', 'email' => null, 'phone' => '2', 'external_id' => 'usr_2'],
        ['name' => 'Grace Hopper', 'email' => null, 'phone' => '3', 'external_id' => null],
    ]);
    $mockClient = MockClient::global([BulkCreateCustomers::class => MockResponse::make(bulkCreated())]);

    $result = (new ImportCustomersAction(new BunceConnector))->execute(ImportableUser::class, idColumn: 'external_id');

    expect($result->imported)->toBe(2)
        ->and($result->skipped)->toBe(1);
    $mockClient->assertSent(fn (Request $request, Response $response): bool => (string) $response->getPsrRequest()->getBody() === '{"customers":[{"customer_id":"usr_1","email":"ada@example.test","first_name":"Ada","last_name":"Lovelace","phone_no":"1"},{"customer_id":"usr_2","first_name":"Alan","last_name":"Turing","phone_no":"2"}]}');
});

it('sends no customer id without an id column', function (): void {
    ImportableUser::seed([
        ['name' => 'Ada Lovelace', 'email' => 'ada@example.test', 'phone' => '1', 'external_id' => 'usr_1'],
    ]);
    $mockClient = MockClient::global([BulkCreateCustomers::class => MockResponse::make(bulkCreated())]);

    (new ImportCustomersAction(new BunceConnector))->execute(ImportableUser::class);

    $mockClient->assertSent(fn (Request $request, Response $response): bool => ! str_contains((string) $response->getPsrRequest()->getBody(), 'customer_id'));
});

it('sends one request per chunk of rows', function (): void {
    ImportableUser::seed(array_map(
        fn (int $number): array => ['name' => 'User '.$number, 'email' => 'user'.$number.'@example.test', 'phone' => (string) $number],
        range(1, 5),
    ));
    $mockClient = MockClient::global([BulkCreateCustomers::class => MockResponse::make(bulkCreated())]);

    $result = (new ImportCustomersAction(new BunceConnector))->execute(ImportableUser::class, chunkSize: 2);

    expect($result->imported)->toBe(5);
    $mockClient->assertSentCount(3);
    $sizes = array_map(
        function (Response $response): int {
            $body = json_decode((string) $response->getPsrRequest()->getBody(), true);

            return is_array($body) && is_array($body['customers'] ?? null) ? count($body['customers']) : -1;
        },
        $mockClient->getRecordedResponses(),
    );
    expect($sizes)->toBe([2, 2, 1]);
});

it('reads the columns it is told to read', function (): void {
    ImportableUser::seed([
        ['name' => 'ignored', 'email' => 'ignored', 'phone' => 'ignored', 'external_id' => 'ada@example.test'],
    ]);
    ImportableUser::query()->update(['name' => 'Ada Lovelace', 'phone' => '+2348100000001']);
    $mockClient = MockClient::global([BulkCreateCustomers::class => MockResponse::make(bulkCreated())]);

    (new ImportCustomersAction(new BunceConnector))->execute(ImportableUser::class, emailColumn: 'external_id');

    $mockClient->assertSent(fn (Request $request, Response $response): bool => (string) $response->getPsrRequest()->getBody() === '{"customers":[{"email":"ada@example.test","first_name":"Ada","last_name":"Lovelace","phone_no":"+2348100000001"}]}');
});

it('counts the errors of a rejected chunk as failed and goes on', function (): void {
    ImportableUser::seed(array_map(
        fn (int $number): array => ['name' => 'User '.$number, 'email' => 'user'.$number.'@example.test', 'phone' => (string) $number],
        range(1, 4),
    ));
    $mockClient = MockClient::global([
        MockResponse::make(['status' => false, 'message' => 'Validation failed.', 'errors' => ['The email of customer 1 is invalid.', 'The phone of customer 2 is invalid.']], 422),
        MockResponse::make(bulkCreated()),
    ]);

    $result = (new ImportCustomersAction(new BunceConnector))->execute(ImportableUser::class, chunkSize: 2);

    expect($result->imported)->toBe(2)
        ->and($result->failed)->toBe(2)
        ->and($result->errors)->toBe(['The email of customer 1 is invalid.', 'The phone of customer 2 is invalid.'])
        ->and($result->stoppedBy)->toBeNull()
        ->and($result->hasFailures())->toBeTrue();
    $mockClient->assertSentCount(2);
});

it('counts the whole chunk as failed when a 422 names no errors', function (): void {
    ImportableUser::seed(array_map(
        fn (int $number): array => ['name' => 'User '.$number, 'email' => 'user'.$number.'@example.test', 'phone' => (string) $number],
        range(1, 3),
    ));
    MockClient::global([MockResponse::make(['success' => false, 'message' => 'Validation failed.'], 422)]);

    $result = (new ImportCustomersAction(new BunceConnector))->execute(ImportableUser::class);

    expect($result->imported)->toBe(0)
        ->and($result->failed)->toBe(3)
        ->and($result->errors)->toBe(['Validation failed.']);
});

it('names the field of a keyed validation error', function (): void {
    ImportableUser::seed([['name' => 'Ada Lovelace', 'email' => 'ada@example.test', 'phone' => '1']]);
    MockClient::global([MockResponse::make(['success' => false, 'message' => 'Validation failed.', 'errors' => ['customers.0.email' => ['The email is taken.', 'The email is invalid.']]], 422)]);

    $result = (new ImportCustomersAction(new BunceConnector))->execute(ImportableUser::class);

    expect($result->failed)->toBe(1)
        ->and($result->errors)->toBe(['customers.0.email: ["The email is taken.","The email is invalid."]']);
});

it('stops at any other Bunce error and keeps the counts so far', function (): void {
    ImportableUser::seed(array_map(
        fn (int $number): array => ['name' => 'User '.$number, 'email' => 'user'.$number.'@example.test', 'phone' => (string) $number],
        range(1, 6),
    ));
    $mockClient = MockClient::global([
        MockResponse::make(bulkCreated()),
        MockResponse::make(['success' => false, 'message' => 'Too many requests.'], 429),
        MockResponse::make(bulkCreated()),
    ]);

    $result = (new ImportCustomersAction(new BunceConnector))->execute(ImportableUser::class, chunkSize: 2);

    expect($result->imported)->toBe(2)
        ->and($result->failed)->toBe(0)
        ->and($result->stoppedBy)->toBe('Too many requests.')
        ->and($result->hasFailures())->toBeTrue();
    $mockClient->assertSentCount(2);
});

it('stops when a row cannot be encoded as json', function (): void {
    ImportableUser::seed([['name' => "Ada \xB1", 'email' => 'ada@example.test', 'phone' => '1']]);
    $mockClient = MockClient::global([BulkCreateCustomers::class => MockResponse::make(bulkCreated())]);

    $result = (new ImportCustomersAction(new BunceConnector))->execute(ImportableUser::class);

    expect($result->imported)->toBe(0)
        ->and($result->stoppedBy)->toBe('The request body could not be encoded as JSON: Malformed UTF-8 characters, possibly incorrectly encoded');
    $mockClient->assertNothingSent();
});

it('stops when the secret key is missing', function (): void {
    config()->set('bunce.secret_key', null);
    ImportableUser::seed([['name' => 'Ada Lovelace', 'email' => 'ada@example.test', 'phone' => '1']]);

    $result = (new ImportCustomersAction(new BunceConnector))->execute(ImportableUser::class);

    expect($result->imported)->toBe(0)
        ->and($result->stoppedBy)->toContain('BUNCE_SECRET_KEY');
});

it('keeps the first 100 messages and still counts every row', function (): void {
    ImportableUser::seed(array_map(
        fn (int $number): array => ['name' => 'User '.$number, 'email' => 'user'.$number.'@example.test', 'phone' => null],
        range(1, 130),
    ));
    MockClient::global([]);

    $result = (new ImportCustomersAction(new BunceConnector))->execute(ImportableUser::class);

    expect($result->skipped)->toBe(130)
        ->and($result->skipReasons)->toHaveCount(100)
        ->and($result->skipReasons[99])->toBe('Row 100: the phone number is empty.');
});

it('keeps the first 100 error messages and still counts every failure', function (): void {
    ImportableUser::seed(array_map(
        fn (int $number): array => ['name' => 'User '.$number, 'email' => 'user'.$number.'@example.test', 'phone' => (string) $number],
        range(1, 130),
    ));
    MockClient::global([MockResponse::make([
        'success' => false,
        'message' => 'Validation failed.',
        'errors' => array_map(fn (int $number): string => 'Error '.$number, range(1, 130)),
    ], 422)]);

    $result = (new ImportCustomersAction(new BunceConnector))->execute(ImportableUser::class);

    expect($result->failed)->toBe(130)
        ->and($result->errors)->toHaveCount(100)
        ->and($result->errors[99])->toBe('Error 100');
});

it('counts the saved rows of a partly rejected chunk as imported', function (): void {
    ImportableUser::seed(array_map(
        fn (int $number): array => ['name' => 'User '.$number, 'email' => 'user'.$number.'@example.test', 'phone' => (string) $number],
        range(1, 3),
    ));
    MockClient::global([MockResponse::make(['status' => false, 'message' => 'Errors encountered while creating. 1 out of 3 customers failed', 'errors' => ['The email of customer 2 is invalid.']], 422)]);

    $result = (new ImportCustomersAction(new BunceConnector))->execute(ImportableUser::class);

    expect($result->imported)->toBe(2)
        ->and($result->failed)->toBe(1)
        ->and($result->errors)->toBe(['The email of customer 2 is invalid.']);
});

it('never counts more failures than the rows of the chunk', function (): void {
    ImportableUser::seed([['name' => 'Ada Lovelace', 'email' => 'ada@example.test', 'phone' => '1']]);
    MockClient::global([MockResponse::make(['success' => false, 'message' => 'Validation failed.', 'errors' => ['One.', 'Two.', 'Three.']], 422)]);

    $result = (new ImportCustomersAction(new BunceConnector))->execute(ImportableUser::class);

    expect($result->imported)->toBe(0)
        ->and($result->failed)->toBe(1)
        ->and($result->errors)->toBe(['One.', 'Two.', 'Three.']);
});
