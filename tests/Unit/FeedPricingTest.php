<?php

declare(strict_types=1);

namespace ZdenekGebauer\GoogleMerchantFeed;

use Codeception\Test\Unit;
use Tests\Support\UnitTester;
use Tests\Support\WritesFeed;

class FeedPricingTest extends Unit
{
    use WritesFeed;

    protected UnitTester $tester;

    public function testAutoPricingMinPrice(): void
    {
        $item = $this->createItem();
        $this->tester->assertSame(0, $this->query($this->writeFeed($item), '//g:auto_pricing_min_price')->length);

        $item->autoPricingMinPrice = new Price(800, 'CZK');
        $this->tester->assertSame('800.00 CZK', $this->value($this->writeFeed($item), 'g:auto_pricing_min_price'));
    }

    public function testInstallment(): void
    {
        $item = $this->createItem();
        $item->installment = new Installment(6, new Price(50, 'CZK'), new Price(100, 'CZK'), CreditType::FINANCE);
        $xpath = $this->writeFeed($item);
        $this->tester->assertSame(
            [
                'g:months' => '6',
                'g:amount' => '50.00 CZK',
                'g:downpayment' => '100.00 CZK',
                'g:credit_type' => 'finance',
            ],
            $this->children($xpath, 'g:installment'),
        );

        $item->installment = new Installment(12, new Price(20, 'CZK'));
        $xpath = $this->writeFeed($item);
        $this->tester->assertSame(
            [
                'g:months' => '12',
                'g:amount' => '20.00 CZK',
            ],
            $this->children($xpath, 'g:installment'),
        );
    }

    public function testLoyaltyProgram(): void
    {
        $item = $this->createItem();
        $item->addLoyaltyProgram(new LoyaltyProgram('club', 'gold', new Price(90, 'CZK'), 10));
        $item->addLoyaltyProgram(new LoyaltyProgram(loyaltyPoints: 0));
        $xpath = $this->writeFeed($item);
        $this->tester->assertSame(
            [
                'g:program_label' => 'club',
                'g:tier_label' => 'gold',
                'g:price' => '90.00 CZK',
                'g:loyalty_points' => '10',
            ],
            $this->children($xpath, 'g:loyalty_program[1]'),
        );
        $this->tester->assertSame([
            'g:loyalty_points' => '0',
        ], $this->children($xpath, 'g:loyalty_program[2]'));
        $this->tester->assertSame(0, $this->query($xpath, '/rss/channel/item/g:loyalty_points')->length);
    }

    public function testLoyaltyProgramMemberPriceDateNeedsBothDates(): void
    {
        $item = $this->createItem();
        $start = new \DateTimeImmutable('2026-12-01T00:00:00+01:00');
        $item->addLoyaltyProgram(new LoyaltyProgram(memberPriceEffectiveDateStart: $start));
        $item->addLoyaltyProgram(new LoyaltyProgram(memberPriceEffectiveDateEnd: $start));
        $xpath = $this->writeFeed($item);
        $this->tester->assertSame(0, $this->query($xpath, '//g:member_price_effective_date')->length);
        $this->tester->assertSame(2, $this->query($xpath, '//g:loyalty_program')->length);
    }

    public function testWeeklySubscription(): void
    {
        $item = $this->createItem();
        $item->subscriptionCost = new SubscriptionCost(SubscriptionPeriod::WEEK, 2, new Price(5, 'CZK'));
        $this->tester->assertSame(
            [
                'g:period' => 'week',
                'g:period_length' => '2',
                'g:amount' => '5.00 CZK',
            ],
            $this->children($this->writeFeed($item), 'g:subscription_cost'),
        );
    }
}
