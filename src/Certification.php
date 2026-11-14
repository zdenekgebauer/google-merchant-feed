<?php

declare(strict_types=1);

namespace ZdenekGebauer\GoogleMerchantFeed;

readonly class Certification
{
    // defaults describe the EU energy label: the European Commission and its EPREL database
    public function __construct(
        public string $code,
        public string $authority = 'EC',
        public string $name = 'EPREL',
    ) {
    }
}
