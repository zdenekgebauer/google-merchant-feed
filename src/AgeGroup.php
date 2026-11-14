<?php

declare(strict_types=1);

namespace ZdenekGebauer\GoogleMerchantFeed;

enum AgeGroup: string
{
    case ADULT = 'adult';

    case INFANT = 'infant';

    case KIDS = 'kids';

    case NEWBORN = 'newborn';

    case TODDLER = 'toddler';
}
