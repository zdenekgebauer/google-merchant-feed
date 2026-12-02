<?php

declare(strict_types=1);

namespace ZdenekGebauer\GoogleMerchantFeed;

readonly class SubscriptionCost
{
    /** @param positive-int $periodLength */
    public function __construct(
        public SubscriptionPeriod $period,
        public int $periodLength,
        public Price $amount,
    ) {
    }
}
