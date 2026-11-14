<?php

declare(strict_types=1);

namespace ZdenekGebauer\GoogleMerchantFeed;

interface Format
{
    public function format(): string;
}
