# Changelog

All notable changes to this project are documented in this file.
The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/)
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.0.0] - 2026-12-02

First release.

### Added

- Composer package `zdenekgebauer/google-merchant-feed`, requires PHP 8.4, `ext-mbstring` and `ext-xmlwriter`.
- Lando environment (WSL2), ECS, Rector, PHPStan (level max), composer-dependency-analyser, Codeception and Infection;
  GitHub Actions build on PHP 8.4 and 8.5.
- Unit tests with 100 % mutation score.
- `Item::$autoPricingMinPrice` written as `g:auto_pricing_min_price`.
- `Destination` cases `CLOUD_RETAIL`, `LOCAL_CLOUD_RETAIL`, `YOUTUBE_AFFILIATE`, `YOUTUBE_MERCHANDISE`.
- Product attributes `g:certification` (`Certification`), `g:warranty` (`Warranty`, `WarrantyUnit`), `g:video_link`,
  `g:document_link`, `g:item_group_title`, `g:variant_option` (`VariantOption`), `g:related_product`
  (`RelatedProduct`, `RelationshipType`, `IdentifierType`), `g:question_and_answer` (`QuestionAndAnswer`) and
  `g:popularity_rank`.
- Shipping and returns attributes `g:free_shipping_threshold` (`FreeShippingThreshold`), `g:minimum_order_value`
  (`MinimumOrderValue`, `Surface`), `g:return` (`ReturnPolicy` and its enums), `g:return_policy_label`,
  `g:shipping_handling_business_days` and `g:shipping_transit_business_days` (`Weekday`, single-letter codes joined by
  `;`); `Shipping` gains the business days and `loyalty_program_label` / `loyalty_tier_label`.
- `Feed::add()` throws `InvalidArgumentException` when an item exceeds a repeat limit of the specification
  (10 additional images, 5 document links, 100 product details, 30 variant options, related products and questions,
  2 size types and size systems), is a preorder without `availability_date`, has a product dimension outside 1–3000,
  a product weight outside 0–2000 or a popularity rank outside 0–100, sets only some shipping dimensions or mixes their
  units, has empty or duplicate business days, has an invalid return policy, sets more than one of `region`,
  `postal_code`, `location_id` and `location_group_name` in one shipping group, or has a price in another currency
  than `price`.
- `tests/Support/Data/feed-sample.xml`, a realistic sample feed for an upload to a test Merchant Center account.

### Fixed

- Long values are cut by characters, not bytes, so a multibyte character is never split into invalid UTF-8.
- `]]>` inside a CDATA value no longer breaks the XML.
- Prices are written with two decimal places (`1234.50 CZK`), never in exponent notation.
- `Item::addShipping()` and `Item::addProductDetail()` keep several entries for the same country or attribute name;
  `removeShipping()` and `removeProductDetail()` remove all of them.
- `UnitMeasure` accepts any positive quantity (`750ml`) for `g:unit_pricing_measure`; `Feed::add()` rejects an
  unsupported `g:unit_pricing_base_measure`.
- The exception for a feed that is not open names the `open()` method.

### Changed

- `Item::$installment` is an `Installment` (`months`, `amount`, optional `downpayment` and `CreditType`) instead of a
  `Price`; `g:installment` is written as a group.
- `LoyaltyPoints` and `Item::$loyaltyPoints` are replaced by `LoyaltyProgram` and `Item::addLoyaltyProgram()`, written
  as repeatable `g:loyalty_program`; the standalone `g:loyalty_points` is no longer written.
- `SubscriptionCost` takes a `SubscriptionPeriod` enum (`MONTH`, `WEEK`, `YEAR`) instead of the `PERIOD_*` constants
  and is a readonly class.
- `Item::$sizeType` and `Item::$sizeSystem` are replaced by `Item::setSizeTypes()` and `Item::setSizeSystems()`, which
  take up to two values each.

### Removed

- `Destination::BUY_ON_GOOGLE_LISTINGS` — no longer a supported destination.
- `Tax`, `Item::setTaxes()`, `Item::getTaxes()` and `Item::$taxCategory` — the specification no longer defines
  `g:tax` and `g:tax_category`; tax is part of the price.
- `Item::$transitTimeLabel` and `Item::$canonicalLink` — the specification no longer defines `g:transit_time_label`
  and `g:canonical_link`.

[1.0.0]: https://github.com/zdenekgebauer/google-merchant-feed/releases/tag/1.0.0
