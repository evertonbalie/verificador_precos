<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\PriceHistory;
use App\Services\Scraping\NaturaScrapingService;
use App\Services\Scraping\ScrapingServiceInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(): View
    {
        $products = Product::with('priceHistories')->latest()->paginate(10);

        return view('products.index', compact('products'));
    }

    public function create(): View
    {
        return view('products.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'sku'  => 'nullable|string|unique:products,sku',
            'name' => 'required|string|max:255',
            'url'  => 'required|url|unique:products,url',
        ]);

        $validated['url'] = $this->cleanUrl($validated['url']);

        Product::create($validated);

        return redirect()->route('products.index')->with('success', 'Produto cadastrado com sucesso!');
    }

    public function show(Product $product): View
    {
        $product->load('priceHistories');

        return view('products.show', compact('product'));
    }

    public function edit(Product $product): View
    {
        return view('products.edit', compact('product'));
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $validated = $request->validate([
            'sku'       => 'nullable|string|unique:products,sku,' . $product->id,
            'name'      => 'required|string|max:255',
            'url'       => 'required|url|unique:products,url,' . $product->id,
            'is_active' => 'boolean',
        ]);

        $product->update($validated);

        return redirect()->route('products.index')->with('success', 'Produto atualizado com sucesso!');
    }

    public function destroy(Product $product): RedirectResponse
    {
        $product->delete();

        return redirect()->route('products.index')->with('success', 'Produto removido com sucesso!');
    }

    public function searchForm(): View
    {
        return view('products.search');
    }

    public function search(Request $request, NaturaScrapingService $scrapingService): View
    {
        $request->validate(['q' => 'required|string|min:2']);

        $query = $request->input('q');
        $results = [];

        try {
            $results = $scrapingService->searchProducts($query);

            foreach ($results as $i => $result) {
                $analysis = $scrapingService->analyzePrice($result['sku'], $result['sale_price']);
                $results[$i]['analysis'] = $analysis;
            }

            usort($results, function ($a, $b) {
                $aAlert = $a['analysis']['below_threshold'] ?? false;
                $bAlert = $b['analysis']['below_threshold'] ?? false;
                if ($aAlert && !$bAlert) return -1;
                if (!$aAlert && $bAlert) return 1;
                return 0;
            });
        } catch (\Exception $e) {
            return view('products.search', [
                'error' => 'Erro na busca: ' . $e->getMessage(),
                'query' => $query,
                'results' => [],
            ]);
        }

        return view('products.search', compact('query', 'results'));
    }

    private function cleanUrl(string $url): string
    {
        $parsed = parse_url($url);

        $clean = $parsed['scheme'] . '://' . $parsed['host'] . $parsed['path'];

        return rtrim($clean, '/');
    }

    public function scrape(Product $product, ScrapingServiceInterface $scrapingService): RedirectResponse
    {
        try {
            $data = $scrapingService->fetchProductData($product->url);

            $product->update(['sku' => $data['sku'], 'name' => $data['name']]);

            $product->priceHistories()->create([
                'regular_price'      => $data['regular_price'],
                'sale_price'         => $data['sale_price'],
                'discount_percentage' => $data['regular_price'] > 0
                    ? round((1 - $data['sale_price'] / $data['regular_price']) * 100)
                    : 0,
            ]);

            return redirect()->route('products.show', $product)
                ->with('success', 'Preço atualizado com sucesso!');
        } catch (\Exception $e) {
            return redirect()->route('products.show', $product)
                ->with('error', 'Erro ao consultar preço: ' . $e->getMessage());
        }
    }
}
