<?php

declare(strict_types=1);

namespace Bunce\Laravel\DataTransferObjects\Broadcasts;

class BroadcastWhatsappData
{
    /**
     * @param  string  $whatsappTemplateId  the ID of the WhatsApp template to send
     */
    public function __construct(
        public readonly BroadcastData $broadcast,
        public readonly string $whatsappTemplateId,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->broadcast->toArray() + ['whatsapp_template_id' => $this->whatsappTemplateId];
    }
}
