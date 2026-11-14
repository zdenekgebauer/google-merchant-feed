<?php

declare(strict_types=1);

namespace ZdenekGebauer\GoogleMerchantFeed;

use Codeception\Test\Unit;
use Tests\Support\UnitTester;

class PriceTest extends Unit
{
    protected UnitTester $tester;

    public function testFormat(): void
    {
        $this->tester->assertSame('1234.50 CZK', new Price(1234.5, 'CZK')->format());
        $this->tester->assertSame('0.30 USD', new Price(0.1 + 0.2, 'USD')->format());
        $this->tester->assertSame('10000000000000000.00 EUR', new Price(1e16, 'EUR')->format());
        $this->tester->assertSame('1.01 EUR', new Price(1.005, 'EUR')->format());
    }
}
