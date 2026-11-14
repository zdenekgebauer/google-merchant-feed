<?php

declare(strict_types=1);

namespace ZdenekGebauer\GoogleMerchantFeed;

class Price implements Format
{
    public function __construct(public readonly float $amount, public readonly string $currency)
    {
    }

    public function format(): string
    {
        return number_format($this->amount, 2, '.', '') . ' ' . $this->currency;
    }
}
