<?php

// php test.php                        offline checks
// BARCODES_TOKEN=... php test.php     also 5 requests to the API (4 calls)

declare(strict_types=1);

spl_autoload_register(fn (string $class) => require __DIR__ . '/src/' . substr($class, strlen('BarcodesGg\\')) . '.php');

use BarcodesGg\ApiException;
use BarcodesGg\Client;
use BarcodesGg\Gtin;

function check(bool $ok, string $what): void
{
    if (!$ok) {
        fwrite(STDERR, "FAILED: $what\n");
        exit(1);
    }
}

check(Gtin::checkDigit('400638133393') === 1 && Gtin::checkDigit('12x') === null && Gtin::checkDigit('') === null, 'checkDigit');
check(Gtin::isValid('194182854817') && !Gtin::isValid('194182854818') && !Gtin::isValid("194182854817\n") && !Gtin::isValid('12345'), 'isValid');
check(Gtin::toGtin14('194182854817') === '00194182854817' && Gtin::toGtin14('0194182854817') === '00194182854817' && Gtin::toGtin14('1') === null, 'toGtin14');

if ($token = getenv('BARCODES_TOKEN')) {
    $client = new Client($token);
    $item = $client->barcode('030888324103');
    check($item['product']['product_style_code'] === 'DD1391-100' && $item['barcode']['product_size']['us'] === '7', 'barcode');
    check($client->barcode('000000000000') === null, 'unknown barcode');
    check(count($client->styleCode('DD1391-100')) > 0, 'styleCode');
    check(count($client->pricesByBarcode('030888324103', ['fresh' => 'cache'])['sites']) > 0, 'pricesByBarcode');
    check($client->sold(['q' => 'lego 75192', 'condition' => 'new', 'count' => 10])['summary']['median'] > 0, 'sold');
    try {
        (new Client('wrong'))->barcode('030888324103');
        check(false, 'a wrong token must throw');
    } catch (ApiException $e) {
        check($e->getCode() === 401, 'status 401');
    }
    echo "api ok\n";
}
echo "ok\n";
