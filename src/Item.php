<?php

declare(strict_types=1);

namespace ZdenekGebauer\GoogleMerchantFeed;

use function count;
use function trim;

/**
 * @see https://support.google.com/merchants/answer/7052112
 */
class Item
{
    public ?string $adsRedirect = null;

    public ?bool $adult = null;

    public ?AgeGroup $ageGroup = null;

    public ?Price $autoPricingMinPrice = null;

    public Availability $availability = Availability::IN_STOCK;

    public ?\DateTimeImmutable $availabilityDate = null;

    public ?string $brand = null;

    public ?string $color = null;

    public ?Condition $condition = null;

    public ?Price $costOfGoodsSold = null;

    public ?string $customLabel0 = null;

    public ?string $customLabel1 = null;

    public ?string $customLabel2 = null;

    public ?string $customLabel3 = null;

    public ?string $customLabel4 = null;

    public ?EnergyClass $energyEfficiencyClass = null;

    public ?\DateTimeImmutable $expirationDate = null;

    public ?string $externalSellerId = null;

    public ?Gender $gender = null;

    public ?string $googleProductCategory = null;

    public ?bool $identifierExists = null;

    public ?Installment $installment = null;

    public ?bool $isBundle = null;

    public ?string $itemGroupId = null;

    public ?string $itemGroupTitle = null;

    public ?string $lifestyleImageLink = null;

    public ?string $material = null;

    public ?EnergyClass $maxEnergyEfficiencyClass = null;

    public ?int $maxHandlingTime = null;

    public ?EnergyClass $minEnergyEfficiencyClass = null;

    public ?int $minHandlingTime = null;

    public ?string $mobileLink = null;

    public ?string $mpn = null;

    public int $multiPack = 0;

    public ?string $pattern = null;

    public ?Pause $pause = null;

    public ?float $popularityRank = null;

    public ?Dimension $productHeight = null;

    public ?Dimension $productLength = null;

    public ?string $productType = null;

    public ?Weight $productWeight = null;

    public ?Dimension $productWidth = null;

    public ?string $returnPolicyLabel = null;

    public ?Price $salePrice = null;

    public ?\DateTimeImmutable $salePriceEffectiveDateEnd = null;

    public ?\DateTimeImmutable $salePriceEffectiveDateStart = null;

    /** @var list<Weekday>|null */
    public ?array $shippingHandlingBusinessDays = null;

    public ?Dimension $shippingHeight = null;

    public ?string $shippingLabel = null;

    public ?Dimension $shippingLength = null;

    /** @var list<Weekday>|null */
    public ?array $shippingTransitBusinessDays = null;

    public ?Weight $shippingWeight = null;

    public ?Dimension $shippingWidth = null;

    /** ISO-3166-2 Alpha 2 country codes */
    public ?string $shipsFromCountry = null;

    public ?string $shortTitle = null;

    public ?string $size = null;

    public ?SubscriptionCost $subscriptionCost = null;

    public ?UnitMeasure $unitPricingBaseMeasure = null;

    public ?UnitMeasure $unitPricingMeasure = null;

    public ?string $videoLink = null;

    public ?Warranty $warranty = null;

    /** @var array<string> */
    private array $additionalImageLinks = [];

    /** @var list<Certification> */
    private array $certifications = [];

    /** @var list<string> */
    private array $documentLinks = [];

    /** @var array<Destination> */
    private array $excludedDestinations = [];

    /** @var list<FreeShippingThreshold> */
    private array $freeShippingThresholds = [];

    /** @var array<string> */
    private array $gtins = [];

    /** @var array<Destination> */
    private array $includedDestinations = [];

    /** @var list<LoyaltyProgram> */
    private array $loyaltyPrograms = [];

    /** @var list<MinimumOrderValue> */
    private array $minimumOrderValues = [];

    /** @var list<ProductDetail> */
    private array $productDetails = [];

    /** @var array<string> */
    private array $productHighlights = [];

    /** @var array<string> */
    private array $promotionIds = [];

    /** @var list<QuestionAndAnswer> */
    private array $questionsAndAnswers = [];

    /** @var list<RelatedProduct> */
    private array $relatedProducts = [];

    /** @var list<ReturnPolicy> */
    private array $returnPolicies = [];

    /** @var list<Shipping> */
    private array $shippings = [];

    /** @var array<string> */
    private array $shoppingAdsExcludedCountries = [];

    /** @var list<SizeSystem> */
    private array $sizeSystems = [];

    /** @var list<SizeType> */
    private array $sizeTypes = [];

    /** @var list<VariantOption> */
    private array $variantOptions = [];

    /** @param Price $price price including VAT; for the US and Canada without tax */
    public function __construct(
        public string $id,
        public string $title,
        public string $description,
        public string $link,
        public string $imageLink,
        public Price $price,
    ) {
    }

    public function addCertification(Certification $certification): void
    {
        $this->certifications[] = $certification;
    }

    public function addFreeShippingThreshold(FreeShippingThreshold $freeShippingThreshold): void
    {
        $this->freeShippingThresholds[] = $freeShippingThreshold;
    }

    public function addLoyaltyProgram(LoyaltyProgram $loyaltyProgram): void
    {
        $this->loyaltyPrograms[] = $loyaltyProgram;
    }

    public function addMinimumOrderValue(MinimumOrderValue $minimumOrderValue): void
    {
        $this->minimumOrderValues[] = $minimumOrderValue;
    }

    public function addProductDetail(ProductDetail $productDetail): void
    {
        $this->productDetails[] = $productDetail;
    }

    public function addQuestionAndAnswer(QuestionAndAnswer $questionAndAnswer): void
    {
        $this->questionsAndAnswers[] = $questionAndAnswer;
    }

    public function addRelatedProduct(RelatedProduct $relatedProduct): void
    {
        $this->relatedProducts[] = $relatedProduct;
    }

    public function addReturnPolicy(ReturnPolicy $returnPolicy): void
    {
        $this->returnPolicies[] = $returnPolicy;
    }

    public function addShipping(Shipping $shipping): void
    {
        $this->shippings[] = $shipping;
    }

    public function addVariantOption(VariantOption $variantOption): void
    {
        $this->variantOptions[] = $variantOption;
    }

    /** @return array<string> */
    public function getAdditionalImageLinks(): array
    {
        return $this->additionalImageLinks;
    }

    /** @return list<Certification> */
    public function getCertifications(): array
    {
        return $this->certifications;
    }

    /** @return list<string> */
    public function getDocumentLinks(): array
    {
        return $this->documentLinks;
    }

    /** @return array<Destination> */
    public function getExcludedDestinations(): array
    {
        return $this->excludedDestinations;
    }

    /** @return list<FreeShippingThreshold> */
    public function getFreeShippingThresholds(): array
    {
        return $this->freeShippingThresholds;
    }

    /** @return array<string> */
    public function getGtins(): array
    {
        return $this->gtins;
    }

    /** @return array<Destination> */
    public function getIncludedDestinations(): array
    {
        return $this->includedDestinations;
    }

    /** @return list<LoyaltyProgram> */
    public function getLoyaltyPrograms(): array
    {
        return $this->loyaltyPrograms;
    }

    /** @return list<MinimumOrderValue> */
    public function getMinimumOrderValues(): array
    {
        return $this->minimumOrderValues;
    }

    /** @return list<ProductDetail> */
    public function getProductDetails(): array
    {
        return $this->productDetails;
    }

    /** @return array<string> */
    public function getProductHighlights(): array
    {
        return $this->productHighlights;
    }

    /** @return array<string> */
    public function getPromotionIds(): array
    {
        return $this->promotionIds;
    }

    /** @return list<QuestionAndAnswer> */
    public function getQuestionsAndAnswers(): array
    {
        return $this->questionsAndAnswers;
    }

    /** @return list<RelatedProduct> */
    public function getRelatedProducts(): array
    {
        return $this->relatedProducts;
    }

    /** @return list<ReturnPolicy> */
    public function getReturnPolicies(): array
    {
        return $this->returnPolicies;
    }

    /** @return list<Shipping> */
    public function getShippings(): array
    {
        return $this->shippings;
    }

    /** @return array<string> */
    public function getShoppingAdsExcludedCountries(): array
    {
        return $this->shoppingAdsExcludedCountries;
    }

    /** @return list<SizeSystem> */
    public function getSizeSystems(): array
    {
        return $this->sizeSystems;
    }

    /** @return list<SizeType> */
    public function getSizeTypes(): array
    {
        return $this->sizeTypes;
    }

    /** @return list<VariantOption> */
    public function getVariantOptions(): array
    {
        return $this->variantOptions;
    }

    public function removeProductDetail(string $attributeName): void
    {
        $this->productDetails = array_values(
            array_filter(
                $this->productDetails,
                static fn(ProductDetail $productDetail): bool => $productDetail->attributeName !== $attributeName,
            ),
        );
    }

    public function removeShipping(string $country): void
    {
        $this->shippings = array_values(
            array_filter($this->shippings, static fn(Shipping $shipping): bool => $shipping->country !== $country),
        );
    }

    /** @param array<string> $additionalImageLinks */
    public function setAdditionalImageLinks(array $additionalImageLinks): void
    {
        $this->additionalImageLinks = $additionalImageLinks;
    }

    /** @param list<string> $documentLinks */
    public function setDocumentLinks(array $documentLinks): void
    {
        $this->documentLinks = $documentLinks;
    }

    /** @param array<Destination> $excludedDestinations */
    public function setExcludedDestinations(array $excludedDestinations): void
    {
        $this->excludedDestinations = $excludedDestinations;
    }

    /** @param array<string> $gtins */
    public function setGtins(array $gtins): void
    {
        $this->gtins = $gtins;
    }

    /** @param array<Destination> $includedDestinations */
    public function setIncludedDestinations(array $includedDestinations): void
    {
        $this->includedDestinations = $includedDestinations;
    }

    /** @param array<string> $productHighlights */
    public function setProductHighlights(array $productHighlights): void
    {
        $productHighlights = $this->trimValues($productHighlights);
        $count = count($productHighlights);
        if ($count === 1 || $count > 100) {
            throw new \InvalidArgumentException('Allowed 2 - 100 items or zero');
        }
        $this->productHighlights = $productHighlights;
    }

    /** @param array<string> $promotionIds */
    public function setPromotionIds(array $promotionIds): void
    {
        $promotionIds = $this->trimValues($promotionIds);
        if (count($promotionIds) > 10) {
            throw new \InvalidArgumentException('Allowed max 10 items');
        }
        $this->promotionIds = $promotionIds;
    }

    /** @param array<string> $shoppingAdsExcludedCountries */
    public function setShoppingAdsExcludedCountries(array $shoppingAdsExcludedCountries): void
    {
        $this->shoppingAdsExcludedCountries = $shoppingAdsExcludedCountries;
    }

    /** @param list<SizeSystem> $sizeSystems */
    public function setSizeSystems(array $sizeSystems): void
    {
        $this->sizeSystems = $sizeSystems;
    }

    /** @param list<SizeType> $sizeTypes */
    public function setSizeTypes(array $sizeTypes): void
    {
        $this->sizeTypes = $sizeTypes;
    }

    /**
     * @param array<string> $values
     * @return list<string>
     */
    private function trimValues(array $values): array
    {
        return array_values(
            array_filter(array_map(trim(...), $values), static fn(string $value): bool => $value !== ''),
        );
    }
}
