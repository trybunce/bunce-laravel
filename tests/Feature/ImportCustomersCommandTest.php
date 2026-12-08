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
