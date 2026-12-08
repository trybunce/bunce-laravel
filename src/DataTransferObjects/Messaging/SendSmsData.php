<?php

declare(strict_types=1);

namespace Bunce\Laravel\DataTransferObjects\Messaging;

use Bunce\Laravel\DataTransferObjects\Customers\CustomerData;
use stdClass;

class SendSmsData
{
    /**
     * Give $email or $customerId (or $customer) to identify the recipient. $phoneNo is required when the customer
     * has no saved phone number, and it must be in international format.
     *
     * @param  array<string, mixed>  $variables  the values of the template variables
     */
    public function __construct(
        public readonly string $senderId,
        public readonly string $subject,
        public readonly string $message,
        public readonly ?string $email = null,
        public readonly ?string $customerId = null,
        public readonly ?string $phoneNo = null,
        public readonly ?string $messageType = null,
        public readonly ?string $templateId = null,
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
            'sender_id' => $this->senderId,
            'email' => $this->email,
            'customer_id' => $this->customerId,
            'subject' => $this->subject,
            'message' => $this->message,
            'phone_no' => $this->phoneNo,
            'message_type' => $this->messageType,
            'template_id' => $this->templateId,
            'variables' => $this->variables === [] ? new stdClass : $this->variables,
            'customer' => $this->customer?->toArray(),
        ], fn (mixed $value): bool => $value !== null);
    }
}
