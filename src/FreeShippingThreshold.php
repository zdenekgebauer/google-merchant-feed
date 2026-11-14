<?php

declare(strict_types=1);

namespace ZdenekGebauer\GoogleMerchantFeed;

readonly class FreeShippingThreshold
{
    public function __construct(public string $country, public Price $priceThreshold)
    {
    }
}
