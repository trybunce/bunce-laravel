<?php

declare(strict_types=1);

namespace Bunce\Laravel\Enums;

enum ScheduleType: string
{
    case SEND_NOW = 'send-now';
    case SEND_LATER = 'send-later';
}
