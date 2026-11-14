<?php

declare(strict_types=1);

namespace ZdenekGebauer\GoogleMerchantFeed;

enum Condition: string
{
    case NEW = 'new';

    case REFURBISHED = 'refurbished';

    case USED = 'used';
}
