<?php

declare(strict_types=1);

namespace Bunce\Laravel\Enums;

enum BroadcastLogStatus: string
{
    case SENT = 'sent';
    case DELIVERED = 'delivered';
    case OPENED = 'opened';
    case CLICKED = 'clicked';
    case BOUNCED = 'bounced';
    case FAILED = 'failed';
    case COMPLAINED = 'complained';
    case UNSUBSCRIBED = 'unsubscribed';
}
