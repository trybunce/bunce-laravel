<?php

declare(strict_types=1);

namespace Bunce\Laravel\Concerns;

use Bunce\Laravel\DataTransferObjects\Messaging\CreateTemplateData;
use Bunce\Laravel\Requests\Messaging\CreateTemplate;
use Bunce\Laravel\Requests\Messaging\GetTemplate;
use Bunce\Laravel\Requests\Messaging\GetTemplates;
use Bunce\Laravel\Resources\CursorPage;
use Bunce\Laravel\Resources\Messaging\Template;

/**
 * Connector methods for the messaging module: send transactional messages and manage templates.
 */
trait ManagesMessaging
{
    public function createTemplate(CreateTemplateData $data): Template
    {
        $request = new CreateTemplate($data);

        return $request->createDtoFromResponse($this->send($request));
    }

    /**
     * @return CursorPage<Template>
     */
    public function getTemplates(?int $perPage = null, ?string $cursor = null): CursorPage
    {
        $request = new GetTemplates($perPage, $cursor);

        return $request->createDtoFromResponse($this->send($request));
    }

    public function getTemplate(string $templateId): Template
    {
        $request = new GetTemplate($templateId);

        return $request->createDtoFromResponse($this->send($request));
    }
}
