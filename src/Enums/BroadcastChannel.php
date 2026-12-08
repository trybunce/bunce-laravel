<?php

declare(strict_types=1);

namespace Bunce\Laravel\Enums;

enum BroadcastChannel: string
{
    case EMAIL = 'email';
    case SMS = 'sms';
    case WHATSAPP = 'whatsapp';
    case PUSH_NOTIFICATION = 'push_notification';
}
