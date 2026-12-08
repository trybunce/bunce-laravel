<?php

declare(strict_types=1);

namespace Bunce\Laravel\DataTransferObjects\Messaging;

use Bunce\Laravel\DataTransferObjects\Customers\CustomerData;
use stdClass;

class SendWhatsappData
{
    /**
     * $phoneNo is required when the customer has no saved phone number, and it must be in international format.
     * $message carries the OTP code for authentication templates.
     *
     * @param  array<string, mixed>  $variables  the values of the template variables
     */
    public function __construct(
        public readonly string $whatsappTemplateId,
        public readonly ?string $phoneNo = null,
        public readonly ?string $customerId = null,
        public readonly ?string $message = null,
        public readonly ?string $messageType = null,
        public readonly array $variables = [],
        public readonly ?CustomerData $customer = null,
    ) {}

    /**
     * The fields that are null are left out. Empty variables are sent as an empty JSON object.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return array_filter([
            'customer_id' => $this->customerId,
            'phone_no' => $this->phoneNo,
            'whatsapp_template_id' => $this->whatsappTemplateId,
            'message' => $this->message,
            'message_type' => $this->messageType,
            'variables' => $this->variables === [] ? new stdClass : $this->variables,
            'customer' => $this->customer?->toArray(),
        ], fn (mixed $value): bool => $value !== null);
    }
}
