<?php

declare(strict_types=1);

namespace ZdenekGebauer\GoogleMerchantFeed;

class Dimension implements Format
{
    public const CM = 'cm';

    public const IN = 'in';

    /** @phpstan-param self::* $unit */
    public function __construct(public readonly float $quantity, public readonly string $unit = self::CM)
    {
    }

    public function format(): string
    {
        return $this->quantity . ' ' . $this->unit;
    }
}
