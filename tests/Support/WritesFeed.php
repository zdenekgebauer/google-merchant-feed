<?php

declare(strict_types=1);

namespace Tests\Support;

use ZdenekGebauer\GoogleMerchantFeed\Feed;
use ZdenekGebauer\GoogleMerchantFeed\Item;
use ZdenekGebauer\GoogleMerchantFeed\Price;

trait WritesFeed
{
    protected UnitTester $tester;

    private string $file = '';

    protected function _after(): void
    {
        if (is_file($this->file)) {
            unlink($this->file);
        }
    }

    protected function _before(): void
    {
        $this->file = (string)tempnam(sys_get_temp_dir(), 'google');
    }

    protected function assertAddThrows(Item $item, string $message): void
    {
        $feed = $this->openFeed();
        $this->tester->expectThrowable(
            new \InvalidArgumentException($message),
            static function () use ($feed, $item): void {
                $feed->add($item);
            },
        );
    }

    /** @return array<string, string> */
    protected function children(\DOMXPath $xpath, string $path): array
    {
        $children = [];
        foreach ($this->query($xpath, '/rss/channel/item/' . $path . '/*') as $node) {
            $children[$node->nodeName] = (string)$node->nodeValue;
        }
        $this->tester->assertSame(1, $this->query($xpath, '/rss/channel/item/' . $path)->length, $path);
        return $children;
    }

    protected function createItem(): Item
    {
        return new Item(
            'item-1',
            'Product title',
            'Description',
            'https://example.org/product',
            'https://example.org/img.jpg',
            new Price(1234.5, 'CZK'),
        );
    }

    protected function loadFeed(): \DOMXPath
    {
        $document = new \DOMDocument();
        $this->tester->assertTrue($document->loadXML((string)file_get_contents($this->file)));
        $xpath = new \DOMXPath($document);
        $xpath->registerNamespace('g', 'http://base.google.com/ns/1.0');
        return $xpath;
    }

    protected function openFeed(): Feed
    {
        $feed = new Feed();
        $feed->open($this->file, 'Shop', 'https://example.org/', 'Products & more');
        return $feed;
    }

    /** @return \DOMNodeList<\DOMNameSpaceNode|\DOMNode> */
    protected function query(\DOMXPath $xpath, string $expression): \DOMNodeList
    {
        $nodes = $xpath->query($expression);
        if ($nodes === false) {
            throw new \LogicException('invalid XPath ' . $expression);
        }
        return $nodes;
    }

    protected function value(\DOMXPath $xpath, string $path): string
    {
        $nodes = $this->query($xpath, '/rss/channel/item/' . $path);
        $this->tester->assertSame(1, $nodes->length, $path);
        return (string)$nodes->item(0)?->nodeValue;
    }

    protected function writeFeed(Item $item): \DOMXPath
    {
        $feed = $this->openFeed();
        $feed->add($item);
        $feed->close();
        return $this->loadFeed();
    }
}
