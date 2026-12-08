<?php

declare(strict_types=1);

namespace Bunce\Laravel\Concerns;

use Bunce\Laravel\BunceConnector;
use Bunce\Laravel\DataTransferObjects\Messaging\CreateTemplateData;
use Bunce\Laravel\DataTransferObjects\Messaging\SendEmailData;
use Bunce\Laravel\DataTransferObjects\Messaging\SendPushNotificationData;
use Bunce\Laravel\DataTransferObjects\Messaging\SendSmsData;
use Bunce\Laravel\DataTransferObjects\Messaging\SendWhatsappData;
use Bunce\Laravel\Requests\Messaging\CreateTemplate;
use Bunce\Laravel\Requests\Messaging\GetMessage;
use Bunce\Laravel\Requests\Messaging\GetMessages;
use Bunce\Laravel\Requests\Messaging\GetTemplate;
use Bunce\Laravel\Requests\Messaging\GetTemplates;
use Bunce\Laravel\Requests\Messaging\SendEmail;
use Bunce\Laravel\Requests\Messaging\SendPushNotification;
use Bunce\Laravel\Requests\Messaging\SendSms;
use Bunce\Laravel\Requests\Messaging\SendWhatsapp;
use Bunce\Laravel\Resources\CursorPage;
use Bunce\Laravel\Resources\Messaging\Message;
use Bunce\Laravel\Resources\Messaging\Template;

/**
 * Connector methods for the messaging module: send transactional messages and manage templates.
 *
 * @phpstan-require-extends BunceConnector
 */
trait ManagesMessaging
{
    /**
     * Creates a transactional message template.
     */
    public function createTemplate(CreateTemplateData $data): Template
    {
        $request = new CreateTemplate($data);

        return $request->createDtoFromResponse($this->send($request));
    }

    /**
     * Lists transactional message templates, one cursor page at a time.
     *
     * @return CursorPage<Template>
     */
    public function getTemplates(?int $perPage = null, ?string $cursor = null): CursorPage
    {
        $request = new GetTemplates($perPage, $cursor);

        return $request->createDtoFromResponse($this->send($request));
    }

    /**
     * Gets one transactional message template by its ID.
     */
    public function getTemplate(string $templateId): Template
    {
        $request = new GetTemplate($templateId);

        return $request->createDtoFromResponse($this->send($request));
    }

    /**
     * Sends a transactional email. Returns true when the API confirms it.
     */
    public function sendEmail(SendEmailData $data): bool
    {
        return $this->sendForSuccess(new SendEmail($data));
    }

    /**
     * Sends a transactional SMS. Returns true when the API confirms it.
     */
    public function sendSms(SendSmsData $data): bool
    {
        return $this->sendForSuccess(new SendSms($data));
    }

    /**
     * Sends a transactional push notification. Returns true when the API confirms it.
     */
    public function sendPushNotification(SendPushNotificationData $data): bool
    {
        return $this->sendForSuccess(new SendPushNotification($data));
    }

    /**
     * Sends a transactional WhatsApp message. Returns true when the API confirms it.
     */
    public function sendWhatsapp(SendWhatsappData $data): bool
    {
        return $this->sendForSuccess(new SendWhatsapp($data));
    }

    /**
     * Lists sent transactional messages with their delivery counts, one cursor page at a time.
     *
     * @return CursorPage<Message>
     */
    public function getMessages(?int $perPage = null, ?string $cursor = null): CursorPage
    {
        $request = new GetMessages($perPage, $cursor);

        return $request->createDtoFromResponse($this->send($request));
    }

    /**
     * Gets one sent transactional message, with its delivery counts, by its ID.
     */
    public function getMessage(string $messageId): Message
    {
        $request = new GetMessage($messageId);

        return $request->createDtoFromResponse($this->send($request));
    }
}
