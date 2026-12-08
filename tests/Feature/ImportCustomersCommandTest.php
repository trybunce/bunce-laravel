<?php

declare(strict_types=1);

use Bunce\Laravel\Requests\Customers\BulkCreateCustomers;
use Bunce\Laravel\Tests\Support\ImportableUser;
use Illuminate\Database\Eloquent\Model;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\Request;
use Saloon\Http\Response;

beforeEach(function (): void {
    ImportableUser::createTable();
});

it('imports the rows of the model and prints the counts', function (): void {
    ImportableUser::seed([
        ['name' => 'Ada Lovelace', 'email' => 'ada@example.test', 'phone' => '+2348100000001'],
        ['name' => 'Alan Turing', 'email' => 'alan@example.test', 'phone' => '+2348100000002'],
    ]);
    $mockClient = MockClient::global([
        BulkCreateCustomers::class => MockResponse::make(['success' => true, 'message' => 'Customers created successfully.', 'data' => []]),
    ]);

    artisan('bunce:import-customers', ['--model' => ImportableUser::class])
        ->expectsOutputToContain('Imported: 2')
        ->assertExitCode(0);

    $mockClient->assertSentCount(1);
    $mockClient->assertSent(fn (Request $request, Response $response): bool => str_contains((string) $response->getPsrRequest()->getBody(), 'ada@example.test'));
});

it('fails when the model class does not exist', function (): void {
    $mockClient = MockClient::global([]);

    artisan('bunce:import-customers', ['--model' => 'App\Models\Nobody'])
        ->expectsOutputToContain('The model App\Models\Nobody does not exist.')
        ->assertExitCode(1);

    $mockClient->assertNothingSent();
});

it('fails with the default model when the application has no App\Models\User', function (): void {
    artisan('bunce:import-customers')
        ->expectsOutputToContain('The model App\Models\User does not exist.')
        ->assertExitCode(1);
});

it('fails when the class is not an Eloquent model', function (string $class): void {
    $mockClient = MockClient::global([]);

    artisan('bunce:import-customers', ['--model' => $class])
        ->expectsOutputToContain('is not an Eloquent model')
        ->assertExitCode(1);

    $mockClient->assertNothingSent();
})->with([stdClass::class, Model::class]);

it('accepts a model name with a leading backslash', function (): void {
    ImportableUser::seed([['name' => 'Ada Lovelace', 'email' => 'ada@example.test', 'phone' => '1']]);
    MockClient::global([BulkCreateCustomers::class => MockResponse::make(['success' => true, 'data' => []])]);

    artisan('bunce:import-customers', ['--model' => '\\'.ImportableUser::class])
        ->expectsOutputToContain('Imported: 1')
        ->assertExitCode(0);
});

it('rejects a chunk size outside 1 to 500', function (string $chunk): void {
    $mockClient = MockClient::global([]);

    artisan('bunce:import-customers', ['--model' => ImportableUser::class, '--chunk' => $chunk])
        ->expectsOutputToContain('The chunk size must be a whole number from 1 to 500.')
        ->assertExitCode(1);

    $mockClient->assertNothingSent();
})->with(['zero' => '0', 'too big' => '501', 'negative' => '-5', 'text' => 'many', 'decimal' => '2.5', 'empty' => '']);

it('sends one request per chunk of the --chunk size', function (): void {
    ImportableUser::seed(array_map(
        fn (int $number): array => ['name' => 'User '.$number, 'email' => 'user'.$number.'@example.test', 'phone' => (string) $number],
        range(1, 5),
    ));
    $mockClient = MockClient::global([
        BulkCreateCustomers::class => MockResponse::make(['success' => true, 'data' => []]),
    ]);

    artisan('bunce:import-customers', ['--model' => ImportableUser::class, '--chunk' => '2'])
        ->expectsOutputToContain('Imported: 5')
        ->assertExitCode(0);

    $mockClient->assertSentCount(3);
});

it('accepts the largest chunk size', function (): void {
    ImportableUser::seed([['name' => 'Ada Lovelace', 'email' => 'ada@example.test', 'phone' => '1']]);
    MockClient::global([BulkCreateCustomers::class => MockResponse::make(['success' => true, 'data' => []])]);

    artisan('bunce:import-customers', ['--model' => ImportableUser::class, '--chunk' => '500'])
        ->assertExitCode(0);
});

it('reads the columns named by the options', function (): void {
    ImportableUser::seed([
        ['name' => 'ada@example.test', 'email' => '+2348100000001', 'phone' => null, 'external_id' => 'Ada Lovelace'],
    ]);
    $mockClient = MockClient::global([BulkCreateCustomers::class => MockResponse::make(['success' => true, 'data' => []])]);

    artisan('bunce:import-customers', [
        '--model' => ImportableUser::class,
        '--email-column' => 'name',
        '--name-column' => 'external_id',
        '--phone-column' => 'email',
    ])
        ->expectsOutputToContain('Imported: 1')
        ->assertExitCode(0);

    $mockClient->assertSent(fn (Request $request, Response $response): bool => (string) $response->getPsrRequest()->getBody() === '{"customers":[{"email":"ada@example.test","first_name":"Ada","last_name":"Lovelace","phone_no":"+2348100000001"}]}');
});

it('sends the --id-column as the customer ID', function (): void {
    ImportableUser::seed([
        ['name' => 'Ada Lovelace', 'email' => null, 'phone' => '1', 'external_id' => 'usr_1'],
    ]);
    $mockClient = MockClient::global([BulkCreateCustomers::class => MockResponse::make(['success' => true, 'data' => []])]);

    artisan('bunce:import-customers', ['--model' => ImportableUser::class, '--id-column' => 'external_id'])
        ->expectsOutputToContain('Imported: 1')
        ->assertExitCode(0);

    $mockClient->assertSent(fn (Request $request, Response $response): bool => (string) $response->getPsrRequest()->getBody() === '{"customers":[{"customer_id":"usr_1","first_name":"Ada","last_name":"Lovelace","phone_no":"1"}]}');
});

it('rejects an empty column name', function (string $option): void {
    $mockClient = MockClient::global([]);

    artisan('bunce:import-customers', ['--model' => ImportableUser::class, $option => '  '])
        ->expectsOutputToContain('The '.$option.' option needs a column name.')
        ->assertExitCode(1);

    $mockClient->assertNothingSent();
})->with(['--email-column', '--name-column', '--phone-column']);

it('prints the failed count and the errors and exits with failure when Bunce rejects rows', function (): void {
    ImportableUser::seed([
        ['name' => 'Ada Lovelace', 'email' => 'ada@example.test', 'phone' => '1'],
        ['name' => 'Alan Turing', 'email' => 'alan@example.test', 'phone' => '2'],
    ]);
    MockClient::global([
        MockResponse::make(['status' => false, 'message' => 'Validation failed.', 'errors' => ['The phone of customer 1 is invalid.', 'The email of customer 2 is invalid.']], 422),
    ]);

    artisan('bunce:import-customers', ['--model' => ImportableUser::class])
        ->expectsOutputToContain('Imported: 0')
        ->expectsOutputToContain('Failed: 2')
        ->expectsOutputToContain('Skipped: 0')
        ->expectsOutputToContain('The phone of customer 1 is invalid.')
        ->expectsOutputToContain('The email of customer 2 is invalid.')
        ->assertExitCode(1);
});

it('exits with success when no row failed', function (): void {
    ImportableUser::seed([['name' => 'Ada Lovelace', 'email' => 'ada@example.test', 'phone' => '1']]);
    MockClient::global([BulkCreateCustomers::class => MockResponse::make(['success' => true, 'data' => []])]);

    artisan('bunce:import-customers', ['--model' => ImportableUser::class])
        ->expectsOutputToContain('Failed: 0')
        ->assertExitCode(0);
});

it('says why rows were skipped and still exits with success', function (): void {
    ImportableUser::seed([
        ['name' => 'Ada Lovelace', 'email' => 'ada@example.test', 'phone' => '1'],
        ['name' => 'Cher', 'email' => 'cher@example.test', 'phone' => '2'],
    ]);
    MockClient::global([BulkCreateCustomers::class => MockResponse::make(['success' => true, 'data' => []])]);

    artisan('bunce:import-customers', ['--model' => ImportableUser::class])
        ->expectsOutputToContain('Imported: 1')
        ->expectsOutputToContain('Skipped: 1')
        ->expectsOutputToContain('Row 2: the name needs a first and a last name.')
        ->assertExitCode(0);
});

it('prints at most 10 skip reasons and counts the rest', function (): void {
    ImportableUser::seed(array_map(
        fn (int $number): array => ['name' => 'User '.$number, 'email' => 'user'.$number.'@example.test', 'phone' => null],
        range(1, 14),
    ));
    MockClient::global([]);

    artisan('bunce:import-customers', ['--model' => ImportableUser::class])
        ->expectsOutputToContain('Row 10: the phone number is empty.')
        ->doesntExpectOutputToContain('Row 11: the phone number is empty.')
        ->expectsOutputToContain('and 4 more skipped rows')
        ->assertExitCode(0);
});

it('prints at most 10 error messages and counts the rest', function (): void {
    ImportableUser::seed([['name' => 'Ada Lovelace', 'email' => 'ada@example.test', 'phone' => '1']]);
    MockClient::global([MockResponse::make([
        'success' => false,
        'message' => 'Validation failed.',
        'errors' => array_map(fn (int $number): string => 'Error '.$number, range(1, 14)),
    ], 422)]);

    artisan('bunce:import-customers', ['--model' => ImportableUser::class])
        ->expectsOutputToContain('Error 10')
        ->doesntExpectOutputToContain('Error 11')
        ->expectsOutputToContain('and 4 more error messages')
        ->assertExitCode(1);
});

it('stops with a failure and the message of any other Bunce error', function (): void {
    ImportableUser::seed(array_map(
        fn (int $number): array => ['name' => 'User '.$number, 'email' => 'user'.$number.'@example.test', 'phone' => (string) $number],
        range(1, 4),
    ));
    $mockClient = MockClient::global([
        MockResponse::make(['success' => true, 'data' => []]),
        MockResponse::make(['success' => false, 'message' => 'Invalid API key.'], 401),
    ]);

    artisan('bunce:import-customers', ['--model' => ImportableUser::class, '--chunk' => '2'])
        ->expectsOutputToContain('Imported: 2')
        ->expectsOutputToContain('The import stopped: Invalid API key.')
        ->doesntExpectOutputToContain('Stack trace')
        ->doesntExpectOutputToContain('sk_test_secret')
        ->assertExitCode(1);

    $mockClient->assertSentCount(2);
});

it('stops with a failure when the secret key is missing', function (): void {
    config()->set('bunce.secret_key', null);
    ImportableUser::seed([['name' => 'Ada Lovelace', 'email' => 'ada@example.test', 'phone' => '1']]);

    artisan('bunce:import-customers', ['--model' => ImportableUser::class])
        ->expectsOutputToContain('The import stopped: The Bunce secret key is not set.')
        ->assertExitCode(1);
});
