<?php

declare(strict_types=1);

namespace App\Enum;

enum Course: string
{
    case STARTER = 'starter';
    case MAIN = 'main';
    case DESSERT = 'dessert';
}
