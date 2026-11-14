<?php

declare(strict_types=1);

namespace ZdenekGebauer\GoogleMerchantFeed;

enum Availability: string
{
    case BACKORDER = 'backorder';

    case IN_STOCK = 'in_stock';

    case OUT_OF_STOCK = 'out_of_stock';

    case PREORDER = 'preorder';
}
