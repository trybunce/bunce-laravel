<?php

declare(strict_types=1);

namespace Bunce\Laravel\Requests\Messaging;

use Bunce\Laravel\Resources\Messaging\Message;
use Bunce\Laravel\Responses\BunceApiResponse;
use Bunce\Laravel\Support\PathSegment;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

class GetMessage extends Request
{
    protected Method $method = Method::GET;

    public function __construct(
        private readonly string $messageId,
    ) {}

    public function resolveEndpoint(): string
    {
        return '/messaging/transactional/'.PathSegment::encode($this->messageId, 'message ID');
    }

    public function createDtoFromResponse(Response $response): Message
    {
        assert($response instanceof BunceApiResponse);

        return Message::fromArray($response->dataObject());
    }
}
