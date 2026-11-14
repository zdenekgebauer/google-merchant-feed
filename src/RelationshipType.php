<?php

declare(strict_types=1);

namespace ZdenekGebauer\GoogleMerchantFeed;

enum RelationshipType: string
{
    case ACCESSORY = 'accessory';
    case DIFFERENT_BRAND = 'different_brand';
    case OFTEN_BOUGHT_WITH = 'often_bought_with';
    case PART_OF_SET = 'part_of_set';
    case REQUIRED_PART = 'required_part';
    case SUBSTITUTE = 'substitute';
}
