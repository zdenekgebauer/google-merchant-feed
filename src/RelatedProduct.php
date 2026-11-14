<?php

declare(strict_types=1);

namespace ZdenekGebauer\GoogleMerchantFeed;

readonly class RelatedProduct
{
    public function __construct(
        public RelationshipType $relationshipType,
        public IdentifierType $identifierType,
        public string $identifier,
    ) {
    }
}
