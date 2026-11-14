<?php

declare(strict_types=1);

namespace ZdenekGebauer\GoogleMerchantFeed;

use Codeception\Test\Unit;
use Tests\Support\UnitTester;

class UnitMeasureTest extends Unit
{
    protected UnitTester $tester;

    public function testConstructRejectsInvalidQuantity(): void
    {
        foreach ([0.0, -1.0, INF, NAN] as $quantity) {
            $this->tester->expectThrowable(
                new \InvalidArgumentException('quantity must be a finite number greater than zero'),
                static function () use ($quantity): void {
                    new UnitMeasure($quantity, UnitMeasure::ML);
                },
            );
        }
    }

    public function testFormat(): void
    {
        $this->tester->assertSame('1ct', new UnitMeasure()->format());
        $this->tester->assertSame('750ml', new UnitMeasure(750, UnitMeasure::ML)->format());
        $this->tester->assertSame('1.5kg', new UnitMeasure(1.5, UnitMeasure::KG)->format());
        $this->tester->assertSame('0.01g', new UnitMeasure(0.01, UnitMeasure::G)->format());
    }

    public function testIsValidBaseMeasure(): void
    {
        foreach ([1, 2, 4, 8, 10, 100] as $quantity) {
            $this->tester->assertTrue(new UnitMeasure($quantity, UnitMeasure::L)->isValidBaseMeasure());
        }
        $valid = [[75, UnitMeasure::CL], [750, UnitMeasure::ML], [50, UnitMeasure::KG], [1000, UnitMeasure::KG]];
        foreach ($valid as [$quantity, $unit]) {
            $this->tester->assertTrue(new UnitMeasure($quantity, $unit)->isValidBaseMeasure());
        }
        $invalid = [[3, UnitMeasure::L], [1.5, UnitMeasure::KG], [75, UnitMeasure::ML], [750, UnitMeasure::CL]];
        foreach ($invalid as [$quantity, $unit]) {
            $this->tester->assertFalse(new UnitMeasure($quantity, $unit)->isValidBaseMeasure());
        }
    }
}
