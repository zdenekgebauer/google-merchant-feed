# Google Merchant Feed

Create the product XML feed (RSS 2.0) for [Google Merchant Center](https://merchants.google.com/) by the specification  
https://support.google.com/merchants/answer/7052112

## Requirements

- PHP 8.5 or newer
- `ext-mbstring`
- `ext-xmlwriter`

No runtime dependencies beyond that.

## Installation

```
composer require zdenekgebauer/google-merchant-feed
```

## Usage

```php
use ZdenekGebauer\GoogleMerchantFeed\Feed;
use ZdenekGebauer\GoogleMerchantFeed\Item;
use ZdenekGebauer\GoogleMerchantFeed\Price;

$feed = new Feed();
// truncates the file; items are appended to it in batches, so the whole feed never sits in memory
$feed->open('/path/to/google.xml', 'My shop', 'https://example.org/', 'Product feed');

$item = new Item(
    id: 'SKU-123',
    title: 'Samsung Galaxy S25 128 GB',
    description: 'Phone with a 6.2" display',
    link: 'https://example.org/samsung-galaxy-s25',
    imageLink: 'https://example.org/img/s25.jpg',
    price: new Price(19990.0, 'CZK'),
);
$feed->add($item);
// ...add more items

$feed->close();
```

### Prices and tax

The feed has no tax attributes; tax is part of `price` and every other price
(https://support.google.com/merchants/answer/7052209):

- Czechia, the EU and most other countries — the price **includes** VAT.
- The US and Canada — the price **excludes** any tax; tax is shown at checkout.

### Countries and currencies

All prices of one item — `price`, `sale_price`, shipping, returns, installments and the rest — must be in one
currency; `Feed::add()` throws an exception otherwise. The landing page (`link`) must show the same price in the same
currency as the feed.

- **One feed per country and currency** (recommended when the shop has its own prices per country, e.g. CZK for
  Czechia and EUR for Slovakia): open a separate `Feed` for each file, write texts in the language of the country and
  only the `Shipping` of that country, and add each file to Merchant Center as its own data source with that country
  as the target. The same item `id` may appear in several feeds.
- **One feed with currency conversion** (a quick way to reach another country in the same language): write the feed
  in one currency, add more target countries to the data source and Google shows converted, approximate prices; the
  shipping of every country stays in the feed currency.

An item with `installment` may target only one country — neither its `Shipping` nor the target countries of the data
source may name another one. Write installments only to a feed for one country. The library cannot check this, the
target countries are set in Merchant Center.

```php
foreach (['CZ' => 'CZK', 'SK' => 'EUR'] as $country => $currency) {
    $feed = new Feed();
    $feed->open('/path/to/google-' . strtolower($country) . '.xml', 'My shop', 'https://example.org/', 'Products');
    foreach ($products as $product) {
        $item = new Item(/* texts, link and price of $country in $currency */);
        $item->addShipping(new Shipping($country, 'Standard', new Price($shippingPrice, $currency)));
        $feed->add($item);
    }
    $feed->close();
}
```

### Categories

`Categories::parse()` reads a downloaded Google product taxonomy file and yields the ID and full path of every
category. The library does not download the file; fetch it yourself, e.g. in a scheduled job:

```
https://www.google.com/basepages/producttype/taxonomy-with-ids.<locale>.txt
```

| Language | File |
|---|---|
| Czech | https://www.google.com/basepages/producttype/taxonomy-with-ids.cs-CZ.txt |
| English (US) | https://www.google.com/basepages/producttype/taxonomy-with-ids.en-US.txt |

Other languages follow the same pattern (`de-DE`, `sk-SK`, `pl-PL`, …).

All language files describe the same tree: a category has the same ID, the same parent and the same position in every
language; only the texts are translated. Use the language only for what people read, and the ID for everything else:

- Store and write the numeric ID — `$item->googleProductCategory = '2591';`. Google maps the ID to the category
  regardless of the feed language, and the ID survives a change of the shop language.
- Show the category names in the language of whoever assigns categories, e.g. `cs-CZ` in a Czech administration.
- Translations are not always exact (`3074 Executive Toys` is `Hračky pro dospělé` in Czech, `3253 Officiating
  Uniforms` is `Slavnostní uniformy`). Showing the `en-US` name next to the translated one avoids a wrong choice;
  both files yield the same keys:

```php
use ZdenekGebauer\GoogleMerchantFeed\Categories;

$english = iterator_to_array(new Categories()->parse('/path/to/taxonomy-with-ids.en-US.txt'));
foreach (new Categories()->parse('/path/to/taxonomy-with-ids.cs-CZ.txt') as $id => $path) {
    // 2591 => 'Kancelářské potřeby > … > Opravné laky, pera a pásky' (Office Supplies > … > Correction Fluids, …)
    $label = $path . ' (' . $english[$id] . ')';
}
```

Notes on the files:

- The first line is a comment with the taxonomy version (`# Google_Product_Taxonomy_Version: 2021-09-21`); compare it
  after a download to detect a new taxonomy.
- Lines are sorted alphabetically by the translated path, so the order differs between languages.
- The Czech file contains a few no-break spaces (U+00A0) inside or at the end of names; they are kept in the path.

## Not implemented

These attributes of the specification are not written by the library:

- `structured_title`, `structured_description` — use `title` and `description`
- `handling_cutoff_time`
- `virtual_model_link` — US only
- `maximum_retail_price` — India only
- `carrier_shipping` — Google calculates carrier rates only for Australia, France, Germany, the UK and the US

## License

MIT, see [LICENSE](LICENSE)
