<?php

declare(strict_types=1);

namespace ZdenekGebauer\GoogleMerchantFeed;

readonly class VariantOption
{
    public function __construct(public string $name, public string $value)
    {
    }
}
