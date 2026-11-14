<?php

declare(strict_types=1);

namespace ZdenekGebauer\GoogleMerchantFeed;

use Codeception\Test\Unit;
use Tests\Support\UnitTester;
use Tests\Support\WritesFeed;

// feed-sample.xml is meant for an upload to a test Merchant Center account, so it holds only values Google accepts
class FeedSampleTest extends Unit
{
    use WritesFeed;

    protected UnitTester $tester;

    public function testMerchantCenterSample(): void
    {
        $feed = new Feed();
        $feed->open($this->file, 'Feed test', 'https://example.org/', 'Sample product feed');
        foreach (['M', 'L'] as $size) {
            $feed->add($this->createShirt($size));
        }
        $feed->add($this->createMug());
        $feed->close();
        $this->tester->assertSame(
            (string)file_get_contents(__DIR__ . '/../Support/Data/feed-sample.xml'),
            (string)file_get_contents($this->file),
        );
    }

    private function addDelivery(Item $item): void
    {
        $czechia = new Shipping('CZ', 'Standard', new Price(89, 'CZK'));
        $czechia->minHandlingTime = 1;
        $czechia->maxHandlingTime = 2;
        $czechia->minTransitTime = 1;
        $czechia->maxTransitTime = 3;
        $item->addShipping($czechia);
        $item->addShipping(new Shipping('SK', 'Standard', new Price(149, 'CZK')));
        $item->addFreeShippingThreshold(new FreeShippingThreshold('CZ', new Price(1500, 'CZK')));
        $item->shipsFromCountry = 'CZ';
        $item->addReturnPolicy(
            new ReturnPolicy(
                'CZ',
                ReturnItemCondition::NEW,
                [ReturnMethod::BY_MAIL],
                new Price(0, 'CZK'),
                ReturnWindowType::FINITE_RETURN_WINDOW,
                14,
                [ReturnOutcome::REFUND],
                ReturnShippingFeeType::CUSTOMER_RESPONSIBILITY,
            ),
        );
    }

    private function createMug(): Item
    {
        $item = new Item(
            'MUG-1',
            'Keramický hrnek 350 ml, modrý',
            'Ručně glazovaný keramický hrnek o objemu 350 ml. Vhodný do myčky i mikrovlnné trouby.',
            'https://example.org/keramicky-hrnek',
            'https://example.org/img/keramicky-hrnek.jpg',
            new Price(290, 'CZK'),
        );
        $item->availability = Availability::IN_STOCK;
        $item->condition = Condition::NEW;
        $item->brand = 'Feed test';
        $item->identifierExists = false;
        $item->googleProductCategory = '2169';
        $item->productType = 'Kuchyně > Hrnky';
        $item->color = 'modrá';
        $item->material = 'keramika';
        $item->salePrice = new Price(249, 'CZK');
        $item->addProductDetail(new ProductDetail('Objem', '350 ml'));
        $item->setProductHighlights(['Vhodný do myčky', 'Vhodný do mikrovlnné trouby']);
        $this->addDelivery($item);
        return $item;
    }

    private function createShirt(string $size): Item
    {
        $item = new Item(
            'SHIRT-1-' . $size,
            'Bavlněné tričko, černé, vel. ' . $size,
            'Pánské tričko z organické bavlny s krátkým rukávem.',
            'https://example.org/bavlnene-tricko?velikost=' . $size,
            'https://example.org/img/bavlnene-tricko.jpg',
            new Price(490, 'CZK'),
        );
        $item->availability = Availability::IN_STOCK;
        $item->condition = Condition::NEW;
        $item->brand = 'Feed test';
        $item->identifierExists = false;
        $item->googleProductCategory = '212';
        $item->productType = 'Oblečení > Trička';
        $item->itemGroupId = 'SHIRT-1';
        $item->ageGroup = AgeGroup::ADULT;
        $item->gender = Gender::MALE;
        $item->color = 'černá';
        $item->size = $size;
        $item->setSizeSystems([SizeSystem::EU]);
        $item->material = 'bavlna';
        $this->addDelivery($item);
        return $item;
    }
}
