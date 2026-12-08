<?php

declare(strict_types=1);

use Bunce\Laravel\DataTransferObjects\Events\CreateEventData;
use Bunce\Laravel\DataTransferObjects\Events\EventParameterData;
use Bunce\Laravel\Enums\EventParameterType;

it('converts the event and its parameters to the API shape', function (): void {
    $data = new CreateEventData(
        name: 'Successful Purchase Event',
        description: 'Triggered when a user buys something',
        parameters: [
            new EventParameterData('email', EventParameterType::TEXT, true),
            new EventParameterData('amount', EventParameterType::NUMERIC, false),
            new EventParameterData('purchased_at', 'timestamp', false),
        ],
    );

    expect($data->toArray())->toBe([
        'name' => 'Successful Purchase Event',
        'description' => 'Triggered when a user buys something',
        'parameters' => [
            ['name' => 'email', 'type' => 'text', 'required' => true],
            ['name' => 'amount', 'type' => 'numeric', 'required' => false],
            ['name' => 'purchased_at', 'type' => 'timestamp', 'required' => false],
        ],
    ]);
});

it('keeps an empty parameter list as a list', function (): void {
    $data = new CreateEventData('Signed up', 'A user signed up', []);

    expect(json_encode($data->toArray(), JSON_THROW_ON_ERROR))
        ->toBe('{"name":"Signed up","description":"A user signed up","parameters":[]}');
});
