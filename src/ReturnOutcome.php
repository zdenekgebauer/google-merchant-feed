<?php

declare(strict_types=1);

namespace ZdenekGebauer\GoogleMerchantFeed;

enum ReturnOutcome: string
{
    case EXCHANGE = 'EXCHANGE';
    case REFUND = 'REFUND';
    case STORE_CREDIT = 'STORE_CREDIT';
}
