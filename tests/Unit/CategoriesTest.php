<?php

declare(strict_types=1);

namespace ZdenekGebauer\GoogleMerchantFeed;

use Codeception\Test\Unit;
use Tests\Support\UnitTester;

class CategoriesTest extends Unit
{
    protected UnitTester $tester;

    public function testParse(): void
    {
        $categories = iterator_to_array(new Categories()->parse($this->dataFile('taxonomy.txt')));
        $this->tester->assertSame(
            [
                1 => 'Animals & Pet Supplies',
                3237 => 'Animals & Pet Supplies > Live Animals',
                2 => 'Animals & Pet Supplies > Pet Supplies',
                499954 => 'Zvířata > Potřeby',
            ],
            $categories,
        );
    }

    public function testParseKeysAreIntegers(): void
    {
        // iterator_to_array() would turn numeric string keys into integers and hide a missing cast
        $ids = [];
        foreach (new Categories()->parse($this->dataFile('taxonomy.txt')) as $id => $path) {
            $ids[] = $id;
        }
        $this->tester->assertSame([1, 3237, 2, 499954], $ids);
    }

    public function testParseRejectsInvalidLine(): void
    {
        $file = $this->dataFile('taxonomy-invalid.txt');
        $this->tester->expectThrowable(
            new \RuntimeException('invalid line in ' . $file . ': Animals without id'),
            static function () use ($file): void {
                iterator_to_array(new Categories()->parse($file));
            },
        );
    }

    public function testParseRejectsInvalidLines(): void
    {
        $file = (string)tempnam(sys_get_temp_dir(), 'google');
        try {
            $contents = ['x1 - Animals', '1 - Animals' . "\n" . '1x - Animals', ' - Animals', '1 - ', "1 - \xFF"];
            foreach ($contents as $content) {
                file_put_contents($file, $content);
                $this->tester->expectThrowable(
                    \RuntimeException::class,
                    static function () use ($file): void {
                        iterator_to_array(new Categories()->parse($file));
                    },
                );
            }
        } finally {
            unlink($file);
        }
    }

    public function testParseRejectsMissingFile(): void
    {
        $file = $this->dataFile('missing.txt');
        $this->tester->expectThrowable(
            new \RuntimeException('cannot open ' . $file),
            static function () use ($file): void {
                iterator_to_array(new Categories()->parse($file));
            },
        );
    }

    private function dataFile(string $name): string
    {
        return __DIR__ . '/../Support/Data/' . $name;
    }
}
