<?php

declare(strict_types=1);

namespace ZdenekGebauer\GoogleMerchantFeed;

readonly class ReturnPolicy
{
    /**
     * @param list<ReturnMethod> $methods
     * @param list<ReturnOutcome> $outcomes
     */
    public function __construct(
        public string $country,
        public ReturnItemCondition $itemCondition,
        public array $methods,
        public Price $shippingFee,
        public ?ReturnWindowType $windowType = null,
        public ?int $windowDays = null,
        public array $outcomes = [],
        public ?ReturnShippingFeeType $shippingFeeType = null,
        public ?Price $restockingFee = null,
        public ?float $restockingPercentageFee = null,
        public ?string $policyUrl = null,
    ) {
    }
}
