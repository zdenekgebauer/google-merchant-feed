<?php

declare(strict_types=1);

namespace ZdenekGebauer\GoogleMerchantFeed;

enum SubscriptionPeriod: string
{
    case MONTH = 'month';
    // physical goods only
    case WEEK = 'week';
    case YEAR = 'year';
}
