<?php

declare(strict_types=1);

use Bunce\Laravel\Requests\Customers\BulkCreateCustomers;
use Bunce\Laravel\Tests\Support\ImportableUser;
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
