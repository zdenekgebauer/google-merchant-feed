<?php

declare(strict_types=1);

namespace ZdenekGebauer\GoogleMerchantFeed;

class ProductDetail
{
    public function __construct(
        public string $attributeName,
        public float|int|string $attributeValue,
        public ?string $sectionName = null,
    ) {
    }
}
