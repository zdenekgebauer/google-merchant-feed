<?php

declare(strict_types=1);

namespace ZdenekGebauer\GoogleMerchantFeed;

use function count;

/**
 * @see https://support.google.com/merchants/answer/7052112
 */
class Feed extends \XMLWriter
{
    private string $file = '';

    private int $itemCounter = 0;

    public function add(Item $item): void
    {
        if ($this->file === '') {
            throw new \LogicException('output file is not set, call method open');
        }

        $this->assertValidItem($item);

        $this->startElement('item');
        $this->writeBasic($item);
        $this->writePrice($item);
        $this->writeCategory($item);
        $this->writeIdentifiers($item);
        $this->writeDetails($item);
        $this->writeVariants($item);
        $this->writeDimensions($item);
        $this->writeProductRelations($item);
        $this->writeCampaigns($item);
        $this->writeDestinations($item);
        $this->writeShipping($item);
        $this->writeReturns($item);
        $this->endElement(); // item
        $this->itemCounter++;
        if ($this->itemCounter > 1000) {
            file_put_contents($this->file, $this->flush(), FILE_APPEND);
            $this->itemCounter = 0;
        }
    }

    public function close(): void
    {
        if ($this->file === '') {
            throw new \LogicException('output file is not set, call method open');
        }

        $this->endElement(); // channel
        $this->endElement(); // rss
        $this->endDocument();

        file_put_contents($this->file, $this->flush(), FILE_APPEND);
        $this->file = '';
    }

    public function open(string $xmlFile, string $title, string $link, string $description): void
    {
        file_put_contents($xmlFile, '');

        $this->file = $xmlFile;
        $this->openMemory();
        $this->startDocument('1.0', 'UTF-8');
        $this->setIndent(true);
        $this->setIndentString('  ');
        $this->startElement('rss');
        $this->writeAttribute('version', '2.0');
        $this->writeAttribute('xmlns:g', 'http://base.google.com/ns/1.0');

        $this->startElement('channel');
        $this->writeElement('title', $title);
        $this->writeElement('link', $link);
        $this->writeElement('description', $description);

        $this->itemCounter = 0;
    }

    private function assertInRange(string $name, ?float $value, float $min, float $max): void
    {
        if ($value !== null && (!($value >= $min) || !($value <= $max))) {
            throw new \InvalidArgumentException($name . ' must be between ' . $min . ' and ' . $max);
        }
    }

    private function assertListLimits(Item $item): void
    {
        $lists = [
            'additional_image_link' => [$item->getAdditionalImageLinks(), 10],
            'document_link' => [$item->getDocumentLinks(), 5],
            'product_detail' => [$item->getProductDetails(), 100],
            'question_and_answer' => [$item->getQuestionsAndAnswers(), 30],
            'related_product' => [$item->getRelatedProducts(), 30],
            'size_system' => [$item->getSizeSystems(), 2],
            'size_type' => [$item->getSizeTypes(), 2],
            'variant_option' => [$item->getVariantOptions(), 30],
        ];
        foreach ($lists as $name => [$values, $limit]) {
            if (count($values) > $limit) {
                throw new \InvalidArgumentException($name . ' allows at most ' . $limit . ' values');
            }
        }
    }

    private function assertRequiredValues(Item $item): void
    {
        foreach ([
            'id' => $item->id,
            'title' => $item->title,
            'description' => $item->description,
        ] as $name => $value) {
            if ($value === '') {
                throw new \InvalidArgumentException($name . ' is required');
            }
        }
        if ($item->link === '') {
            throw new \InvalidArgumentException('link is required');
        }
        if ($item->price->amount <= 0 || !is_finite($item->price->amount)) {
            throw new \InvalidArgumentException('price must be a finite number greater than zero');
        }
        if (
            $item->unitPricingBaseMeasure instanceof UnitMeasure
            && !$item->unitPricingBaseMeasure->isValidBaseMeasure()
        ) {
            throw new \InvalidArgumentException(
                'unit_pricing_base_measure is not supported: ' . $item->unitPricingBaseMeasure->format(),
            );
        }
    }

    /** @param list<Weekday>|null $days */
    private function assertValidBusinessDays(string $name, ?array $days): void
    {
        if ($days !== null && ($days === [] || count(array_unique($days, SORT_REGULAR)) !== count($days))) {
            throw new \InvalidArgumentException($name . ' must name at least one day, each day once');
        }
    }

    private function assertValidCurrencies(Item $item): void
    {
        $currency = $item->price->currency;
        foreach ($this->collectPrices($item) as $name => $prices) {
            foreach ($prices as $price) {
                if ($price instanceof Price && $price->currency !== $currency) {
                    throw new \InvalidArgumentException($name . ' must be in the currency of price: ' . $currency);
                }
            }
        }
    }

    private function assertValidItem(Item $item): void
    {
        $this->assertRequiredValues($item);
        $this->assertValidUrls($item);
        $this->assertListLimits($item);
        $this->assertValidRanges($item);
        $this->assertValidCurrencies($item);
        $this->assertValidShippingDimensions($item);
        $this->assertValidBusinessDays('shipping_handling_business_days', $item->shippingHandlingBusinessDays);
        $this->assertValidBusinessDays('shipping_transit_business_days', $item->shippingTransitBusinessDays);
        foreach ($item->getShippings() as $shipping) {
            $this->assertValidShippingLocation($shipping);
            $this->assertValidBusinessDays('shipping_handling_business_days', $shipping->handlingBusinessDays);
            $this->assertValidBusinessDays('shipping_transit_business_days', $shipping->transitBusinessDays);
        }
        foreach ($item->getReturnPolicies() as $returnPolicy) {
            $this->assertValidReturnPolicy($returnPolicy);
        }
    }

    private function assertValidRanges(Item $item): void
    {
        if ($item->availability === Availability::PREORDER && !$item->availabilityDate instanceof \DateTimeImmutable) {
            throw new \InvalidArgumentException('availability_date is required for preorder');
        }
        $this->assertInRange('product_length', $item->productLength?->quantity, 1, 3_000);
        $this->assertInRange('product_width', $item->productWidth?->quantity, 1, 3_000);
        $this->assertInRange('product_height', $item->productHeight?->quantity, 1, 3_000);
        $this->assertInRange('product_weight', $item->productWeight?->quantity, 0, 2_000);
        $this->assertInRange('popularity_rank', $item->popularityRank, 0, 100);
    }

    private function assertValidReturnPolicy(ReturnPolicy $returnPolicy): void
    {
        if ($returnPolicy->methods === []) {
            throw new \InvalidArgumentException('return requires at least one method');
        }
        $windowType = $returnPolicy->windowType ?? ReturnWindowType::FINITE_RETURN_WINDOW;
        if ($windowType === ReturnWindowType::FINITE_RETURN_WINDOW && $returnPolicy->windowDays === null) {
            throw new \InvalidArgumentException('return with FINITE_RETURN_WINDOW requires window_days');
        }
        if ($returnPolicy->restockingFee instanceof Price && $returnPolicy->restockingPercentageFee !== null) {
            throw new \InvalidArgumentException(
                'return accepts only one of restocking_fee and restocking_percentage_fee',
            );
        }
    }

    private function assertValidShippingDimensions(Item $item): void
    {
        $dimensions = array_filter([$item->shippingLength, $item->shippingWidth, $item->shippingHeight]);
        if ($dimensions === []) {
            return;
        }
        $units = array_unique(array_map(static fn(Dimension $dimension): string => $dimension->unit, $dimensions));
        if (count($dimensions) !== 3 || count($units) !== 1) {
            throw new \InvalidArgumentException(
                'shipping_length, shipping_width and shipping_height must be set together in one unit',
            );
        }
    }

    private function assertValidShippingLocation(Shipping $shipping): void
    {
        $locations = array_filter(
            [$shipping->region, $shipping->postalCode, $shipping->locationId, $shipping->locationGroupName],
            static fn(?string $location): bool => $location !== null,
        );
        if (count($locations) > 1) {
            throw new \InvalidArgumentException(
                'shipping accepts only one of region, postal_code, location_id and location_group_name',
            );
        }
    }

    /** Only http(s) URLs without whitespace, control characters or non-ASCII characters are allowed. */
    private function assertValidUrl(string $name, string $url): void
    {
        if (preg_match('#^https?://#i', $url) !== 1 || preg_match('/[^\x21-\x7E]/', $url) === 1) {
            throw new \InvalidArgumentException(
                $name . ' must be an http(s) URL without spaces or non-ASCII characters: ' . $url,
            );
        }
    }

    private function assertValidUrls(Item $item): void
    {
        $this->assertValidUrl('link', $item->link);
        $this->assertValidUrl('image_link', $item->imageLink);
        foreach ($item->getAdditionalImageLinks() as $link) {
            $this->assertValidUrl('additional_image_link', $link);
        }
        if ($item->videoLink !== null) {
            $this->assertValidUrl('video_link', $item->videoLink);
        }
        foreach ($item->getDocumentLinks() as $link) {
            $this->assertValidUrl('document_link', $link);
        }
    }

    /** @return array<string, list<Price|null>> */
    private function collectPrices(Item $item): array
    {
        $returnFees = array_map(
            static fn(ReturnPolicy $policy): array => [$policy->shippingFee, $policy->restockingFee],
            $item->getReturnPolicies(),
        );
        return [
            'auto_pricing_min_price' => [$item->autoPricingMinPrice],
            'cost_of_goods_sold' => [$item->costOfGoodsSold],
            'free_shipping_threshold' => array_map(
                static fn(FreeShippingThreshold $threshold): Price => $threshold->priceThreshold,
                $item->getFreeShippingThresholds(),
            ),
            'installment' => [$item->installment?->amount, $item->installment?->downpayment],
            'loyalty_program' => array_map(
                static fn(LoyaltyProgram $program): ?Price => $program->price,
                $item->getLoyaltyPrograms(),
            ),
            'minimum_order_value' => array_map(
                static fn(MinimumOrderValue $value): Price => $value->price,
                $item->getMinimumOrderValues(),
            ),
            'return' => array_merge(...$returnFees),
            'sale_price' => [$item->salePrice],
            'shipping' => array_map(static fn(Shipping $shipping): ?Price => $shipping->price, $item->getShippings()),
            'subscription_cost' => [$item->subscriptionCost?->amount],
        ];
    }

    private function cut(string $value, int $maxLength): string
    {
        return mb_substr($value, 0, $maxLength, 'UTF-8');
    }

    private function writeBasic(Item $item): void
    {
        $this->writeElement('g:id', $this->cut($item->id, 50));
        $this->writeElementCData('title', $this->cut($item->title, 150));
        $this->writeElementCData('description', $this->cut(strip_tags($item->description), 5_000));
        $this->writeElement('link', $item->link);
        $this->writeElement('g:image_link', $item->imageLink);
        foreach ($item->getAdditionalImageLinks() as $link) {
            $this->writeElement('g:additional_image_link', $this->cut($link, 2_000));
        }
        $this->writeElementIfNotNull('g:video_link', $item->videoLink, 2_000);
        $this->writeElementIfNotNull('g:mobile_link', $item->mobileLink);
        $this->writeWarranty($item->warranty);
    }

    /** @param list<Weekday>|null $days */
    private function writeBusinessDays(string $name, ?array $days): void
    {
        if ($days !== null) {
            $this->writeElement(
                $name,
                implode(';', array_map(static fn(Weekday $day): string => $day->value, $days)),
            );
        }
    }

    private function writeCampaigns(Item $item): void
    {
        $this->writeElementIfNotNull('g:ads_redirect', $item->adsRedirect, 2_000);
        $this->writeElementCDataIfNotNull('g:custom_label_0', $item->customLabel0, 100);
        $this->writeElementCDataIfNotNull('g:custom_label_1', $item->customLabel1, 100);
        $this->writeElementCDataIfNotNull('g:custom_label_2', $item->customLabel2, 100);
        $this->writeElementCDataIfNotNull('g:custom_label_3', $item->customLabel3, 100);
        $this->writeElementCDataIfNotNull('g:custom_label_4', $item->customLabel4, 100);
        foreach ($item->getPromotionIds() as $promotionId) {
            $this->writeElement('g:promotion_id', $this->cut($promotionId, 50));
        }
        $this->writeElementIfNotNull('g:lifestyle_image_link', $item->lifestyleImageLink, 2_000);
        $this->writeElementIfNotNull('g:short_title', $item->shortTitle, 150);
        $this->writeElementIfNotNull('g:external_seller_id', $item->externalSellerId, 50);
    }

    private function writeCategory(Item $item): void
    {
        $this->writeElementCDataIfNotNull('g:google_product_category', $item->googleProductCategory);
        $this->writeElementCDataIfNotNull('g:product_type', $item->productType, 750);
    }

    private function writeDestinations(Item $item): void
    {
        foreach ($item->getExcludedDestinations() as $excludedDestination) {
            $this->writeElement('g:excluded_destination', $excludedDestination->value);
        }
        foreach ($item->getIncludedDestinations() as $includedDestination) {
            $this->writeElement('g:included_destination', $includedDestination->value);
        }
        foreach ($item->getShoppingAdsExcludedCountries() as $excludedCountry) {
            $this->writeElement('g:shopping_ads_excluded_country', $excludedCountry);
        }
        $this->writeElementIfNotNull('g:pause', $item->pause?->value);
    }

    private function writeDetails(Item $item): void
    {
        $this->writeElementIfNotNull('g:condition', $item->condition?->value);
        $this->writeElementBoolIfNotNull('g:adult', $item->adult);
        $this->writeElementIfPositive('g:multipack', $item->multiPack);
        $this->writeElementBoolIfNotNull('g:is_bundle', $item->isBundle);
        foreach ($item->getCertifications() as $certification) {
            $this->startElement('g:certification');
            $this->writeElement('g:certification_authority', $certification->authority);
            $this->writeElement('g:certification_name', $certification->name);
            $this->writeElement('g:certification_code', $certification->code);
            $this->endElement();
        }
        foreach ($item->getDocumentLinks() as $documentLink) {
            $this->writeElement('g:document_link', $this->cut($documentLink, 2_000));
        }
        $this->writeElementIfNotNull('g:energy_efficiency_class', $item->energyEfficiencyClass?->value);
        $this->writeElementIfNotNull('g:min_energy_efficiency_class', $item->minEnergyEfficiencyClass?->value);
        $this->writeElementIfNotNull('g:max_energy_efficiency_class', $item->maxEnergyEfficiencyClass?->value);
        $this->writeElementIfNotNull('g:age_group', $item->ageGroup?->value);
        $this->writeElementIfNotNull('g:color', $item->color, 100);
        $this->writeElementIfNotNull('g:gender', $item->gender?->value);
        if ($item->popularityRank !== null) {
            $this->writeElement('g:popularity_rank', (string)$item->popularityRank);
        }
    }

    private function writeDimensions(Item $item): void
    {
        $this->writeElementFormatIfNotNull('g:product_length', $item->productLength);
        $this->writeElementFormatIfNotNull('g:product_width', $item->productWidth);
        $this->writeElementFormatIfNotNull('g:product_height', $item->productHeight);
        $this->writeElementFormatIfNotNull('g:product_weight', $item->productWeight);
        foreach ($item->getProductDetails() as $productDetail) {
            $this->startElement('g:product_detail');
            $this->writeElementIfNotNull('g:section_name', $productDetail->sectionName);
            $this->writeElement('g:attribute_name', $this->cut($productDetail->attributeName, 140));
            $this->writeElement('g:attribute_value', $this->cut((string)$productDetail->attributeValue, 1_000));
            $this->endElement();
        }
        foreach ($item->getProductHighlights() as $productHighlight) {
            $this->writeElement('g:product_highlight', $this->cut($productHighlight, 150));
        }
    }

    private function writeElementBoolIfNotNull(string $name, ?bool $content): void
    {
        if ($content !== null) {
            $this->writeElement($name, $content ? 'yes' : 'no');
        }
    }

    private function writeElementCData(string $name, string $content): void
    {
        $this->startElement($name);
        // "]]>" would end the section early, so it is split across two adjacent CDATA sections
        $parts = explode(']]>', $content);
        $last = count($parts) - 1;
        foreach ($parts as $index => $part) {
            $this->writeCdata(($index > 0 ? '>' : '') . $part . ($index < $last ? ']]' : ''));
        }
        $this->endElement();
    }

    private function writeElementCDataIfNotNull(string $name, ?string $content, ?int $maxLength = null): void
    {
        if ($content !== null) {
            $this->writeElementCData($name, $maxLength !== null ? $this->cut($content, $maxLength) : $content);
        }
    }

    private function writeElementDateIfNotNull(string $name, ?\DateTimeImmutable $date): void
    {
        if ($date instanceof \DateTimeImmutable) {
            $this->writeElement($name, $date->format('c'));
        }
    }

    private function writeElementDateRange(
        string $name,
        ?\DateTimeImmutable $start,
        ?\DateTimeImmutable $end,
    ): void {
        if ($start instanceof \DateTimeImmutable && $end instanceof \DateTimeImmutable) {
            $this->writeElement($name, $start->format('c') . '/' . $end->format('c'));
        }
    }

    private function writeElementFormatIfNotNull(string $name, ?Format $content): void
    {
        if ($content instanceof Format) {
            $this->writeElement($name, $content->format());
        }
    }

    private function writeElementIfNotNull(string $name, ?string $content, ?int $maxLength = null): void
    {
        if ($content !== null) {
            $this->writeElement($name, $maxLength !== null ? $this->cut($content, $maxLength) : $content);
        }
    }

    private function writeElementIfPositive(string $name, float|int|null $content): void
    {
        if ($content > 0) {
            $this->writeElement($name, (string)$content);
        }
    }

    private function writeIdentifiers(Item $item): void
    {
        $this->writeElementCDataIfNotNull('g:brand', $item->brand, 70);
        foreach ($item->getGtins() as $gtin) {
            $this->writeElement('g:gtin', $this->cut($gtin, 14));
        }
        $this->writeElementIfNotNull('g:mpn', $item->mpn, 70);
        $this->writeElementBoolIfNotNull('g:identifier_exists', $item->identifierExists);
    }

    private function writeInstallment(?Installment $installment): void
    {
        if (!$installment instanceof Installment) {
            return;
        }
        $this->startElement('g:installment');
        $this->writeElement('g:months', (string)$installment->months);
        $this->writeElementFormatIfNotNull('g:amount', $installment->amount);
        $this->writeElementFormatIfNotNull('g:downpayment', $installment->downpayment);
        $this->writeElementIfNotNull('g:credit_type', $installment->creditType?->value);
        $this->endElement();
    }

    private function writeLoyaltyProgram(LoyaltyProgram $loyaltyProgram): void
    {
        $this->startElement('g:loyalty_program');
        $this->writeElementIfNotNull('g:program_label', $loyaltyProgram->programLabel);
        $this->writeElementIfNotNull('g:tier_label', $loyaltyProgram->tierLabel);
        $this->writeElementFormatIfNotNull('g:price', $loyaltyProgram->price);
        if ($loyaltyProgram->loyaltyPoints !== null) {
            $this->writeElement('g:loyalty_points', (string)$loyaltyProgram->loyaltyPoints);
        }
        $this->writeElementDateRange(
            'g:member_price_effective_date',
            $loyaltyProgram->memberPriceEffectiveDateStart,
            $loyaltyProgram->memberPriceEffectiveDateEnd,
        );
        $this->writeElementIfNotNull('g:shipping_label', $loyaltyProgram->shippingLabel);
        $this->endElement();
    }

    private function writeOrderThresholds(Item $item): void
    {
        foreach ($item->getFreeShippingThresholds() as $threshold) {
            $this->startElement('g:free_shipping_threshold');
            $this->writeElement('g:country', $threshold->country);
            $this->writeElementFormatIfNotNull('g:price_threshold', $threshold->priceThreshold);
            $this->endElement();
        }
        foreach ($item->getMinimumOrderValues() as $minimumOrderValue) {
            $this->startElement('g:minimum_order_value');
            $this->writeElement('g:country', $minimumOrderValue->country);
            $this->writeElementIfNotNull('g:service', $minimumOrderValue->service);
            $this->writeElementIfNotNull('g:surface', $minimumOrderValue->surface?->value);
            $this->writeElementFormatIfNotNull('g:price', $minimumOrderValue->price);
            $this->endElement();
        }
    }

    private function writePrice(Item $item): void
    {
        $this->writeElement('g:availability', $item->availability->value);
        $this->writeElementDateIfNotNull('g:availability_date', $item->availabilityDate);
        $this->writeElementFormatIfNotNull('g:cost_of_goods_sold', $item->costOfGoodsSold);
        $this->writeElementDateIfNotNull('g:expiration_date', $item->expirationDate);
        $this->writeElementFormatIfNotNull('g:price', $item->price);
        $this->writeElementFormatIfNotNull('g:sale_price', $item->salePrice);
        $this->writeElementDateRange(
            'g:sale_price_effective_date',
            $item->salePriceEffectiveDateStart,
            $item->salePriceEffectiveDateEnd,
        );
        $this->writeElementFormatIfNotNull('g:unit_pricing_measure', $item->unitPricingMeasure);
        $this->writeElementFormatIfNotNull('g:unit_pricing_base_measure', $item->unitPricingBaseMeasure);
        $this->writeInstallment($item->installment);
        $this->writeSubscriptionCost($item->subscriptionCost);
        foreach ($item->getLoyaltyPrograms() as $loyaltyProgram) {
            $this->writeLoyaltyProgram($loyaltyProgram);
        }
        $this->writeElementFormatIfNotNull('g:auto_pricing_min_price', $item->autoPricingMinPrice);
    }

    private function writeProductRelations(Item $item): void
    {
        foreach ($item->getQuestionsAndAnswers() as $questionAndAnswer) {
            $this->startElement('g:question_and_answer');
            $this->writeElementCData('g:question', $this->cut($questionAndAnswer->question, 1_000));
            $this->writeElementCData('g:answer', $this->cut($questionAndAnswer->answer, 1_000));
            $this->endElement();
        }
        foreach ($item->getRelatedProducts() as $relatedProduct) {
            $this->startElement('g:related_product');
            $this->writeElement('g:relationship_type', $relatedProduct->relationshipType->value);
            $this->writeElement('g:identifier_type', $relatedProduct->identifierType->value);
            $this->writeElement('g:identifier', $relatedProduct->identifier);
            $this->endElement();
        }
    }

    private function writeReturns(Item $item): void
    {
        foreach ($item->getReturnPolicies() as $returnPolicy) {
            $this->startElement('g:return');
            $this->writeElement('g:country', $returnPolicy->country);
            $this->writeElement('g:item_condition', $returnPolicy->itemCondition->value);
            $this->writeElementIfNotNull('g:window_type', $returnPolicy->windowType?->value);
            if ($returnPolicy->windowDays !== null) {
                $this->writeElement('g:window_days', (string)$returnPolicy->windowDays);
            }
            foreach ($returnPolicy->methods as $method) {
                $this->writeElement('g:method', $method->value);
            }
            foreach ($returnPolicy->outcomes as $outcome) {
                $this->writeElement('g:outcome', $outcome->value);
            }
            $this->writeElementFormatIfNotNull('g:shipping_fee', $returnPolicy->shippingFee);
            $this->writeElementIfNotNull('g:shipping_fee_type', $returnPolicy->shippingFeeType?->value);
            $this->writeElementFormatIfNotNull('g:restocking_fee', $returnPolicy->restockingFee);
            if ($returnPolicy->restockingPercentageFee !== null) {
                $this->writeElement('g:restocking_percentage_fee', (string)$returnPolicy->restockingPercentageFee);
            }
            $this->writeElementIfNotNull('g:policy_url', $returnPolicy->policyUrl);
            $this->endElement();
        }
        $this->writeElementIfNotNull('g:return_policy_label', $item->returnPolicyLabel, 100);
    }

    private function writeShipping(Item $item): void
    {
        foreach ($item->getShippings() as $shipping) {
            $this->writeShippingEntry($shipping);
        }
        $this->writeElementIfNotNull('g:shipping_label', $item->shippingLabel, 100);
        $this->writeElementFormatIfNotNull('g:shipping_weight', $item->shippingWeight);
        $this->writeElementFormatIfNotNull('g:shipping_length', $item->shippingLength);
        $this->writeElementFormatIfNotNull('g:shipping_width', $item->shippingWidth);
        $this->writeElementFormatIfNotNull('g:shipping_height', $item->shippingHeight);
        $this->writeElementIfNotNull('g:ships_from_country', $item->shipsFromCountry);
        $this->writeElementIfPositive('g:max_handling_time', $item->maxHandlingTime);
        $this->writeElementIfPositive('g:min_handling_time', $item->minHandlingTime);
        $this->writeBusinessDays('g:shipping_transit_business_days', $item->shippingTransitBusinessDays);
        $this->writeBusinessDays('g:shipping_handling_business_days', $item->shippingHandlingBusinessDays);
        $this->writeOrderThresholds($item);
    }

    private function writeShippingEntry(Shipping $shipping): void
    {
        $this->startElement('g:shipping');
        $this->writeElement('g:country', $shipping->country);
        $this->writeElementIfNotNull('g:region', $shipping->region);
        $this->writeElementIfNotNull('g:postal_code', $shipping->postalCode);
        $this->writeElementIfNotNull('g:location_id', $shipping->locationId);
        $this->writeElementIfNotNull('g:location_group_name', $shipping->locationGroupName);
        $this->writeElementIfNotNull('g:service', $shipping->service);
        $this->writeElementFormatIfNotNull('g:price', $shipping->price);
        $this->writeElementIfPositive('g:min_handling_time', $shipping->minHandlingTime);
        $this->writeElementIfPositive('g:max_handling_time', $shipping->maxHandlingTime);
        $this->writeElementIfPositive('g:min_transit_time', $shipping->minTransitTime);
        $this->writeElementIfPositive('g:max_transit_time', $shipping->maxTransitTime);
        $this->writeBusinessDays('g:shipping_transit_business_days', $shipping->transitBusinessDays);
        $this->writeBusinessDays('g:shipping_handling_business_days', $shipping->handlingBusinessDays);
        $this->writeElementIfNotNull('g:loyalty_program_label', $shipping->loyaltyProgramLabel);
        $this->writeElementIfNotNull('g:loyalty_tier_label', $shipping->loyaltyTierLabel);
        $this->endElement();
    }

    private function writeSubscriptionCost(?SubscriptionCost $subscriptionCost): void
    {
        if (!$subscriptionCost instanceof SubscriptionCost) {
            return;
        }
        $this->startElement('g:subscription_cost');
        $this->writeElement('g:period', $subscriptionCost->period->value);
        $this->writeElement('g:period_length', (string)$subscriptionCost->periodLength);
        $this->writeElementFormatIfNotNull('g:amount', $subscriptionCost->amount);
        $this->endElement();
    }

    private function writeVariants(Item $item): void
    {
        $this->writeElementCDataIfNotNull('g:material', $item->material, 200);
        $this->writeElementCDataIfNotNull('g:pattern', $item->pattern, 100);
        $this->writeElementCDataIfNotNull('g:size', $item->size, 100);
        foreach ($item->getSizeTypes() as $sizeType) {
            $this->writeElement('g:size_type', $sizeType->value);
        }
        foreach ($item->getSizeSystems() as $sizeSystem) {
            $this->writeElement('g:size_system', $sizeSystem->value);
        }
        $this->writeElementCDataIfNotNull('g:item_group_id', $item->itemGroupId, 50);
        $this->writeElementCDataIfNotNull('g:item_group_title', $item->itemGroupTitle, 150);
        foreach ($item->getVariantOptions() as $variantOption) {
            $this->startElement('g:variant_option');
            $this->writeElementCData('g:name', $this->cut($variantOption->name, 250));
            $this->writeElementCData('g:value', $this->cut($variantOption->value, 250));
            $this->endElement();
        }
    }

    private function writeWarranty(?Warranty $warranty): void
    {
        if (!$warranty instanceof Warranty) {
            return;
        }
        $this->startElement('g:warranty');
        $this->writeElement('g:duration', (string)$warranty->duration);
        $this->writeElement('g:duration_unit', $warranty->unit->value);
        if ($warranty->mileage !== null) {
            $this->writeElement('g:mileage', (string)$warranty->mileage);
        }
        $this->endElement();
    }
}
