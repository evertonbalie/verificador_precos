<?php

namespace App\Services\Scraping;

use App\Models\Product;
use Exception;

class NaturaScrapingService implements ScrapingServiceInterface
{
    private ScrapingBridgeService $bridge;

    public function __construct(ScrapingBridgeService $bridge)
    {
        $this->bridge = $bridge;
    }

    public function fetchProductData(string $url): array
    {
        $this->validateUrl($url);
        $data = $this->bridge->fetchProductPage($url);

        if (empty($data['sku']) || empty($data['sale_price'])) {
            throw new Exception("Estrutura de dados do produto nao encontrada na pagina.");
        }

        return [
            'sku' => $data['sku'],
            'name' => $data['name'] ?? 'Sem nome',
            'regular_price' => (float)($data['regular_price'] ?: $data['sale_price']),
            'sale_price' => (float)$data['sale_price'],
        ];
    }

    public function searchProducts(string $query): array
    {
        $products = [];
        $seenSkus = [];

        $apiUrls = [
            "https://api-mule-natura.naturaeco.com/ncf-experience-natura-bff/v1/product/search?q=" . urlencode($query),
            "https://api-mule-natura.naturaeco.com/ncf-experience-natura-bff/v1/api/product/search?q=" . urlencode($query),
            "https://ncf-apigw.prd.naturacloud.com/search/products?q=" . urlencode($query),
        ];

        foreach ($apiUrls as $apiUrl) {
            try {
                $response = \Illuminate\Support\Facades\Http::withOptions([
                    'verify' => false,
                    'timeout' => 10,
                    'http_errors' => false,
                ])->get($apiUrl);

                if ($response->successful()) {
                    $body = $response->body();
                    $data = json_decode($body, true);
                    if (is_array($data)) {
                        $results = $this->parseSearchApiResponse($data);
                        foreach ($results as $product) {
                            if (!isset($seenSkus[$product['sku']])) {
                                $seenSkus[$product['sku']] = true;
                                $products[] = $product;
                            }
                        }
                        if (!empty($products)) {
                            return $products;
                        }
                    }
                }
            } catch (Exception $e) {
                continue;
            }
        }

        $listUrls = [
            'https://www.natura.com.br/c/' . urlencode(strtolower($query)),
            'https://www.natura.com.br/search?q=' . urlencode($query),
        ];

        foreach ($listUrls as $listUrl) {
            try {
                $result = $this->bridge->searchListing($listUrl);

                if (!isset($result['products']) || empty($result['products'])) continue;

                foreach ($result['products'] as $item) {
                    if (isset($seenSkus[$item['sku']])) continue;
                    $seenSkus[$item['sku']] = true;
                    $products[] = $item;
                }

                if (!empty($products)) {
                    return $products;
                }
            } catch (Exception $e) {
                continue;
            }
        }

        return $products;
    }

    public function analyzePrice(string $sku, float $currentSalePrice): array
    {
        $product = Product::where('sku', $sku)->first();

        if (!$product || $product->priceHistories()->count() === 0) {
            return [
                'sku' => $sku,
                'current_price' => $currentSalePrice,
                'average_price' => 0,
                'below_threshold' => false,
                'has_history' => false,
            ];
        }

        $averagePrice = $product->priceHistories()->avg('sale_price');
        $isBelowThreshold = $averagePrice > 0 && $currentSalePrice < ($averagePrice * 0.7);

        return [
            'sku' => $sku,
            'current_price' => $currentSalePrice,
            'average_price' => round($averagePrice, 2),
            'below_threshold' => $isBelowThreshold,
            'has_history' => true,
        ];
    }

    private function validateUrl(string $url): void
    {
        if (!preg_match('/\/[A-Z]+-\d+/', $url)) {
            throw new Exception("URL invalida. A URL deve conter um SKU no formato NATBRA-XXXXX.");
        }
    }

    private function extractSkuFromUrl(string $url): string
    {
        if (preg_match('/\/([A-Z]+-\d+)(?:\?|$)/', $url, $matches)) {
            return $matches[1];
        }
        return '';
    }

    private function buildProductUrl(string $sku): string
    {
        return 'https://www.natura.com.br/p/' . $sku;
    }

    private function parseSearchApiResponse(array $data): array
    {
        $products = [];

        $items = $data['products'] ?? $data['data'] ?? $data['items'] ?? $data['results'] ?? [];
        if (is_array($items)) {
            foreach ($items as $item) {
                if (is_array($item)) {
                    $sku = $item['productId'] ?? $item['sku'] ?? $item['id'] ?? '';
                    if ($sku) {
                        $products[] = [
                            'sku' => $sku,
                            'name' => $item['name'] ?? 'Sem nome',
                            'regular_price' => (float)($item['price']['list']['value'] ?? $item['listPrice'] ?? 0),
                            'sale_price' => (float)($item['price']['sales']['value'] ?? $item['salePrice'] ?? 0),
                            'url' => $this->buildProductUrl($sku),
                        ];
                    }
                }
            }
        }

        return $products;
    }
}
