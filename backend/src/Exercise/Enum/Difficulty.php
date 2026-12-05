<?php

declare(strict_types=1);

namespace App\Exercise\Enum;

enum Difficulty: string
{
    case Beginner = 'BEGINNER';
    case Intermediate = 'INTERMEDIATE';
    case Advanced = 'ADVANCED';
}