<?php

declare(strict_types=1);

namespace ZdenekGebauer\GoogleMerchantFeed;

use Codeception\Test\Unit;
use Tests\Support\UnitTester;

class ItemTest extends Unit
{
    protected UnitTester $tester;

    public function testListSetters(): void
    {
        $item = $this->createItem();
        $item->setAdditionalImageLinks(['https://example.org/2.jpg']);
        $item->setExcludedDestinations([Destination::DISPLAY_ADS]);
        $item->setGtins(['8594000000001']);
        $item->setIncludedDestinations([Destination::SHOPPING_ADS]);
        $item->setShoppingAdsExcludedCountries(['DE']);

        $this->tester->assertSame(['https://example.org/2.jpg'], $item->getAdditionalImageLinks());
        $this->tester->assertSame([Destination::DISPLAY_ADS], $item->getExcludedDestinations());
        $this->tester->assertSame(['8594000000001'], $item->getGtins());
        $this->tester->assertSame([Destination::SHOPPING_ADS], $item->getIncludedDestinations());
        $this->tester->assertSame(['DE'], $item->getShoppingAdsExcludedCountries());
    }

    public function testProductDetails(): void
    {
        $item = $this->createItem();
        $color = new ProductDetail('color', 'red', 'General');
        $colorDisplay = new ProductDetail('color', 'black', 'Display');
        $weight = new ProductDetail('weight', 1.5);
        $item->addProductDetail($color);
        $item->addProductDetail($weight);
        $item->addProductDetail($colorDisplay);
        $this->tester->assertSame([$color, $weight, $colorDisplay], $item->getProductDetails());

        $item->removeProductDetail('color');
        $this->tester->assertSame([$weight], $item->getProductDetails());

        $item->removeProductDetail('missing');
        $this->tester->assertSame([$weight], $item->getProductDetails());
    }

    public function testSetProductHighlights(): void
    {
        $item = $this->createItem();
        $item->setProductHighlights([' first ', '', '  ', 'second']);
        $this->tester->assertSame(['first', 'second'], $item->getProductHighlights());

        $item->setProductHighlights([]);
        $this->tester->assertSame([], $item->getProductHighlights());

        $highlights = array_map(static fn(int $index): string => 'highlight ' . $index, range(1, 100));
        $item->setProductHighlights($highlights);
        $this->tester->assertSame($highlights, $item->getProductHighlights());
    }

    public function testSetProductHighlightsRejectsInvalidCount(): void
    {
        $invalid = [['one', ' '], array_map(static fn(int $index): string => 'h' . $index, range(1, 101))];
        foreach ($invalid as $highlights) {
            $item = $this->createItem();
            $this->tester->expectThrowable(
                new \InvalidArgumentException('Allowed 2 - 100 items or zero'),
                static function () use ($item, $highlights): void {
                    $item->setProductHighlights($highlights);
                },
            );
        }
    }

    public function testSetPromotionIds(): void
    {
        $item = $this->createItem();
        $item->setPromotionIds([' a ', '', 'b']);
        $this->tester->assertSame(['a', 'b'], $item->getPromotionIds());

        $promotionIds = array_map(static fn(int $index): string => 'p' . $index, range(1, 10));
        $item->setPromotionIds([...$promotionIds, ' ']);
        $this->tester->assertSame($promotionIds, $item->getPromotionIds());

        $this->tester->expectThrowable(
            new \InvalidArgumentException('Allowed max 10 items'),
            static function () use ($item, $promotionIds): void {
                $item->setPromotionIds([...$promotionIds, 'p11']);
            },
        );
    }

    public function testShippings(): void
    {
        $item = $this->createItem();
        $standard = new Shipping('CZ', 'Standard', new Price(99, 'CZK'));
        $express = new Shipping('CZ', 'Express', new Price(199, 'CZK'));
        $slovakia = new Shipping('SK', 'Standard', new Price(4, 'EUR'));
        $item->addShipping($standard);
        $item->addShipping($slovakia);
        $item->addShipping($express);
        $this->tester->assertSame([$standard, $slovakia, $express], $item->getShippings());

        $item->removeShipping('CZ');
        $this->tester->assertSame([$slovakia], $item->getShippings());

        $item->removeShipping('DE');
        $this->tester->assertSame([$slovakia], $item->getShippings());
    }

    private function createItem(): Item
    {
        return new Item(
            'item-1',
            'Title',
            'Description',
            'https://example.org/product',
            'https://example.org/img.jpg',
            new Price(100, 'CZK'),
        );
    }
}
