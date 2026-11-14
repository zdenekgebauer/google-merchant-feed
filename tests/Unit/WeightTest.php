<?php

declare(strict_types=1);

namespace ZdenekGebauer\GoogleMerchantFeed;

use Codeception\Test\Unit;
use Tests\Support\UnitTester;

class WeightTest extends Unit
{
    protected UnitTester $tester;

    public function testFormat(): void
    {
        $this->tester->assertSame('2 kg', new Weight(2)->format());
        $this->tester->assertSame('0.5 lb', new Weight(0.5, Weight::LB)->format());
    }
}
