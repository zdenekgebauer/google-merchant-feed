<?php

declare(strict_types=1);

namespace ZdenekGebauer\GoogleMerchantFeed;

use Codeception\Test\Unit;
use Tests\Support\UnitTester;
use Tests\Support\WritesFeed;

class FeedTest extends Unit
{
    use WritesFeed;

    protected UnitTester $tester;

    public function testAddAcceptsUppercaseScheme(): void
    {
        $item = $this->createItem();
        $item->link = 'HTTPS://example.org/product';
        $item->imageLink = 'Http://example.org/img.jpg';
        $xpath = $this->writeFeed($item);
        $this->tester->assertSame('HTTPS://example.org/product', $this->value($xpath, 'link'));
        $this->tester->assertSame('Http://example.org/img.jpg', $this->value($xpath, 'g:image_link'));
    }

    public function testAddRejectsInvalidPrice(): void
    {
        foreach ([0.0, -1.0, INF, NAN] as $amount) {
            $item = $this->createItem();
            $item->price = new Price($amount, 'CZK');
            $this->assertAddThrows($item, 'price must be a finite number greater than zero');
        }
    }

    public function testAddRejectsInvalidUnitPricingBaseMeasure(): void
    {
        $item = $this->createItem();
        $item->unitPricingBaseMeasure = new UnitMeasure(3, UnitMeasure::L);
        $this->assertAddThrows($item, 'unit_pricing_base_measure is not supported: 3l');
    }

    public function testAddRejectsInvalidUrl(): void
    {
        $invalidUrls = [
            '',
            'ftp://example.org/',
            'xhttps://example.org/',
            'example.org/',
            'https://example.org/a b',
            'https://example.org/příliš',
            "https://example.org/\t",
        ];
        $message = ' must be an http(s) URL without spaces or non-ASCII characters: ';
        foreach ($invalidUrls as $url) {
            if ($url !== '') {
                $item = $this->createItem();
                $item->link = $url;
                $this->assertAddThrows($item, 'link' . $message . $url);
            }

            $item = $this->createItem();
            $item->imageLink = $url;
            $this->assertAddThrows($item, 'image_link' . $message . $url);

            $item = $this->createItem();
            $item->setAdditionalImageLinks(['https://example.org/ok.jpg', $url]);
            $this->assertAddThrows($item, 'additional_image_link' . $message . $url);
        }
    }

    public function testAddRejectsMissingRequiredValues(): void
    {
        foreach (['id', 'title', 'description', 'link'] as $property) {
            $item = $this->createItem();
            $item->{$property} = '';
            $this->assertAddThrows($item, $property . ' is required');
        }
    }

    public function testAddRequiresOpen(): void
    {
        $this->tester->expectThrowable(
            new \LogicException('output file is not set, call method open'),
            function (): void {
                new Feed()->add($this->createItem());
            },
        );
    }

    public function testBooleans(): void
    {
        $item = $this->createItem();
        foreach ([[true, 'yes'], [false, 'no']] as [$value, $expected]) {
            $item->adult = $value;
            $item->identifierExists = $value;
            $item->isBundle = $value;
            $xpath = $this->writeFeed($item);
            foreach (['g:adult', 'g:identifier_exists', 'g:is_bundle'] as $path) {
                $this->tester->assertSame($expected, $this->value($xpath, $path), $path);
            }
        }
    }

    public function testCloseRequiresOpen(): void
    {
        $feed = $this->openFeed();
        $feed->close();
        $this->tester->expectThrowable(
            new \LogicException('output file is not set, call method open'),
            static function () use ($feed): void {
                $feed->close();
            },
        );
    }

    public function testCutsLongValues(): void
    {
        $item = $this->createItem();
        $item->id = str_repeat('i', 60);
        $item->title = str_repeat('t', 160);
        $item->description = str_repeat('d', 5_010);
        $item->setAdditionalImageLinks(['https://example.org/' . str_repeat('a', 2_000)]);
        $item->productType = str_repeat('p', 760);
        $item->brand = str_repeat('b', 80);
        $item->setGtins([str_repeat('1', 20)]);
        $item->mpn = str_repeat('m', 80);
        $item->color = str_repeat('c', 110);
        $item->material = str_repeat('m', 210);
        $item->pattern = str_repeat('p', 110);
        $item->size = str_repeat('s', 110);
        $item->itemGroupId = str_repeat('g', 60);
        $item->addProductDetail(new ProductDetail(str_repeat('n', 150), str_repeat('v', 1_010)));
        $item->setProductHighlights([str_repeat('h', 160), 'second']);
        $item->adsRedirect = 'https://example.org/' . str_repeat('r', 2_000);
        $item->customLabel0 = str_repeat('0', 110);
        $item->customLabel1 = str_repeat('1', 110);
        $item->customLabel2 = str_repeat('2', 110);
        $item->customLabel3 = str_repeat('3', 110);
        $item->customLabel4 = str_repeat('4', 110);
        $item->setPromotionIds([str_repeat('p', 60)]);
        $item->lifestyleImageLink = 'https://example.org/' . str_repeat('l', 2_000);
        $item->shortTitle = str_repeat('s', 160);
        $item->externalSellerId = str_repeat('e', 60);
        $item->shippingLabel = str_repeat('s', 110);

        $xpath = $this->writeFeed($item);
        $lengths = [
            'g:id' => 50,
            'title' => 150,
            'description' => 5_000,
            'g:additional_image_link' => 2_000,
            'g:product_type' => 750,
            'g:brand' => 70,
            'g:gtin' => 14,
            'g:mpn' => 70,
            'g:color' => 100,
            'g:material' => 200,
            'g:pattern' => 100,
            'g:size' => 100,
            'g:item_group_id' => 50,
            'g:product_detail/g:attribute_name' => 140,
            'g:product_detail/g:attribute_value' => 1_000,
            'g:product_highlight[1]' => 150,
            'g:ads_redirect' => 2_000,
            'g:custom_label_0' => 100,
            'g:custom_label_1' => 100,
            'g:custom_label_2' => 100,
            'g:custom_label_3' => 100,
            'g:custom_label_4' => 100,
            'g:promotion_id' => 50,
            'g:lifestyle_image_link' => 2_000,
            'g:short_title' => 150,
            'g:external_seller_id' => 50,
            'g:shipping_label' => 100,
        ];
        foreach ($lengths as $path => $length) {
            $this->tester->assertSame($length, mb_strlen($this->value($xpath, $path)), $path);
        }
    }

    public function testCutsMultibyteValuesByCharacters(): void
    {
        $item = $this->createItem();
        $item->title = str_repeat('a', 149) . 'čřž';
        $item->color = str_repeat('ř', 110);

        $xpath = $this->writeFeed($item);
        $this->tester->assertSame(str_repeat('a', 149) . 'č', $this->value($xpath, 'title'));
        $this->tester->assertSame(str_repeat('ř', 100), $this->value($xpath, 'g:color'));
    }

    public function testEscapesCdataEndMarker(): void
    {
        foreach (['a ]]> b', ']]>', ']]>]]>', 'x]]]>y'] as $value) {
            $item = $this->createItem();
            $item->description = $value;
            $item->brand = 'brand ' . $value;
            $xpath = $this->writeFeed($item);
            $this->tester->assertSame($value, $this->value($xpath, 'description'));
            $this->tester->assertSame('brand ' . $value, $this->value($xpath, 'g:brand'));
        }
        $this->tester->assertStringContainsString(
            '<description><![CDATA[x]]]]]><![CDATA[>y]]></description>',
            (string)file_get_contents($this->file),
        );
    }

    public function testFlushesToFileAfter1000Items(): void
    {
        $feed = $this->openFeed();
        for ($i = 1; $i <= 1000; $i++) {
            $feed->add($this->createItem());
        }
        clearstatcache();
        $this->tester->assertSame(0, filesize($this->file));

        $feed->add($this->createItem());
        clearstatcache();
        $this->tester->assertGreaterThan(0, filesize($this->file));

        $feed->close();
        $this->tester->assertSame(1001, $this->query($this->loadFeed(), '/rss/channel/item')->length);
    }

    public function testFullItem(): void
    {
        $xpath = $this->writeFeed($this->createFullItem());
        $this->tester->assertSame(
            (string)file_get_contents(__DIR__ . '/../Support/Data/feed.xml'),
            (string)file_get_contents($this->file),
        );
        foreach (['g:canonical_link', 'g:tax', 'g:tax_category', 'g:transit_time_label'] as $removed) {
            $this->tester->assertSame(0, $this->query($xpath, '//' . $removed)->length, $removed);
        }
    }

    public function testMinimalItem(): void
    {
        $this->writeFeed($this->createItem());

        $expected = <<<'XML'
            <?xml version="1.0" encoding="UTF-8"?>
            <rss version="2.0" xmlns:g="http://base.google.com/ns/1.0">
              <channel>
                <title>Shop</title>
                <link>https://example.org/</link>
                <description>Products &amp; more</description>
                <item>
                  <g:id>item-1</g:id>
                  <title><![CDATA[Product title]]></title>
                  <description><![CDATA[Description]]></description>
                  <link>https://example.org/product</link>
                  <g:image_link>https://example.org/img.jpg</g:image_link>
                  <g:availability>in_stock</g:availability>
                  <g:price>1234.50 CZK</g:price>
                </item>
              </channel>
            </rss>

            XML;
        $this->tester->assertSame($expected, (string)file_get_contents($this->file));
    }

    public function testOpenTruncatesFile(): void
    {
        file_put_contents($this->file, 'previous content');
        $feed = $this->openFeed();
        $this->tester->assertSame('', file_get_contents($this->file));
        $feed->close();
        $this->tester->assertSame(0, $this->query($this->loadFeed(), '/rss/channel/item')->length);
    }

    public function testPositiveValuesOnly(): void
    {
        $item = $this->createItem();
        $shipping = new Shipping('CZ');
        $item->addShipping($shipping);
        $names = ['g:multipack', 'g:max_handling_time', 'g:min_handling_time'];
        $shippingNames = ['g:min_handling_time', 'g:max_handling_time', 'g:min_transit_time', 'g:max_transit_time'];
        foreach ([0, -1] as $value) {
            $item->multiPack = $value;
            $item->maxHandlingTime = $value;
            $item->minHandlingTime = $value;
            $shipping->minHandlingTime = $value;
            $shipping->maxHandlingTime = $value;
            $shipping->minTransitTime = $value;
            $shipping->maxTransitTime = $value;
            $xpath = $this->writeFeed($item);
            foreach ($names as $name) {
                $this->tester->assertSame(0, $this->query($xpath, '/rss/channel/item/' . $name)->length, $name);
            }
            foreach ($shippingNames as $name) {
                $this->tester->assertSame(0, $this->query($xpath, '//g:shipping/' . $name)->length, $name);
            }
        }
    }

    public function testSalePriceEffectiveDateNeedsBothDates(): void
    {
        $item = $this->createItem();
        $item->salePriceEffectiveDateStart = new \DateTimeImmutable('2026-01-01T00:00:00+01:00');
        $startOnly = $this->writeFeed($item);
        $this->tester->assertSame(0, $this->query($startOnly, '//g:sale_price_effective_date')->length);

        $item->salePriceEffectiveDateStart = null;
        $item->salePriceEffectiveDateEnd = new \DateTimeImmutable('2026-01-31T23:59:59+01:00');
        $endOnly = $this->writeFeed($item);
        $this->tester->assertSame(0, $this->query($endOnly, '//g:sale_price_effective_date')->length);
    }

    public function testStripsTagsFromDescription(): void
    {
        $item = $this->createItem();
        $item->description = '<p>Bold <b>text</b> & more</p>';
        $this->tester->assertSame('Bold text & more', $this->value($this->writeFeed($item), 'description'));
    }

    private function createFullItem(): Item
    {
        $item = $this->createItem();
        $item->setAdditionalImageLinks(['https://example.org/img2.jpg?a=1&b=2', 'https://example.org/img3.jpg']);
        $item->videoLink = 'https://example.org/video.mp4';
        $item->mobileLink = 'https://m.example.org/product';
        $item->warranty = new Warranty(3, WarrantyUnit::YEAR);
        $item->availability = Availability::PREORDER;
        $item->availabilityDate = new \DateTimeImmutable('2026-12-01T08:00:00+01:00');
        $item->costOfGoodsSold = new Price(800, 'CZK');
        $item->expirationDate = new \DateTimeImmutable('2027-01-31T00:00:00+01:00');
        $item->salePrice = new Price(999.9, 'CZK');
        $item->salePriceEffectiveDateStart = new \DateTimeImmutable('2026-12-01T00:00:00+01:00');
        $item->salePriceEffectiveDateEnd = new \DateTimeImmutable('2026-12-24T23:59:59+01:00');
        $item->unitPricingMeasure = new UnitMeasure(750, UnitMeasure::ML);
        $item->unitPricingBaseMeasure = new UnitMeasure(100, UnitMeasure::ML);
        $item->installment = new Installment(6, new Price(100, 'CZK'), new Price(500, 'CZK'), CreditType::FINANCE);
        $item->subscriptionCost = new SubscriptionCost(SubscriptionPeriod::MONTH, 12, new Price(350, 'CZK'));
        $item->addLoyaltyProgram(
            new LoyaltyProgram(
                'club',
                'gold',
                new Price(1100, 'CZK'),
                10,
                new \DateTimeImmutable('2026-12-01T00:00:00+01:00'),
                new \DateTimeImmutable('2026-12-31T23:59:59+01:00'),
                'members',
            ),
        );
        $item->autoPricingMinPrice = new Price(900, 'CZK');
        $item->googleProductCategory = 'Electronics > Communications > Telephony > Mobile Phones';
        $item->productType = 'Phones > Smartphones';
        $item->brand = 'Brand & Co.';
        $item->setGtins(['8594000000001', '8594000000002']);
        $item->mpn = 'MPN-1';
        $item->identifierExists = true;
        $item->condition = Condition::REFURBISHED;
        $item->adult = false;
        $item->multiPack = 6;
        $item->isBundle = true;
        $item->energyEfficiencyClass = EnergyClass::A_PLUS_1;
        $item->minEnergyEfficiencyClass = EnergyClass::G;
        $item->maxEnergyEfficiencyClass = EnergyClass::A_PLUS_3;
        $item->ageGroup = AgeGroup::ADULT;
        $item->color = 'black';
        $item->gender = Gender::UNISEX;
        $item->material = 'aluminium';
        $item->pattern = 'striped';
        $item->size = 'XL';
        $item->setSizeTypes([SizeType::REGULAR]);
        $item->setSizeSystems([SizeSystem::EU]);
        $item->itemGroupId = 'group-1';
        $item->itemGroupTitle = 'Phone';
        $item->addVariantOption(new VariantOption('Colour', 'black'));
        $item->addVariantOption(new VariantOption('Memory', '128 GB'));
        $item->addCertification(new Certification('123456'));
        $item->setDocumentLinks(['https://example.org/manual.pdf']);
        $item->popularityRank = 42.5;
        $item->addQuestionAndAnswer(new QuestionAndAnswer('Is it waterproof?', 'Yes, IP68.'));
        $item->addRelatedProduct(new RelatedProduct(RelationshipType::ACCESSORY, IdentifierType::ID, 'case-1'));
        $item->productLength = new Dimension(15);
        $item->productWidth = new Dimension(7.5);
        $item->productHeight = new Dimension(1, Dimension::IN);
        $item->productWeight = new Weight(0.2);
        $item->addProductDetail(new ProductDetail('Display size', 6.2, 'Display'));
        $item->addProductDetail(new ProductDetail('Memory', 128));
        $item->setProductHighlights(['Fast charging', 'Waterproof']);
        $item->adsRedirect = 'https://example.org/ads';
        $item->customLabel0 = 'label 0';
        $item->customLabel1 = 'label 1';
        $item->customLabel2 = 'label 2';
        $item->customLabel3 = 'label 3';
        $item->customLabel4 = 'label 4';
        $item->setPromotionIds(['PROMO1', 'PROMO2']);
        $item->lifestyleImageLink = 'https://example.org/lifestyle.jpg';
        $item->shortTitle = 'Short';
        $item->externalSellerId = 'seller-1';
        $item->setExcludedDestinations([Destination::DISPLAY_ADS]);
        $item->setIncludedDestinations([Destination::SHOPPING_ADS, Destination::FREE_LISTINGS]);
        $item->setShoppingAdsExcludedCountries(['DE', 'AT']);
        $item->pause = Pause::ADS;
        $item->addShipping($this->createFullShipping());
        $item->addShipping(new Shipping('SK', 'Standard', new Price(120, 'CZK')));
        $item->shippingLabel = 'oversized';
        $item->shippingWeight = new Weight(1.5);
        $item->shippingLength = new Dimension(30);
        $item->shippingWidth = new Dimension(20);
        $item->shippingHeight = new Dimension(10);
        $item->shipsFromCountry = 'CZ';
        $item->maxHandlingTime = 3;
        $item->minHandlingTime = 1;
        $item->shippingTransitBusinessDays = [Weekday::MONDAY, Weekday::SATURDAY];
        $item->shippingHandlingBusinessDays = [Weekday::THURSDAY, Weekday::SUNDAY];
        $item->addFreeShippingThreshold(new FreeShippingThreshold('CZ', new Price(1500, 'CZK')));
        $item->addMinimumOrderValue(
            new MinimumOrderValue('CZ', new Price(200, 'CZK'), 'Express', Surface::ONLINE_LOCAL),
        );
        $item->addReturnPolicy(
            new ReturnPolicy(
                'CZ',
                ReturnItemCondition::LIKE_NEW,
                [ReturnMethod::BY_MAIL, ReturnMethod::DROP_OFF_LOCATION],
                new Price(99, 'CZK'),
                ReturnWindowType::FINITE_RETURN_WINDOW,
                14,
                [ReturnOutcome::REFUND, ReturnOutcome::STORE_CREDIT],
                ReturnShippingFeeType::DEDUCTED_FROM_REFUND,
                restockingPercentageFee: 10.0,
                policyUrl: 'https://example.org/returns',
            ),
        );
        $item->addReturnPolicy(
            new ReturnPolicy(
                'SK',
                ReturnItemCondition::DEFECTIVE_ONLY,
                [ReturnMethod::AT_A_KIOSK, ReturnMethod::IN_STORE],
                new Price(0, 'CZK'),
                windowDays: 30,
                outcomes: [ReturnOutcome::EXCHANGE],
                shippingFeeType: ReturnShippingFeeType::CUSTOMER_RESPONSIBILITY,
                restockingFee: new Price(50, 'CZK'),
            ),
        );
        $item->returnPolicyLabel = 'standard';
        return $item;
    }

    private function createFullShipping(): Shipping
    {
        $shipping = new Shipping('CZ', 'Express', new Price(99, 'CZK'));
        $shipping->minHandlingTime = 1;
        $shipping->maxHandlingTime = 2;
        $shipping->minTransitTime = 1;
        $shipping->maxTransitTime = 3;
        $shipping->transitBusinessDays = [Weekday::MONDAY, Weekday::TUESDAY, Weekday::WEDNESDAY];
        $shipping->handlingBusinessDays = [Weekday::MONDAY, Weekday::FRIDAY];
        $shipping->loyaltyProgramLabel = 'club';
        $shipping->loyaltyTierLabel = 'gold';
        return $shipping;
    }
}
