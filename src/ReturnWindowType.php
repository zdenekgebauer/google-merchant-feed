<?php

declare(strict_types=1);

namespace ZdenekGebauer\GoogleMerchantFeed;

enum ReturnWindowType: string
{
    case FINITE_RETURN_WINDOW = 'FINITE_RETURN_WINDOW';
    case LIFETIME = 'LIFETIME';
    case NO_RETURNS = 'NO_RETURNS';
}
