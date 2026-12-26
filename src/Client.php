<?php

declare(strict_types=1);

namespace BarcodesGg;

/** Client for the Barcodes.gg API. Each method returns the decoded JSON as an array. */
final class Client
{
    public function __construct(
        private readonly string $token,
        private readonly string $baseUrl = 'https://barcodes.gg/api',
        private readonly int $timeout = 60,
    ) {
    }

    /**
     * The product and the size of a UPC, EAN or GTIN: the keys "product" and "barcode".
     * Null when the API has no product for it. Such an answer costs no call.
     */
    public function barcode(string $code): ?array
    {
        return $this->get('/v2/barcode/lookup/' . rawurlencode($code), ['fields' => '*']);
    }

    /** The products of a style code (SKU) such as DD1391-100. */
    public function styleCode(string $styleCode): array
    {
        return $this->get('/v2/product/lookup/sku/' . rawurlencode($styleCode))['results'] ?? [];
    }

    /**
     * Resale prices of all sizes of a style code, or null when there are none.
     *
     * @param array<string, scalar> $query for example ['sites' => 'stockx,alias', 'currency' => 'EUR', 'fresh' => 'cache']
     */
    public function prices(string $styleCode, array $query = []): ?array
    {
        return $this->get('/v2/prices/' . rawurlencode($styleCode), $query)['results'] ?? null;
    }

    /** Resale prices of the one size that a barcode names, or null when there are none. */
    public function pricesByBarcode(string $code, array $query = []): ?array
    {
        return $this->get('/v2/prices/barcode/' . rawurlencode($code), $query)['results'] ?? null;
    }

    /**
     * Sold listings of eBay: the keys "summary" and "results". Send q, barcode or style_code.
     *
     * @param array<string, scalar> $query for example ['q' => 'lego 75192', 'site' => 'de', 'condition' => 'new', 'days' => 30]
     */
    public function sold(array $query): ?array
    {
        return $this->get('/v2/prices/sold', $query);
    }

    /**
     * Any GET endpoint of https://barcodes.gg/openapi.json. Null when the API has no result.
     *
     * @throws ApiException
     */
    public function get(string $path, array $query = []): ?array
    {
        $retryAfter = null;
        $curl = curl_init($this->baseUrl . $path . ($query ? '?' . http_build_query($query) : ''));
        curl_setopt_array($curl, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => $this->timeout,
            CURLOPT_USERAGENT => 'barcodes-gg-php/0.1',
            CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $this->token, 'Accept: application/json'],
            CURLOPT_HEADERFUNCTION => function ($curl, string $line) use (&$retryAfter): int {
                if (preg_match('/^retry-after:\s*(\d+)/i', $line, $match)) {
                    $retryAfter = (int) $match[1];
                }

                return strlen($line);
            },
        ]);
        $body = curl_exec($curl);
        if ($body === false) {
            throw new ApiException(curl_error($curl), 0);
        }
        $status = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        $data = json_decode($body, true);
        if ($status !== 200 || !is_array($data)) {
            throw new ApiException($data['message'] ?? "HTTP $status", $status, $retryAfter);
        }

        return ($data['error'] ?? false) ? null : $data;
    }
}
