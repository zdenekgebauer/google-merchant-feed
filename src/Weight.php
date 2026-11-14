<?php

declare(strict_types=1);

namespace ZdenekGebauer\GoogleMerchantFeed;

class Weight implements Format
{
    public const G = 'g';

    public const KG = 'kg';

    public const LB = 'lb';

    public const OZ = 'oz';

    /** @phpstan-param self::* $unit */
    public function __construct(public readonly float $quantity, public readonly string $unit = self::KG)
    {
    }

    public function format(): string
    {
        return $this->quantity . ' ' . $this->unit;
    }
}
