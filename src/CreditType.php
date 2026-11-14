<?php

declare(strict_types=1);

namespace ZdenekGebauer\GoogleMerchantFeed;

enum CreditType: string
{
    case FINANCE = 'finance';
    case LEASE = 'lease';
}
