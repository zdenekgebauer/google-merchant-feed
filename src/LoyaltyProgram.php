<?php

declare(strict_types=1);

namespace ZdenekGebauer\GoogleMerchantFeed;

readonly class LoyaltyProgram
{
    public function __construct(
        public ?string $programLabel = null,
        public ?string $tierLabel = null,
        public ?Price $price = null,
        public ?int $loyaltyPoints = null,
        public ?\DateTimeImmutable $memberPriceEffectiveDateStart = null,
        public ?\DateTimeImmutable $memberPriceEffectiveDateEnd = null,
        public ?string $shippingLabel = null,
    ) {
    }
}
