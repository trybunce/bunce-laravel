<?php

declare(strict_types=1);

namespace Bunce\Laravel\DataTransferObjects\Broadcasts;

use stdClass;

class BroadcastEmailData
{
    /**
     * @param  list<string>|null  $cc
     * @param  list<string>|null  $bcc
     * @param  list<string>|null  $replyTo
     * @param  array<string, mixed>|null  $variables  template variables; an empty array is sent as {}
     */
    public function __construct(
        public readonly BroadcastData $broadcast,
        public readonly ?string $senderEmail = null,
        public readonly ?string $senderName = null,
        public readonly ?string $email = null,
        public readonly ?array $cc = null,
        public readonly ?array $bcc = null,
        public readonly ?array $replyTo = null,
        public readonly ?string $templateId = null,
        public readonly ?string $emailTemplateId = null,
        public readonly ?array $variables = null,
        public readonly ?string $messageType = null,
    ) {}

    /**
     * The fields that are null are left out.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->broadcast->toArray() + array_filter([
            'sender_email' => $this->senderEmail,
            'sender_name' => $this->senderName,
            'email' => $this->email,
            'cc' => $this->cc,
            'bcc' => $this->bcc,
            'reply_to' => $this->replyTo,
            'template_id' => $this->templateId,
            'email_template_id' => $this->emailTemplateId,
            'variables' => $this->variables === [] ? new stdClass : $this->variables,
            'message_type' => $this->messageType,
        ], fn (mixed $value): bool => $value !== null);
    }
}
