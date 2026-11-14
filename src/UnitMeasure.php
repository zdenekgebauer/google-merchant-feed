<?php

declare(strict_types=1);

namespace ZdenekGebauer\GoogleMerchantFeed;

use function in_array;

class UnitMeasure implements Format
{
    public const CBM = 'cbm';

    public const CL = 'cl';

    public const CM = 'cm';

    public const CT = 'ct';

    public const FLOZ = 'floz';

    public const FT = 'ft';

    public const G = 'g';

    public const GAL = 'gal';

    public const IN = 'in';

    public const KG = 'kg';

    public const L = 'l';

    public const LB = 'lb';

    public const M = 'm';

    public const MG = 'mg';

    public const ML = 'ml';

    public const OZ = 'oz';

    public const PT = 'pt';

    public const QT = 'qt';

    public const SQFT = 'sqft';

    public const SQM = 'sqm';

    public const YD = 'yd';

    /** @phpstan-param self::* $unit */
    public function __construct(public readonly float $quantity = 1, public readonly string $unit = self::CT)
    {
        if ($this->quantity <= 0 || !is_finite($this->quantity)) {
            throw new \InvalidArgumentException('quantity must be a finite number greater than zero');
        }
    }

    public function format(): string
    {
        return $this->quantity . $this->unit;
    }

    // g:unit_pricing_base_measure allows only these quantities, unit_pricing_measure any positive one
    public function isValidBaseMeasure(): bool
    {
        return in_array($this->quantity, [1.0, 2.0, 4.0, 8.0, 10.0, 100.0], true)
            || in_array($this->format(), ['75cl', '750ml', '50kg', '1000kg'], true);
    }
}
