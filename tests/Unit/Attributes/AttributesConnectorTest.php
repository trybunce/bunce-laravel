<?php

declare(strict_types=1);

use Bunce\Laravel\DataTransferObjects\Attributes\CreateAttributeData;
use Bunce\Laravel\DataTransferObjects\Attributes\CustomerAttributeValueData;
use Bunce\Laravel\DataTransferObjects\Attributes\UpdateAttributeData;
use Bunce\Laravel\Enums\AttributeDataType;
use Bunce\Laravel\Exceptions\BunceValidationException;
use Bunce\Laravel\Exceptions\InvalidPathSegmentException;
use Bunce\Laravel\Facades\Bunce;
use Bunce\Laravel\Requests\Attributes\CreateAttribute;
use Bunce\Laravel\Requests\Attributes\DeleteAttribute;
use Bunce\Laravel\Requests\Attributes\GetAttributes;
use Bunce\Laravel\Requests\Attributes\SetCustomerAttributeValues;
use Bunce\Laravel\Requests\Attributes\UpdateAttribute;
use Bunce\Laravel\Resources\Attributes\Attribute;
use Bunce\Laravel\Resources\BulkResult;
use Bunce\Laravel\Resources\CursorPage;
use Illuminate\Support\Collection;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\Request;
use Saloon\Http\Response;

it('creates an attribute through the facade', function (): void {
    MockClient::global([
        CreateAttribute::class => MockResponse::make([
            'success' => true,
            'message' => 'Attribute created successfully',
            'data' => ['id' => 'attr_1', 'name' => 'Date of Birth', 'data_type' => 'timestamp'],
        ]),
    ]);

    $attribute = Bunce::createAttribute(new CreateAttributeData('Date of Birth', AttributeDataType::TIMESTAMP));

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
        Bunce::createAttribute(new CreateAttributeData('Plan', 'colour'));
    } catch (BunceValidationException $exception) {
        expect($exception->getStatusCode())->toBe(422)
            ->and($exception->getMessage())->toBe('The data type field is invalid.')
            ->and($exception->getErrors())->toBe(['data_type' => ['The selected data type is invalid.']]);

        return;
    }

    throw new RuntimeException('Expected a BunceValidationException.');
});

it('gets a page of attributes through the facade', function (): void {
    MockClient::global([
        GetAttributes::class => MockResponse::make([
            'success' => true,
            'data' => [['id' => 'attr_1', 'name' => 'email', 'data_type' => 'text']],
            'meta' => [
                'has_next_page' => true,
                'has_prev_page' => false,
                'next_page_cursor' => 'next==',
                'prev_page_cursor' => null,
                'per_page' => 1,
            ],
        ]),
    ]);

    $page = Bunce::getAttributes(perPage: 1, cursor: 'start');

    expect($page)->toBeInstanceOf(CursorPage::class)
        ->and($page->items)->toHaveCount(1)
        ->and($page->items[0]->id)->toBe('attr_1')
        ->and($page->items[0]->dataType)->toBe(AttributeDataType::TEXT)
        ->and($page->hasNextPage)->toBeTrue()
        ->and($page->nextCursor)->toBe('next==');

    MockClient::getGlobal()?->assertSent(fn (Request $request, Response $response): bool => $request instanceof GetAttributes
        && $response->getPendingRequest()->getUri()->getQuery() === 'per_page=1&cursor=start');
});

it('throws a validation exception when getAttributes() is rejected', function (): void {
    MockClient::global([
        GetAttributes::class => MockResponse::make([
            'success' => false,
            'message' => 'The per page field must not be greater than 100.',
            'errors' => ['per_page' => ['The per page field must not be greater than 100.']],
        ], 422),
    ]);

    try {
        Bunce::getAttributes(perPage: 1000);
    } catch (BunceValidationException $exception) {
        expect($exception->getStatusCode())->toBe(422)
            ->and($exception->getMessage())->toBe('The per page field must not be greater than 100.');

        return;
    }

    throw new RuntimeException('Expected a BunceValidationException.');
});

it('sends no query by default from getAttributes()', function (): void {
    MockClient::global([
        GetAttributes::class => MockResponse::make(['success' => true, 'data' => []]),
    ]);

    Bunce::getAttributes();

    MockClient::getGlobal()?->assertSent(fn (Request $request, Response $response): bool => $request instanceof GetAttributes
        && $response->getPendingRequest()->getUri()->getPath() === '/v1/attributes'
        && $response->getPendingRequest()->getUri()->getQuery() === '');
});

it('updates an attribute through the facade', function (): void {
    MockClient::global([
        UpdateAttribute::class => MockResponse::make([
            'success' => true,
            'message' => 'Attribute updated successfully',
            'data' => ['id' => 'attr_1', 'name' => 'Birthday', 'data_type' => 'text'],
        ]),
    ]);

    $attribute = Bunce::updateAttribute('attr_1', new UpdateAttributeData(name: 'Birthday', dataType: AttributeDataType::TEXT));

    expect($attribute)->toBeInstanceOf(Attribute::class)
        ->and($attribute->id)->toBe('attr_1')
        ->and($attribute->name)->toBe('Birthday')
        ->and($attribute->dataType)->toBe(AttributeDataType::TEXT);

    MockClient::getGlobal()?->assertSent(fn (Request $request, Response $response): bool => $request instanceof UpdateAttribute
        && $response->getPendingRequest()->getUri()->getPath() === '/v1/attributes/attr_1'
        && (string) $response->getPsrRequest()->getBody() === '{"name":"Birthday","data_type":"text"}');
});

it('throws a validation exception when updateAttribute() is rejected', function (): void {
    MockClient::global([
        UpdateAttribute::class => MockResponse::make([
            'success' => false,
            'message' => 'The data type field is invalid.',
            'errors' => ['data_type' => ['The selected data type is invalid.']],
        ], 422),
    ]);

    try {
        Bunce::updateAttribute('attr_1', new UpdateAttributeData(dataType: 'colour'));
    } catch (BunceValidationException $exception) {
        expect($exception->getStatusCode())->toBe(422)
            ->and($exception->getMessage())->toBe('The data type field is invalid.');

        return;
    }

    throw new RuntimeException('Expected a BunceValidationException.');
});

it('rejects unsafe IDs in updateAttribute()', function (string $attributeId): void {
    MockClient::global([
        UpdateAttribute::class => MockResponse::make(['success' => true, 'data' => []]),
    ]);

    expect(fn () => Bunce::updateAttribute($attributeId, new UpdateAttributeData(name: 'Birthday')))
        ->toThrow(InvalidPathSegmentException::class);

    MockClient::getGlobal()?->assertNothingSent();
})->with(['', 'a/b']);

it('deletes an attribute through the facade', function (): void {
    MockClient::global([
        DeleteAttribute::class => MockResponse::make(['success' => true, 'message' => 'Attribute successfully deleted', 'data' => true]),
    ]);

    expect(Bunce::deleteAttribute('attr_1'))->toBeTrue();

    MockClient::getGlobal()?->assertSent(fn (Request $request, Response $response): bool => $request instanceof DeleteAttribute
        && $response->getPendingRequest()->getUri()->getPath() === '/v1/attributes/attr_1');
});

it('returns false when the API does not confirm the delete', function (): void {
    MockClient::global([
        DeleteAttribute::class => MockResponse::make(['success' => false, 'message' => 'Nothing was deleted.', 'data' => null]),
    ]);

    expect(Bunce::deleteAttribute('attr_1'))->toBeFalse();
});

it('throws a validation exception when deleteAttribute() is rejected', function (): void {
    MockClient::global([
        DeleteAttribute::class => MockResponse::make([
            'success' => false,
            'message' => 'The attribute is in use.',
            'errors' => ['attribute' => ['The attribute is in use.']],
        ], 422),
    ]);

    try {
        Bunce::deleteAttribute('attr_1');
    } catch (BunceValidationException $exception) {
        expect($exception->getStatusCode())->toBe(422)
            ->and($exception->getMessage())->toBe('The attribute is in use.');

        return;
    }

    throw new RuntimeException('Expected a BunceValidationException.');
});

it('rejects unsafe IDs in deleteAttribute()', function (string $attributeId): void {
    MockClient::global([
        DeleteAttribute::class => MockResponse::make(['success' => true, 'data' => true]),
    ]);

    expect(fn () => Bunce::deleteAttribute($attributeId))
        ->toThrow(InvalidPathSegmentException::class);

    MockClient::getGlobal()?->assertNothingSent();
})->with(['', 'a/b']);

it('sets customer attribute values through the facade', function (): void {
    MockClient::global([
        SetCustomerAttributeValues::class => MockResponse::make([
            'success' => true,
            'message' => 'Customer attributes successfully updated.',
            'data' => [
                'saved' => [['id' => 'val_1', 'attribute_id' => 'attr_1']],
                'errors' => ['1' => 'Provided value is not a valid format for timestamp attribute.'],
            ],
        ]),
    ]);

    $result = Bunce::setCustomerAttributeValues(new Collection([
        new CustomerAttributeValueData(id: 'attr_1', value: 'Gold', customerEmail: 'ada@example.test'),
        new CustomerAttributeValueData(id: 'attr_2', value: 'bad', customerId: 'cus_2'),
    ]));

    expect($result)->toBeInstanceOf(BulkResult::class)
        ->and($result->saved)->toBe([['id' => 'val_1', 'attribute_id' => 'attr_1']])
        ->and($result->errors)->toBe(['1' => 'Provided value is not a valid format for timestamp attribute.'])
        ->and($result->hasErrors())->toBeTrue();

    MockClient::getGlobal()?->assertSent(fn (Request $request, Response $response): bool => $request instanceof SetCustomerAttributeValues
        && $response->getPendingRequest()->getUri()->getPath() === '/v1/attributes/customers'
        && (string) $response->getPsrRequest()->getBody() === '{"attributes":['
            .'{"id":"attr_1","value":"Gold","customer_email":"ada@example.test"},'
            .'{"id":"attr_2","value":"bad","customer_id":"cus_2"}'
            .']}');
});

it('sets customer attribute values from a collection with string keys', function (): void {
    MockClient::global([
        SetCustomerAttributeValues::class => MockResponse::make(['success' => true, 'data' => ['saved' => [], 'errors' => []]]),
    ]);

    /** @var Collection<string, CustomerAttributeValueData> $values */
    $values = new Collection(['gold' => new CustomerAttributeValueData(id: 'attr_1', value: 'Gold', customerId: 'cus_1')]);

    Bunce::setCustomerAttributeValues($values);

    MockClient::getGlobal()?->assertSent(fn (Request $request, Response $response): bool => (string) $response->getPsrRequest()->getBody() === '{"attributes":[{"id":"attr_1","value":"Gold","customer_id":"cus_1"}]}');
});

it('throws a validation exception when setCustomerAttributeValues() is rejected', function (): void {
    MockClient::global([
        SetCustomerAttributeValues::class => MockResponse::make([
            'success' => false,
            'message' => 'The attributes field is required.',
            'errors' => ['attributes' => ['The attributes field is required.']],
        ], 422),
    ]);

    try {
        Bunce::setCustomerAttributeValues(new Collection);
    } catch (BunceValidationException $exception) {
        expect($exception->getStatusCode())->toBe(422)
            ->and($exception->getMessage())->toBe('The attributes field is required.');

        return;
    }

    throw new RuntimeException('Expected a BunceValidationException.');
});
