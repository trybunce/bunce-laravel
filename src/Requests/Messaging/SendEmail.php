<?php

declare(strict_types=1);

namespace Bunce\Laravel\Requests\Messaging;

use Bunce\Laravel\DataTransferObjects\Messaging\SendEmailData;
use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Traits\Body\HasJsonBody;

class SendEmail extends Request implements HasBody
{
    use HasJsonBody;

    protected Method $method = Method::POST;

    public function __construct(
        private readonly SendEmailData $data,
    ) {}

    public function resolveEndpoint(): string
    {
        return '/messaging/transactional/send/email';
    }

    /**
     * @return array<string, mixed>
     */
    protected function defaultBody(): array
    {
        return $this->data->toArray();
    }
}
