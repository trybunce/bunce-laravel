<?php

declare(strict_types=1);

namespace Bunce\Laravel\Requests\Broadcasts;

use Bunce\Laravel\DataTransferObjects\Broadcasts\BroadcastWhatsappData;
use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Traits\Body\HasJsonBody;

class SendBroadcastWhatsapp extends Request implements HasBody
{
    use HasJsonBody;

    protected Method $method = Method::POST;

    public function __construct(private readonly BroadcastWhatsappData $data) {}

    public function resolveEndpoint(): string
    {
        return '/broadcast/send/whatsapp';
    }

    /**
     * @return array<string, mixed>
     */
    protected function defaultBody(): array
    {
        return $this->data->toArray();
    }
}
