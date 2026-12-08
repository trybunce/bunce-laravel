<?php

declare(strict_types=1);

namespace Bunce\Laravel\DataTransferObjects\Messaging;

use Bunce\Laravel\DataTransferObjects\Customers\CustomerData;
use InvalidArgumentException;
use stdClass;

class SendEmailData
{
    /**
     * Give at least one of $text, $html, $templateId and $emailTemplateId. $emailTemplateId is the ID of an email
     * template; it replaces $templateId, $html and $text.
     *
     * @param  array<string, mixed>  $variables  the values of the template variables
     *
     * @throws InvalidArgumentException when none of $text, $html, $templateId and $emailTemplateId is given
     */
    public function __construct(
        public readonly string $senderEmail,
        public readonly string $senderName,
        public readonly string $email,
        public readonly string $messageType,
        public readonly string $subject,
        public readonly ?string $text = null,
        public readonly ?string $html = null,
        public readonly ?string $templateId = null,
        public readonly ?string $emailTemplateId = null,
        public readonly ?string $customerId = null,
        public readonly array $variables = [],
        public readonly ?CustomerData $customer = null,
    ) {
        if (($text ?? '') === '' && ($html ?? '') === '' && ($templateId ?? '') === '' && ($emailTemplateId ?? '') === '') {
            throw new InvalidArgumentException('A text, an html, a template_id or an email_template_id is required.');
        }
    }

    /**
     * The fields that are null are left out. Empty variables are sent as an empty JSON object.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return array_filter([
            'sender_email' => $this->senderEmail,
            'sender_name' => $this->senderName,
            'email' => $this->email,
            'message_type' => $this->messageType,
            'subject' => $this->subject,
            'text' => $this->text,
            'html' => $this->html,
            'customer_id' => $this->customerId,
            'template_id' => $this->templateId,
            'email_template_id' => $this->emailTemplateId,
            'variables' => $this->variables === [] ? new stdClass : $this->variables,
            'customer' => $this->customer?->toArray(),
        ], fn (mixed $value): bool => $value !== null);
    }
}
