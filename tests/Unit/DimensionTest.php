<?php

declare(strict_types=1);

namespace ZdenekGebauer\GoogleMerchantFeed;

use Codeception\Test\Unit;
use Tests\Support\UnitTester;

class DimensionTest extends Unit
{
    protected UnitTester $tester;

    public function testFormat(): void
    {
        $this->tester->assertSame('20 cm', new Dimension(20)->format());
        $this->tester->assertSame('12.5 in', new Dimension(12.5, Dimension::IN)->format());
    }
}
