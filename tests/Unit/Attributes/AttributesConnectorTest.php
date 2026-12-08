<?php

declare(strict_types=1);

use Bunce\Laravel\BunceConnector;
use Bunce\Laravel\DataTransferObjects\Attributes\CreateAttributeData;
use Bunce\Laravel\Enums\AttributeDataType;
use Bunce\Laravel\Exceptions\BunceValidationException;
use Bunce\Laravel\Facades\Bunce;
use Bunce\Laravel\Requests\Attributes\CreateAttribute;
use Bunce\Laravel\Resources\Attributes\Attribute;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;

/**
 * The connector behind the Bunce facade. The facade forwards every static call to it. Larastan only sees the
 * facade methods once the facade lists them, so the tests resolve the root and call the method on it.
 */
function attributesFacade(): BunceConnector
{
    $connector = Bunce::getFacadeRoot();

    if (! $connector instanceof BunceConnector) {
        throw new RuntimeException('The Bunce facade does not resolve the connector.');
    }

    return $connector;
}

it('creates an attribute through the facade', function (): void {
    MockClient::global([
        CreateAttribute::class => MockResponse::make([
            'success' => true,
            'message' => 'Attribute created successfully',
            'data' => ['id' => 'attr_1', 'name' => 'Date of Birth', 'data_type' => 'timestamp'],
        ]),
    ]);

    $attribute = attributesFacade()->createAttribute(new CreateAttributeData('Date of Birth', AttributeDataType::TIMESTAMP));

    expect($attribute)->toBeInstanceOf(Attribute::class)
        ->and($attribute->id)->toBe('attr_1')
        ->and($attribute->name)->toBe('Date of Birth')
        ->and($attribute->dataType)->toBe(AttributeDataType::TIMESTAMP);

    MockClient::getGlobal()?->assertSentCount(1);
});

it('throws a validation exception when createAttribute() is rejected', function (): void {
    MockClient::global([
        CreateAttribute::class => MockResponse::make([
            'success' => false,
            'message' => 'The data type field is invalid.',
            'errors' => ['data_type' => ['The selected data type is invalid.']],
        ], 422),
    ]);

    try {
        attributesFacade()->createAttribute(new CreateAttributeData('Plan', 'colour'));
    } catch (BunceValidationException $exception) {
        expect($exception->getStatusCode())->toBe(422)
            ->and($exception->getMessage())->toBe('The data type field is invalid.')
            ->and($exception->getErrors())->toBe(['data_type' => ['The selected data type is invalid.']]);

        return;
    }

    throw new RuntimeException('Expected a BunceValidationException.');
});
