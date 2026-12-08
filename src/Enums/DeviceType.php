<?php

declare(strict_types=1);

namespace Bunce\Laravel\Enums;

enum DeviceType: string
{
    case IOS = 'ios';
    case ANDROID = 'android';
    case WINDOWS = 'windows';
}
