<?php

declare(strict_types=1);

namespace ZdenekGebauer\GoogleMerchantFeed;

class Shipping
{
    /** @var list<Weekday>|null */
    public ?array $handlingBusinessDays = null;

    public ?string $locationGroupName = null;

    public ?string $locationId = null;

    public ?string $loyaltyProgramLabel = null;

    public ?string $loyaltyTierLabel = null;

    public int $maxHandlingTime = 0;

    public int $maxTransitTime = 0;

    public int $minHandlingTime = 0;

    public int $minTransitTime = 0;

    public ?string $postalCode = null;

    public ?string $region = null;

    /** @var list<Weekday>|null */
    public ?array $transitBusinessDays = null;

    public function __construct(public string $country, public ?string $service = null, public ?Price $price = null)
    {
    }
}
