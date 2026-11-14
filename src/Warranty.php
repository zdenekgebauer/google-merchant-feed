<?php

declare(strict_types=1);

namespace ZdenekGebauer\GoogleMerchantFeed;

readonly class Warranty
{
    /** @phpstan-param positive-int $duration */
    public function __construct(
        public int $duration,
        public WarrantyUnit $unit = WarrantyUnit::MONTH,
        public ?int $mileage = null,
    ) {
    }
}
