<?php

namespace App\Services\Scraping;

interface ScrapingServiceInterface
{
    public function fetchProductData(string $url): array;
    public function searchProducts(string $query): array;
}