<?php

declare(strict_types=1);

namespace ZdenekGebauer\GoogleMerchantFeed;

enum ReturnShippingFeeType: string
{
    case CUSTOMER_RESPONSIBILITY = 'CUSTOMER_RESPONSIBILITY';
    case DEDUCTED_FROM_REFUND = 'DEDUCTED_FROM_REFUND';
}
