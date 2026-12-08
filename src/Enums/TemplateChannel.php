<?php

declare(strict_types=1);

namespace Bunce\Laravel\Enums;

enum TemplateChannel: string
{
    case EMAIL = 'email';
    case SMS = 'sms';
}
