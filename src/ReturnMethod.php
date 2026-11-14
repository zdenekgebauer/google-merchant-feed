<?php

declare(strict_types=1);

namespace ZdenekGebauer\GoogleMerchantFeed;

enum ReturnMethod: string
{
    case AT_A_KIOSK = 'AT_A_KIOSK';
    case BY_MAIL = 'BY_MAIL';
    case DROP_OFF_LOCATION = 'DROP_OFF_LOCATION';
    case IN_STORE = 'IN_STORE';
}
