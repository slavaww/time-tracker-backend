<?php

declare(strict_types=1);

namespace App\Enum;

enum AccessLevel: string
{
    case Basic = 'basic';
    case Standard = 'standard';
    case Full = 'full';
}
