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
