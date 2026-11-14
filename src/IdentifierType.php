<?php

declare(strict_types=1);

namespace ZdenekGebauer\GoogleMerchantFeed;

enum IdentifierType: string
{
    case GTIN = 'gtin';
    case ID = 'id';
}
