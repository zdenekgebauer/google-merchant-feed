<?php

declare(strict_types=1);

namespace ZdenekGebauer\GoogleMerchantFeed;

use Codeception\Test\Unit;
use Tests\Support\UnitTester;
use Tests\Support\WritesFeed;

class FeedDestinationsTest extends Unit
{
    use WritesFeed;

    protected UnitTester $tester;

    public function testDestinations(): void
    {
        $item = $this->createItem();
        $item->setExcludedDestinations([Destination::YOUTUBE_AFFILIATE, Destination::YOUTUBE_MERCHANDISE]);
        $item->setIncludedDestinations([Destination::CLOUD_RETAIL, Destination::LOCAL_CLOUD_RETAIL]);
        $xpath = $this->writeFeed($item);
        $this->tester->assertSame('Youtube_affiliate', $this->value($xpath, 'g:excluded_destination[1]'));
        $this->tester->assertSame('Youtube_merchandise', $this->value($xpath, 'g:excluded_destination[2]'));
        $this->tester->assertSame('Cloud_retail', $this->value($xpath, 'g:included_destination[1]'));
        $this->tester->assertSame('Local_cloud_retail', $this->value($xpath, 'g:included_destination[2]'));
    }

    public function testSupportedValues(): void
    {
        $this->tester->assertSame(
            [
                'Cloud_retail',
                'Display_ads',
                'Free_listings',
                'Free_local_listings',
                'Local_cloud_retail',
                'Local_inventory_ads',
                'Shopping_ads',
                'Youtube_affiliate',
                'Youtube_merchandise',
            ],
            array_map(static fn(Destination $destination): string => $destination->value, Destination::cases()),
        );
    }
}
