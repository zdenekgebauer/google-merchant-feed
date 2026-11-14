<?php

declare(strict_types=1);

namespace ZdenekGebauer\GoogleMerchantFeed;

readonly class MinimumOrderValue
{
    public function __construct(
        public string $country,
        public Price $price,
        public ?string $service = null,
        public ?Surface $surface = null,
    ) {
    }
}
