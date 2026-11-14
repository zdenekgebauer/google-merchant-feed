<?php

declare(strict_types=1);

namespace ZdenekGebauer\GoogleMerchantFeed;

/**
 * @see https://support.google.com/merchants/answer/16072858
 */
enum Weekday: string
{
    case FRIDAY = 'F';
    case MONDAY = 'M';
    case SATURDAY = 'S';
    case SUNDAY = 'U';
    case THURSDAY = 'R';
    case TUESDAY = 'T';
    case WEDNESDAY = 'W';
}
