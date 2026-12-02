<?php

declare(strict_types=1);

namespace ZdenekGebauer\GoogleMerchantFeed;

use Codeception\Test\Unit;
use Tests\Support\UnitTester;
use Tests\Support\WritesFeed;

class FeedProductDetailsTest extends Unit
{
    use WritesFeed;

    protected UnitTester $tester;

    public function testCertification(): void
    {
        $item = $this->createItem();
        $item->addCertification(new Certification('123456'));
        $item->addCertification(new Certification('789', 'European_Commission', 'Other'));
        $xpath = $this->writeFeed($item);
        $this->tester->assertSame(
            [
                'g:certification_authority' => 'EC',
                'g:certification_name' => 'EPREL',
                'g:certification_code' => '123456',
            ],
            $this->children($xpath, 'g:certification[1]'),
        );
        $this->tester->assertSame(
            [
                'g:certification_authority' => 'European_Commission',
                'g:certification_name' => 'Other',
                'g:certification_code' => '789',
            ],
            $this->children($xpath, 'g:certification[2]'),
        );
    }

    public function testCutsLongValues(): void
    {
        $item = $this->createItem();
        $item->videoLink = 'https://example.org/' . str_repeat('v', 2_000);
        $item->setDocumentLinks(['https://example.org/' . str_repeat('d', 2_000)]);
        $item->itemGroupTitle = str_repeat('t', 160);
        $item->addVariantOption(new VariantOption(str_repeat('n', 260), str_repeat('v', 260)));
        $item->addQuestionAndAnswer(new QuestionAndAnswer(str_repeat('q', 1_010), str_repeat('a', 1_010)));
        $xpath = $this->writeFeed($item);
        $lengths = [
            'g:video_link' => 2_000,
            'g:document_link' => 2_000,
            'g:item_group_title' => 150,
            'g:variant_option/g:name' => 250,
            'g:variant_option/g:value' => 250,
            'g:question_and_answer/g:question' => 1_000,
            'g:question_and_answer/g:answer' => 1_000,
        ];
        foreach ($lengths as $path => $length) {
            $this->tester->assertSame($length, mb_strlen($this->value($xpath, $path)), $path);
        }
    }

    public function testMediaAndDocumentLinks(): void
    {
        $item = $this->createItem();
        $item->videoLink = 'https://example.org/video.mp4';
        $item->setDocumentLinks(['https://example.org/a.pdf', 'https://example.org/b.pdf']);
        $xpath = $this->writeFeed($item);
        $this->tester->assertSame('https://example.org/video.mp4', $this->value($xpath, 'g:video_link'));
        $this->tester->assertSame('https://example.org/a.pdf', $this->value($xpath, 'g:document_link[1]'));
        $this->tester->assertSame('https://example.org/b.pdf', $this->value($xpath, 'g:document_link[2]'));
    }

    public function testMediaAndDocumentLinksAreValidated(): void
    {
        $message = ' must be an http(s) URL without spaces or non-ASCII characters: ftp://example.org/a';
        $item = $this->createItem();
        $item->videoLink = 'ftp://example.org/a';
        $this->assertAddThrows($item, 'video_link' . $message);

        $item = $this->createItem();
        $item->setDocumentLinks(['https://example.org/ok.pdf', 'ftp://example.org/a']);
        $this->assertAddThrows($item, 'document_link' . $message);
    }

    public function testOptionalValuesAreOmitted(): void
    {
        $xpath = $this->writeFeed($this->createItem());
        $names = [
            'g:certification',
            'g:document_link',
            'g:item_group_title',
            'g:popularity_rank',
            'g:question_and_answer',
            'g:related_product',
            'g:size_system',
            'g:size_type',
            'g:variant_option',
            'g:video_link',
            'g:warranty',
        ];
        foreach ($names as $name) {
            $this->tester->assertSame(0, $this->query($xpath, '//' . $name)->length, $name);
        }
    }

    public function testPopularityRank(): void
    {
        $item = $this->createItem();
        foreach ([[42.5, '42.5'], [0.0, '0'], [100.0, '100']] as [$rank, $expected]) {
            $item->popularityRank = $rank;
            $this->tester->assertSame($expected, $this->value($this->writeFeed($item), 'g:popularity_rank'));
        }
    }

    public function testQuestionAndAnswer(): void
    {
        $item = $this->createItem();
        $item->addQuestionAndAnswer(new QuestionAndAnswer('Is it waterproof?', 'Yes'));
        $this->tester->assertSame(
            [
                'g:question' => 'Is it waterproof?',
                'g:answer' => 'Yes',
            ],
            $this->children($this->writeFeed($item), 'g:question_and_answer'),
        );
    }

    public function testRelatedProducts(): void
    {
        $item = $this->createItem();
        $item->addRelatedProduct(new RelatedProduct(RelationshipType::ACCESSORY, IdentifierType::ID, 'SKU-2'));
        $item->addRelatedProduct(
            new RelatedProduct(RelationshipType::SUBSTITUTE, IdentifierType::GTIN, '8594000000001'),
        );
        $xpath = $this->writeFeed($item);
        $this->tester->assertSame(
            [
                'g:relationship_type' => 'accessory',
                'g:identifier_type' => 'id',
                'g:identifier' => 'SKU-2',
            ],
            $this->children($xpath, 'g:related_product[1]'),
        );
        $this->tester->assertSame(
            [
                'g:relationship_type' => 'substitute',
                'g:identifier_type' => 'gtin',
                'g:identifier' => '8594000000001',
            ],
            $this->children($xpath, 'g:related_product[2]'),
        );
    }

    public function testSizeTypesAndSystems(): void
    {
        $item = $this->createItem();
        $item->setSizeTypes([SizeType::PETITE, SizeType::MATERNITY]);
        $item->setSizeSystems([SizeSystem::EU, SizeSystem::UK]);
        $xpath = $this->writeFeed($item);
        $this->tester->assertSame('petite', $this->value($xpath, 'g:size_type[1]'));
        $this->tester->assertSame('maternity', $this->value($xpath, 'g:size_type[2]'));
        $this->tester->assertSame('EU', $this->value($xpath, 'g:size_system[1]'));
        $this->tester->assertSame('UK', $this->value($xpath, 'g:size_system[2]'));
    }

    public function testVariantAttributes(): void
    {
        $item = $this->createItem();
        $item->itemGroupTitle = 'T-shirt';
        $item->addVariantOption(new VariantOption('colour', 'red'));
        $item->addVariantOption(new VariantOption('size', 'M'));
        $xpath = $this->writeFeed($item);
        $this->tester->assertSame('T-shirt', $this->value($xpath, 'g:item_group_title'));
        $this->tester->assertSame(
            [
                'g:name' => 'colour',
                'g:value' => 'red',
            ],
            $this->children($xpath, 'g:variant_option[1]'),
        );
        $this->tester->assertSame(
            [
                'g:name' => 'size',
                'g:value' => 'M',
            ],
            $this->children($xpath, 'g:variant_option[2]'),
        );
    }

    public function testWarranty(): void
    {
        $item = $this->createItem();
        $item->warranty = new Warranty(3, WarrantyUnit::YEAR);
        $this->tester->assertSame(
            [
                'g:duration' => '3',
                'g:duration_unit' => 'year',
            ],
            $this->children($this->writeFeed($item), 'g:warranty'),
        );

        $item->warranty = new Warranty(24, mileage: 100_000);
        $this->tester->assertSame(
            [
                'g:duration' => '24',
                'g:duration_unit' => 'month',
                'g:mileage' => '100000',
            ],
            $this->children($this->writeFeed($item), 'g:warranty'),
        );
    }
}
