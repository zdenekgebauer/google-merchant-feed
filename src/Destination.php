<?php

declare(strict_types=1);

namespace ZdenekGebauer\GoogleMerchantFeed;

enum Destination: string
{
    case CLOUD_RETAIL = 'Cloud_retail';
    case DISPLAY_ADS = 'Display_ads';
    case FREE_LISTINGS = 'Free_listings';
    case FREE_LOCAL_LISTINGS = 'Free_local_listings';
    case LOCAL_CLOUD_RETAIL = 'Local_cloud_retail';
    case LOCAL_INVENTORY_ADS = 'Local_inventory_ads';
    case SHOPPING_ADS = 'Shopping_ads';
    case YOUTUBE_AFFILIATE = 'Youtube_affiliate';
    case YOUTUBE_MERCHANDISE = 'Youtube_merchandise';
}
