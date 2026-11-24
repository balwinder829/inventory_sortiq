<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Http\Controllers\Admin\SeoController;

class GenerateSitemap extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'sitemap:generate';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Generate and synchronize public XML sitemap for search engines';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Starting sitemap generation for StockFlow Systems...');

        try {
            $controller = app(SeoController::class);
            $urls = $controller->collectSitemapUrls();
            $controller->syncSitemapFile();

            $count = count($urls);
            $filePath = public_path('sitemap.xml');

            $this->info("✅ Successfully generated sitemap with {$count} URLs.");
            $this->info("📁 Saved to: {$filePath}");

            return 0;
        } catch (\Throwable $e) {
            $this->error('❌ Failed to generate sitemap: ' . $e->getMessage());
            return 1;
        }
    }
}
