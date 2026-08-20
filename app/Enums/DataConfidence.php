<?php

namespace App\Enums;

enum DataConfidence: string
{
    case Verified = 'verified';

    case High = 'high';

    case Medium = 'medium';

    case Low = 'low';

    case Unknown = 'unknown';
}