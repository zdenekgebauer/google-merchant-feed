<?php

declare(strict_types=1);

namespace ZdenekGebauer\GoogleMerchantFeed;

use Codeception\Test\Unit;
use Tests\Support\UnitTester;
use Tests\Support\WritesFeed;

class FeedValidationTest extends Unit
{
    use WritesFeed;

    protected UnitTester $tester;

    public function testAcceptsBoundaryValues(): void
    {
        foreach ([[1, 0, 0.0], [3_000, 2_000, 100.0]] as [$dimension, $weight, $rank]) {
            $item = $this->createItem();
            $item->productLength = new Dimension($dimension);
            $item->productWidth = new Dimension($dimension);
            $item->productHeight = new Dimension($dimension);
            $item->productWeight = new Weight($weight);
            $item->popularityRank = $rank;
            $xpath = $this->writeFeed($item);
            $this->tester->assertSame($dimension . ' cm', $this->value($xpath, 'g:product_length'));
        }
    }

    public function testAcceptsListsAtTheLimit(): void
    {
        $item = $this->createItem();
        $this->fillLists($item);
        $xpath = $this->writeFeed($item);
        foreach ($this->limits() as $name => $limit) {
            $this->tester->assertSame($limit, $this->query($xpath, '/rss/channel/item/g:' . $name)->length, $name);
        }
    }

    public function testAcceptsPreorderWithDate(): void
    {
        $item = $this->createItem();
        $item->availability = Availability::PREORDER;
        $item->availabilityDate = new \DateTimeImmutable('2026-12-01T00:00:00+01:00');
        $this->tester->assertSame('preorder', $this->value($this->writeFeed($item), 'g:availability'));
    }

    public function testAcceptsPricesInOneCurrency(): void
    {
        $item = $this->createItem();
        foreach ($this->foreignPrices() as [, $setPrice]) {
            $setPrice($item, new Price(10, 'CZK'));
        }
        $item->addLoyaltyProgram(new LoyaltyProgram('club'));
        $item->addShipping(new Shipping('CZ'));
        $this->tester->assertSame('10.00 CZK', $this->value($this->writeFeed($item), 'g:sale_price'));
    }

    public function testAcceptsShippingDimensionsInOneUnit(): void
    {
        $item = $this->createItem();
        $item->shippingLength = new Dimension(10, Dimension::IN);
        $item->shippingWidth = new Dimension(5, Dimension::IN);
        $item->shippingHeight = new Dimension(2, Dimension::IN);
        $this->tester->assertSame('2 in', $this->value($this->writeFeed($item), 'g:shipping_height'));
    }

    public function testRejectsBusinessDays(): void
    {
        $message = ' must name at least one day, each day once';
        foreach ([[], [Weekday::MONDAY, Weekday::MONDAY]] as $days) {
            $item = $this->createItem();
            $item->shippingTransitBusinessDays = $days;
            $this->assertAddThrows($item, 'shipping_transit_business_days' . $message);

            $item = $this->createItem();
            $item->shippingHandlingBusinessDays = $days;
            $this->assertAddThrows($item, 'shipping_handling_business_days' . $message);

            $item = $this->createItem();
            $shipping = new Shipping('CZ');
            $shipping->transitBusinessDays = $days;
            $item->addShipping($shipping);
            $this->assertAddThrows($item, 'shipping_transit_business_days' . $message);

            $item = $this->createItem();
            $shipping = new Shipping('CZ');
            $shipping->handlingBusinessDays = $days;
            $item->addShipping($shipping);
            $this->assertAddThrows($item, 'shipping_handling_business_days' . $message);
        }
    }

    public function testRejectsForeignCurrency(): void
    {
        foreach ($this->foreignPrices() as [$name, $setPrice]) {
            $item = $this->createItem();
            $setPrice($item, new Price(10, 'EUR'));
            $this->assertAddThrows($item, $name . ' must be in the currency of price: CZK');
        }
    }

    public function testRejectsListsOverTheLimit(): void
    {
        foreach ($this->limits() as $name => $limit) {
            $item = $this->createItem();
            $this->fillLists($item);
            $this->fillList($item, $name, $limit + 1);
            $this->assertAddThrows($item, $name . ' allows at most ' . $limit . ' values');
        }
    }

    public function testRejectsOutOfRangeValues(): void
    {
        $cases = [
            ['product_length', 0.99, 'productLength'],
            ['product_length', 3_000.01, 'productLength'],
            ['product_width', 0.5, 'productWidth'],
            ['product_width', 3_001, 'productWidth'],
            ['product_height', 0, 'productHeight'],
            ['product_height', 3_001, 'productHeight'],
            ['product_length', NAN, 'productLength'],
        ];
        foreach ($cases as [$name, $value, $property]) {
            $item = $this->createItem();
            $item->{$property} = new Dimension($value);
            $this->assertAddThrows($item, $name . ' must be between 1 and 3000');
        }
        foreach ([-0.1, 2_000.1] as $weight) {
            $item = $this->createItem();
            $item->productWeight = new Weight($weight);
            $this->assertAddThrows($item, 'product_weight must be between 0 and 2000');
        }
        foreach ([-0.1, 100.1] as $rank) {
            $item = $this->createItem();
            $item->popularityRank = $rank;
            $this->assertAddThrows($item, 'popularity_rank must be between 0 and 100');
        }
    }

    public function testRejectsPreorderWithoutDate(): void
    {
        $item = $this->createItem();
        $item->availability = Availability::PREORDER;
        $this->assertAddThrows($item, 'availability_date is required for preorder');
    }

    public function testRejectsShippingDimensions(): void
    {
        $message = 'shipping_length, shipping_width and shipping_height must be set together in one unit';
        $combinations = [
            [new Dimension(10), new Dimension(5), null],
            [new Dimension(10), null, new Dimension(2)],
            [null, new Dimension(5), new Dimension(2)],
            [new Dimension(10), null, null],
            [new Dimension(10), new Dimension(5, Dimension::IN), new Dimension(2, Dimension::IN)],
        ];
        foreach ($combinations as [$length, $width, $height]) {
            $item = $this->createItem();
            $item->shippingLength = $length;
            $item->shippingWidth = $width;
            $item->shippingHeight = $height;
            $this->assertAddThrows($item, $message);
        }
    }

    private function fillList(Item $item, string $name, int $count): void
    {
        $range = $count > 0 ? range(1, $count) : [];
        match ($name) {
            'additional_image_link' => $item->setAdditionalImageLinks(
                array_map(static fn(int $i): string => 'https://example.org/' . $i . '.jpg', $range),
            ),
            'document_link' => $item->setDocumentLinks(
                array_map(static fn(int $i): string => 'https://example.org/' . $i . '.pdf', $range),
            ),
            'product_detail' => array_map(
                static fn(int $i) => $item->addProductDetail(new ProductDetail('a' . $i, 'v')),
                $range,
            ),
            'question_and_answer' => array_map(
                static fn(int $i) => $item->addQuestionAndAnswer(new QuestionAndAnswer('q' . $i, 'a')),
                $range,
            ),
            'related_product' => array_map(
                static fn(int $i) => $item->addRelatedProduct(
                    new RelatedProduct(RelationshipType::ACCESSORY, IdentifierType::ID, 'p' . $i),
                ),
                $range,
            ),
            'size_system' => $item->setSizeSystems(
                array_slice([SizeSystem::EU, SizeSystem::UK, SizeSystem::US], 0, $count),
            ),
            'size_type' => $item->setSizeTypes(
                array_slice([SizeType::PETITE, SizeType::TALL, SizeType::PLUS], 0, $count),
            ),
            'variant_option' => array_map(
                static fn(int $i) => $item->addVariantOption(new VariantOption('n' . $i, 'v')),
                $range,
            ),
            default => throw new \LogicException('unknown list ' . $name),
        };
    }

    private function fillLists(Item $item): void
    {
        foreach ($this->limits() as $name => $limit) {
            $this->fillList($item, $name, $limit);
        }
    }

    /** @return list<array{string, \Closure(Item, Price): mixed}> */
    private function foreignPrices(): array
    {
        $czk = new Price(10, 'CZK');
        $return = static fn(Price $fee, ?Price $restocking): ReturnPolicy => new ReturnPolicy(
            'CZ',
            ReturnItemCondition::NEW,
            [ReturnMethod::BY_MAIL],
            $fee,
            windowDays: 14,
            restockingFee: $restocking,
        );
        return [
            [
                'auto_pricing_min_price',
                static fn(Item $item, Price $price): Price => $item->autoPricingMinPrice = $price,
            ],
            [
                'cost_of_goods_sold',
                static fn(Item $item, Price $price): Price => $item->costOfGoodsSold = $price,
            ],
            [
                'free_shipping_threshold',
                static fn(Item $item, Price $price) => $item->addFreeShippingThreshold(
                    new FreeShippingThreshold('CZ', $price),
                ),
            ],
            [
                'installment',
                static fn(Item $item, Price $price): Installment => $item->installment = new Installment(6, $price),
            ],
            [
                'installment',
                static fn(Item $item, Price $price): Installment => $item->installment = new Installment(
                    6,
                    $czk,
                    $price,
                ),
            ],
            [
                'loyalty_program',
                static fn(Item $item, Price $price) => $item->addLoyaltyProgram(new LoyaltyProgram(price: $price)),
            ],
            [
                'minimum_order_value',
                static fn(Item $item, Price $price) => $item->addMinimumOrderValue(new MinimumOrderValue('CZ', $price)),
            ],
            [
                'return',
                static fn(Item $item, Price $price) => $item->addReturnPolicy($return($price, null)),
            ],
            [
                'return',
                static fn(Item $item, Price $price) => $item->addReturnPolicy($return($czk, $price)),
            ],
            [
                'sale_price',
                static fn(Item $item, Price $price): Price => $item->salePrice = $price,
            ],
            [
                'shipping',
                static fn(Item $item, Price $price) => $item->addShipping(new Shipping('CZ', price: $price)),
            ],
            [
                'subscription_cost',
                static fn(Item $item, Price $price): SubscriptionCost => $item->subscriptionCost = new SubscriptionCost(
                    SubscriptionPeriod::MONTH,
                    1,
                    $price,
                ),
            ],
        ];
    }

    /** @return array<string, int> */
    private function limits(): array
    {
        return [
            'additional_image_link' => 10,
            'document_link' => 5,
            'product_detail' => 100,
            'question_and_answer' => 30,
            'related_product' => 30,
            'size_system' => 2,
            'size_type' => 2,
            'variant_option' => 30,
        ];
    }
}
