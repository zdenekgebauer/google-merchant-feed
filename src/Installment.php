<?php

declare(strict_types=1);

namespace ZdenekGebauer\GoogleMerchantFeed;

readonly class Installment
{
    /** @param positive-int $months */
    public function __construct(
        public int $months,
        public Price $amount,
        public ?Price $downpayment = null,
        public ?CreditType $creditType = null,
    ) {
    }
}
