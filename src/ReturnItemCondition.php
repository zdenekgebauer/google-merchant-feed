<?php

declare(strict_types=1);

namespace ZdenekGebauer\GoogleMerchantFeed;

enum ReturnItemCondition: string
{
    case DEFECTIVE_ONLY = 'DEFECTIVE_ONLY';
    case LIKE_NEW = 'LIKE_NEW';
    case NEW = 'NEW';
    case USED = 'USED';
}
