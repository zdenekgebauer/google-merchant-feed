<?php

declare(strict_types=1);

namespace ZdenekGebauer\GoogleMerchantFeed;

enum Surface: string
{
    case LOCAL = 'local';
    case ONLINE = 'online';
    case ONLINE_LOCAL = 'online_local';
}
