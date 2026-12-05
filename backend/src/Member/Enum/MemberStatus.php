<?php

declare(strict_types=1);

namespace App\Member\Enum;

enum MemberStatus: string
{
    case Active = 'ACTIVE';
    case Inactive = 'INACTIVE';
}