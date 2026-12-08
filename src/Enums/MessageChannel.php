<?php

declare(strict_types=1);

namespace Bunce\Laravel\Enums;

enum MessageChannel: string
{
    case EMAIL = 'email';
    case SMS = 'sms';
    case PUSH_NOTIFICATION = 'push-notification';
    case WHATSAPP = 'whatsapp';
}
