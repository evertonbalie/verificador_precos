<?php

namespace App\Console\Commands;

use App\Models\Product;
use App\Services\Scraping\ScrapingServiceInterface;
use Illuminate\Console\Command;

class ScrapeProducts extends Command
{
    protected $signature = 'products:scrape {--sku= : Escolher um SKU específico}';
    protected $description = 'Consulta os preços dos produtos ativos no site da Natura';

    public function handle(ScrapingServiceInterface $scrapingService): int
    {
        $query = Product::where('is_active', true);

        if ($sku = $this->option('sku')) {
            $query->where('sku', $sku);
        }

        $products = $query->get();

        if ($products->isEmpty()) {
            $this->warn('Nenhum produto ativo encontrado.');
            return Command::SUCCESS;
        }

        $success = 0;
        $fail = 0;

        foreach ($products as $product) {
            $this->line("Consultando: {$product->name}...");

            try {
                $data = $scrapingService->fetchProductData($product->url);

                $product->update(['sku' => $data['sku'], 'name' => $data['name']]);

                $product->priceHistories()->create([
                    'regular_price'       => $data['regular_price'],
                    'sale_price'          => $data['sale_price'],
                    'discount_percentage' => $data['regular_price'] > 0
                        ? round((1 - $data['sale_price'] / $data['regular_price']) * 100)
                        : 0,
                ]);

                $this->info("  OK: R$ {$data['sale_price']}");
                $success++;
            } catch (\Exception $e) {
                $this->error("  Erro: {$e->getMessage()}");
                $fail++;
            }
        }

        $this->newLine();
        $this->info("Concluido! {$success} sucesso(s), {$fail} falha(s).");

        return Command::SUCCESS;
    }
}
