<?php

namespace App\Services\Scraping;

use Exception;

class ScrapingBridgeService
{
    private string $nodePath = 'node';
    private string $scriptPath;

    public function __construct()
    {
        $this->scriptPath = base_path('scraper-bridge.cjs');
    }

    public function fetchProductPage(string $url): array
    {
        return $this->execute('product', [$url]);
    }

    public function fetchListingPage(string $url): array
    {
        return $this->execute('listing', [$url]);
    }

    public function fetchMultipleProducts(array $urls): array
    {
        if (empty($urls)) return [];
        return $this->execute('batch', $urls);
    }

    public function searchListing(string $url): array
    {
        return $this->execute('search', [$url]);
    }

    private function execute(string $mode, array $args): array
    {
        $command = sprintf(
            '"%s" "%s" %s %s 2>&1',
            $this->nodePath,
            $this->scriptPath,
            escapeshellarg($mode),
            implode(' ', array_map('escapeshellarg', $args))
        );

        set_time_limit(120);

        $start = microtime(true);
        $output = shell_exec($command);
        $elapsed = round(microtime(true) - $start, 2);

        if ($output === null) {
            throw new Exception("Falha ao executar o scraper bridge (Node.js)");
        }

        $data = json_decode($output, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new Exception("Resposta invalida do scraper bridge: " . substr($output, 0, 200));
        }

        if (isset($data['error'])) {
            throw new Exception("Scraper bridge error: " . $data['error']);
        }

        return $data;
    }
}
