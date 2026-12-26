# PHP client for barcode lookup, sneaker prices and eBay sold prices

A small PHP package for the [Barcodes.gg](https://barcodes.gg) API. It needs PHP 8.1 or later with cURL, and no other package.

- **Barcode lookup:** from a UPC, EAN or GTIN to the sneaker or streetwear item, its style code and its size.
- **Resale prices per size:** StockX, Alias (GOAT), eBay and ten other marketplaces.
- **eBay sold prices:** what any product sold for on 16 eBay sites, with the median, the units sold and the sell-through.
- **Offline functions:** check digit, GTIN validation and GTIN-14 as a database key. They need no account and send no request.

We run the API, and this package is ours.

The package is not on Packagist yet. Add this repository to your project first:

```sh
composer config repositories.barcodesgg vcs https://github.com/disable-0001/barcodes-gg-php
composer require barcodesgg/sdk
```

## Validate a UPC, EAN or GTIN (offline)

```php
use BarcodesGg\Gtin;

Gtin::isValid('194182854817');      // true
Gtin::checkDigit('400638133393');   // 1
Gtin::toGtin14('194182854817');     // '00194182854817'
```

Keep a barcode as text, never as a number. A number loses the zeros at the front of a UPC.

## Look up a barcode

Make an account on [barcodes.gg](https://barcodes.gg/pricing) and create an API token. A new account has 250 test calls for 7 days, without a payment method.

```php
use BarcodesGg\Client;

$client = new Client(getenv('BARCODES_TOKEN'));

$item = $client->barcode('030888324103');
if ($item === null) {
    // The API has no product for this barcode. Such an answer costs no call.
} else {
    echo $item['product']['product_name'], ' ', $item['product']['product_style_code'],
        ' US ', $item['barcode']['product_size']['us'];
    // Nike Dunk Low Retro White Black Panda DD1391-100 US 7
}
```

## Prices per size

```php
$prices = $client->prices('DD1391-100', ['sites' => 'stockx,alias', 'currency' => 'EUR']);

foreach ($prices['sites'] ?? [] as $site) {
    foreach ($site['sizes'] as $size) {
        $ask = $size['price'] ?? $size['ask'] ?? null;   // Alias uses the key "ask"
        echo "{$site['site']} US {$size['us']}: $ask {$site['currency']}\n";
    }
}
```

`$client->pricesByBarcode($code)` returns only the size that the barcode names. This is useful after a scan of a shoe box.

## eBay sold prices

The search works for every product on eBay, not only for sneakers. You need no eBay developer account.

```php
$sold = $client->sold(['q' => 'lego 75192', 'site' => 'de', 'condition' => 'new', 'min_price' => 400, 'days' => 30]);

echo $sold['summary']['median'], ' ', $sold['summary']['currency'], ', ', $sold['summary']['units_sold'], " units sold\n";
foreach ($sold['results'] as $sale) {
    echo $sale['sold_at'], ' ', $sale['price'], ' ', $sale['title'], "\n";
}
```

The parameters are in the [documentation of the sold search](https://barcodes.gg/guide/docs/api-instructions/sold-search/).

## Other endpoints

`get()` calls each GET endpoint of the [OpenAPI file](https://barcodes.gg/openapi.json):

```php
$history = $client->get('/v2/prices/history/DD1391-100', ['days' => 90]);
```

## Errors

A method returns `null` or an empty array when the API has no result. For every other problem it throws `BarcodesGg\ApiException`.
`getCode()` is the HTTP status:

| Status | Meaning |
|---|---|
| 401, 403 | The token is wrong, or it does not have the ability for this endpoint |
| 422 | A parameter is not valid |
| 429 | Too many requests. Wait for `$e->retryAfter` seconds |
| 503 | The source did not answer. Try again later |
| 0 | No answer came, for example after a timeout |

## Test

```sh
php test.php                        # offline
BARCODES_TOKEN=... php test.php     # also calls the API (4 calls)
```

## Other languages

[Python](https://github.com/disable-0001/barcodes-gg-python), [Ruby](https://github.com/disable-0001/barcodes-gg-ruby), [Go](https://github.com/disable-0001/barcodes-gg-go), [Rust](https://github.com/disable-0001/barcodes-gg-rust), [Dart and Flutter](https://github.com/disable-0001/barcodes-gg-dart), [TypeScript](https://github.com/Murked/barcodes-js-sdk), [Python and Node.js scripts for eBay sold prices](https://github.com/disable-0001/ebay-sold-prices-api), [MCP server for Claude, ChatGPT and Cursor](https://github.com/disable-0001/barcodes-gg-mcp).

MIT license. The marketplace names belong to their owners. Barcodes.gg is not connected to them.
