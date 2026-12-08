<?php

declare(strict_types=1);

namespace Bunce\Laravel\Requests\Messaging;

use Bunce\Laravel\DataTransferObjects\Messaging\SendWhatsappData;
use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Traits\Body\HasJsonBody;

class SendWhatsapp extends Request implements HasBody
{
    use HasJsonBody;

    protected Method $method = Method::POST;

    public function __construct(
        private readonly SendWhatsappData $data,
    ) {}

    public function resolveEndpoint(): string
    {
        return '/messaging/transactional/send/whatsapp';
    }

    /**
     * @return array<string, mixed>
     */
    protected function defaultBody(): array
    {
        return $this->data->toArray();
    }
}
