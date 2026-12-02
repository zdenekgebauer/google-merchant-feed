<?php

declare(strict_types=1);

namespace ZdenekGebauer\GoogleMerchantFeed;

use Codeception\Test\Unit;
use Tests\Support\UnitTester;
use Tests\Support\WritesFeed;

class FeedShippingReturnsTest extends Unit
{
    use WritesFeed;

    protected UnitTester $tester;

    public function testBusinessDays(): void
    {
        $item = $this->createItem();
        $item->shippingHandlingBusinessDays = [
            Weekday::MONDAY,
            Weekday::TUESDAY,
            Weekday::WEDNESDAY,
            Weekday::THURSDAY,
            Weekday::FRIDAY,
        ];
        $item->shippingTransitBusinessDays = [Weekday::SATURDAY, Weekday::SUNDAY];
        $xpath = $this->writeFeed($item);
        $this->tester->assertSame('M;T;W;R;F', $this->value($xpath, 'g:shipping_handling_business_days'));
        $this->tester->assertSame('S;U', $this->value($xpath, 'g:shipping_transit_business_days'));
    }

    public function testBusinessDaysNotSet(): void
    {
        $item = $this->createItem();
        $item->addShipping(new Shipping('CZ'));
        $xpath = $this->writeFeed($item);
        foreach (['g:shipping_handling_business_days', 'g:shipping_transit_business_days'] as $name) {
            $this->tester->assertSame(0, $this->query($xpath, '//' . $name)->length, $name);
        }
    }

    public function testFreeShippingThreshold(): void
    {
        $item = $this->createItem();
        $item->addFreeShippingThreshold(new FreeShippingThreshold('CZ', new Price(1500, 'CZK')));
        $this->tester->assertSame(
            [
                'g:country' => 'CZ',
                'g:price_threshold' => '1500.00 CZK',
            ],
            $this->children($this->writeFeed($item), 'g:free_shipping_threshold'),
        );
    }

    public function testMinimumOrderValue(): void
    {
        $item = $this->createItem();
        $item->addMinimumOrderValue(new MinimumOrderValue('CZ', new Price(200, 'CZK'), surface: Surface::ONLINE));
        $item->addMinimumOrderValue(new MinimumOrderValue('SK', new Price(10, 'CZK'), 'Express'));
        $xpath = $this->writeFeed($item);
        $this->tester->assertSame(
            [
                'g:country' => 'CZ',
                'g:surface' => 'online',
                'g:price' => '200.00 CZK',
            ],
            $this->children($xpath, 'g:minimum_order_value[1]'),
        );
        $this->tester->assertSame(
            [
                'g:country' => 'SK',
                'g:service' => 'Express',
                'g:price' => '10.00 CZK',
            ],
            $this->children($xpath, 'g:minimum_order_value[2]'),
        );
    }

    public function testReturnPolicy(): void
    {
        $item = $this->createItem();
        $item->addReturnPolicy(
            new ReturnPolicy(
                'CZ',
                ReturnItemCondition::NEW,
                [ReturnMethod::BY_MAIL],
                new Price(0, 'CZK'),
                ReturnWindowType::FINITE_RETURN_WINDOW,
                30,
            ),
        );
        $item->returnPolicyLabel = 'oversized';
        $xpath = $this->writeFeed($item);
        $this->tester->assertSame(
            [
                'g:country' => 'CZ',
                'g:item_condition' => 'NEW',
                'g:window_type' => 'FINITE_RETURN_WINDOW',
                'g:window_days' => '30',
                'g:method' => 'BY_MAIL',
                'g:shipping_fee' => '0.00 CZK',
            ],
            $this->children($xpath, 'g:return'),
        );
        $this->tester->assertSame('oversized', $this->value($xpath, 'g:return_policy_label'));
    }

    public function testReturnPolicyLabelIsCut(): void
    {
        $item = $this->createItem();
        $item->returnPolicyLabel = str_repeat('l', 110);
        $this->tester->assertSame(100, mb_strlen($this->value($this->writeFeed($item), 'g:return_policy_label')));
    }

    public function testReturnPolicyRejectsBothRestockingFees(): void
    {
        $item = $this->createItem();
        $item->addReturnPolicy(
            new ReturnPolicy(
                'CZ',
                ReturnItemCondition::NEW,
                [ReturnMethod::BY_MAIL],
                new Price(0, 'CZK'),
                windowDays: 14,
                restockingFee: new Price(50, 'CZK'),
                restockingPercentageFee: 10.0,
            ),
        );
        $this->assertAddThrows($item, 'return accepts only one of restocking_fee and restocking_percentage_fee');
    }

    public function testReturnPolicyRejectsFiniteWindowWithoutDays(): void
    {
        foreach ([ReturnWindowType::FINITE_RETURN_WINDOW, null] as $windowType) {
            $item = $this->createItem();
            $item->addReturnPolicy(
                new ReturnPolicy(
                    'CZ',
                    ReturnItemCondition::NEW,
                    [ReturnMethod::BY_MAIL],
                    new Price(0, 'CZK'),
                    $windowType,
                ),
            );
            $this->assertAddThrows($item, 'return with FINITE_RETURN_WINDOW requires window_days');
        }
    }

    public function testReturnPolicyRejectsMissingMethod(): void
    {
        $item = $this->createItem();
        $item->addReturnPolicy(
            new ReturnPolicy('CZ', ReturnItemCondition::NEW, [], new Price(0, 'CZK'), ReturnWindowType::LIFETIME),
        );
        $this->assertAddThrows($item, 'return requires at least one method');
    }

    public function testReturnPolicyWithoutWindow(): void
    {
        foreach ([ReturnWindowType::LIFETIME, ReturnWindowType::NO_RETURNS] as $windowType) {
            $item = $this->createItem();
            $item->addReturnPolicy(
                new ReturnPolicy(
                    'CZ',
                    ReturnItemCondition::USED,
                    [ReturnMethod::IN_STORE],
                    new Price(0, 'CZK'),
                    $windowType,
                ),
            );
            $xpath = $this->writeFeed($item);
            $this->tester->assertSame($windowType->value, $this->value($xpath, 'g:return/g:window_type'));
            $this->tester->assertSame(0, $this->query($xpath, '//g:window_days')->length);
        }
    }

    public function testShippingLocation(): void
    {
        foreach ($this->locationSetters() as $name => $setLocation) {
            $shipping = new Shipping('US');
            $setLocation($shipping);
            $item = $this->createItem();
            $item->addShipping($shipping);
            $this->tester->assertSame(
                [
                    'g:country' => 'US',
                    $name => 'value',
                ],
                $this->children($this->writeFeed($item), 'g:shipping'),
            );
        }
    }

    public function testShippingLoyaltyAndBusinessDays(): void
    {
        $item = $this->createItem();
        $shipping = new Shipping('CZ');
        $shipping->loyaltyProgramLabel = 'club';
        $shipping->loyaltyTierLabel = 'gold';
        $shipping->handlingBusinessDays = [Weekday::MONDAY, Weekday::FRIDAY];
        $shipping->transitBusinessDays = [Weekday::TUESDAY];
        $item->addShipping($shipping);
        $this->tester->assertSame(
            [
                'g:country' => 'CZ',
                'g:shipping_transit_business_days' => 'T',
                'g:shipping_handling_business_days' => 'M;F',
                'g:loyalty_program_label' => 'club',
                'g:loyalty_tier_label' => 'gold',
            ],
            $this->children($this->writeFeed($item), 'g:shipping'),
        );
    }

    public function testShippingRejectsMultipleLocations(): void
    {
        $message = 'shipping accepts only one of region, postal_code, location_id and location_group_name';
        $setters = array_values($this->locationSetters());
        foreach ($setters as $index => $setFirst) {
            foreach (array_slice($setters, $index + 1) as $setSecond) {
                $shipping = new Shipping('US');
                $setFirst($shipping);
                $setSecond($shipping);
                $item = $this->createItem();
                $item->addShipping($shipping);
                $this->assertAddThrows($item, $message);
            }
        }
    }

    /** @return array<string, \Closure(Shipping): string> */
    private function locationSetters(): array
    {
        return [
            'g:location_group_name' => static fn(Shipping $shipping): string => $shipping->locationGroupName = 'value',
            'g:location_id' => static fn(Shipping $shipping): string => $shipping->locationId = 'value',
            'g:postal_code' => static fn(Shipping $shipping): string => $shipping->postalCode = 'value',
            'g:region' => static fn(Shipping $shipping): string => $shipping->region = 'value',
        ];
    }
}
