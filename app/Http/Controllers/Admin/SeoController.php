<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SeoMeta;
use App\Models\SeoSetting;
use App\Models\Item;
use App\Models\Product;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

class SeoController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth')->except(['renderSitemap', 'renderRobots']);
    }

    /**
     * Resolve base site URL (defaults to production live domain)
     */
    public function getBaseSiteUrl(): string
    {
        // 1. If running under HTTP request with a real domain host
        if (request() && request()->getHost() && !in_array(request()->getHost(), ['localhost', '127.0.0.1'])) {
            return rtrim(request()->root(), '/');
        }

        // 2. Fallback to configured app.url if it is not localhost
        $appUrl = config('app.url');
        if (!empty($appUrl) && !str_contains($appUrl, 'localhost') && !str_contains($appUrl, '127.0.0.1')) {
            return rtrim($appUrl, '/');
        }

        // 3. Fallback to production live domain
        return 'https://inventorymanagesuite.sortiqsolutions.com';
    }

    /**
     * Build clean absolute URL for path
     */
    public function buildFullUrl(string $path): string
    {
        $baseUrl = $this->getBaseSiteUrl();
        $path = trim($path);

        if ($path === '' || $path === '/') {
            return $baseUrl;
        }

        return $baseUrl . '/' . ltrim($path, '/');
    }

    /**
     * Default Frontend Pages Definition
     */
    protected function getDefaultPagesData(): array
    {
        return [
            [
                'page_key'         => 'home',
                'page_name'        => 'Home Page',
                'path'             => '/',
                'meta_title'       => 'StockFlow Systems - Premium Corporate Inventory Sourcing Portal',
                'meta_description' => 'Real-time multi-warehouse stock intelligence, automated procurement workflows, and enterprise inventory logistics.',
                'meta_keywords'    => 'inventory management, stock tracking, warehouse logistics, b2b procurement, supply chain',
                'canonical_url'    => null,
                'og_title'         => 'StockFlow Systems - Enterprise Inventory Management',
                'og_description'   => 'Empowering modern organizations with intelligent real-time stock allocation and logistics visibility.',
                'og_image'         => '/assets/inventory/navbarlogo.png',
                'robots'           => 'index, follow',
                'changefreq'       => 'daily',
                'priority'         => 1.0,
                'is_in_sitemap'    => true,
            ],
            [
                'page_key'         => 'about',
                'page_name'        => 'About Us',
                'path'             => '/about',
                'meta_title'       => 'About Us - StockFlow Global Logistics & Warehousing',
                'meta_description' => 'Learn about StockFlow Systems, our mission to modernize supply chain logistics, and our global distribution network.',
                'meta_keywords'    => 'about stockflow, inventory software team, global supply chain, logistics network',
                'canonical_url'    => null,
                'og_title'         => 'About StockFlow Systems',
                'og_description'   => 'Learn about our engineering, logistics hubs, and global supply chain platform.',
                'og_image'         => '/assets/inventory/navbarlogo.png',
                'robots'           => 'index, follow',
                'changefreq'       => 'monthly',
                'priority'         => 0.8,
                'is_in_sitemap'    => true,
            ],
            [
                'page_key'         => 'features',
                'page_name'        => 'Features',
                'path'             => '/features',
                'meta_title'       => 'Platform Features - Automated Reordering, Barcodes & Auditing',
                'meta_description' => 'Explore StockFlow features: instant barcode scanning, FIFO tracking, automated low-stock triggers, and supplier sync.',
                'meta_keywords'    => 'barcode scanner, FIFO inventory, stock audit, supplier reorder, inventory reports',
                'canonical_url'    => null,
                'og_title'         => 'Powerful Inventory Features | StockFlow',
                'og_description'   => 'Automated reorders, barcode labels, multi-store dispatch, and warehouse analytics.',
                'og_image'         => '/assets/inventory/navbarlogo.png',
                'robots'           => 'index, follow',
                'changefreq'       => 'weekly',
                'priority'         => 0.9,
                'is_in_sitemap'    => true,
            ],
            [
                'page_key'         => 'modules',
                'page_name'        => 'Modules',
                'path'             => '/modules',
                'meta_title'       => 'Enterprise Modules - Warehouse, Sourcing & Point of Sale',
                'meta_description' => 'Deploy specialized modules for store operations, quotation management, purchase orders, and supplier return tracking.',
                'meta_keywords'    => 'inventory modules, pos integration, purchase orders, quotations, dispatch modules',
                'canonical_url'    => null,
                'og_title'         => 'Enterprise Supply Modules | StockFlow',
                'og_description'   => 'Integrated modules tailored for modern multi-location distribution hubs.',
                'og_image'         => '/assets/inventory/navbarlogo.png',
                'robots'           => 'index, follow',
                'changefreq'       => 'weekly',
                'priority'         => 0.8,
                'is_in_sitemap'    => true,
            ],
            [
                'page_key'         => 'catalog',
                'page_name'        => 'Live Catalog / Products',
                'path'             => '/products',
                'meta_title'       => 'Live Stock Catalog - Sourcing & Corporate Supply',
                'meta_description' => 'Browse verified inventory items with live availability counters, specification sheets, and fast quotation requests.',
                'meta_keywords'    => 'product catalog, wholesale stock, hardware components, industrial supplies, inventory catalog',
                'canonical_url'    => null,
                'og_title'         => 'Live Inventory Catalog | StockFlow Systems',
                'og_description'   => 'Instant procurement and live inventory stock visibility.',
                'og_image'         => '/assets/inventory/navbarlogo.png',
                'robots'           => 'index, follow',
                'changefreq'       => 'daily',
                'priority'         => 0.9,
                'is_in_sitemap'    => true,
            ],
            [
                'page_key'         => 'catalog_alias',
                'page_name'        => 'Catalog Directory',
                'path'             => '/catalog',
                'meta_title'       => 'Commercial Catalog Directory - StockFlow Systems',
                'meta_description' => 'Direct inventory and logistics procurement directory.',
                'meta_keywords'    => 'catalog directory, inventory procurement',
                'canonical_url'    => null,
                'og_title'         => 'Catalog Directory | StockFlow Systems',
                'og_description'   => 'Direct inventory and logistics procurement directory.',
                'og_image'         => '/assets/inventory/navbarlogo.png',
                'robots'           => 'index, follow',
                'changefreq'       => 'weekly',
                'priority'         => 0.8,
                'is_in_sitemap'    => true,
            ],
            [
                'page_key'         => 'pricing',
                'page_name'        => 'Pricing & Plans',
                'path'             => '/pricing',
                'meta_title'       => 'Flexible Pricing & Logistics Plans - StockFlow Systems',
                'meta_description' => 'Transparent plans scaled for small warehouses up to multinational retail operations. No hidden licensing costs.',
                'meta_keywords'    => 'inventory software pricing, warehouse tier subscription, enterprise supply software cost',
                'canonical_url'    => null,
                'og_title'         => 'Transparent Pricing Plans | StockFlow',
                'og_description'   => 'Scalable plans for growing warehouses and distribution enterprises.',
                'og_image'         => '/assets/inventory/navbarlogo.png',
                'robots'           => 'index, follow',
                'changefreq'       => 'monthly',
                'priority'         => 0.8,
                'is_in_sitemap'    => true,
            ],
            [
                'page_key'         => 'contact',
                'page_name'        => 'Contact Us',
                'path'             => '/contact',
                'meta_title'       => 'Contact Us - Sourcing Specialists & 24/7 Logistics Support',
                'meta_description' => 'Connect with our procurement support engineers for warehouse onboarding, custom API integrations, or high-volume orders.',
                'meta_keywords'    => 'contact stockflow, inventory support, procurement helpdesk, logistics inquiry',
                'canonical_url'    => null,
                'og_title'         => 'Contact StockFlow Logistics Support',
                'og_description'   => 'Get in touch with our warehouse logistics engineers.',
                'og_image'         => '/assets/inventory/navbarlogo.png',
                'robots'           => 'index, follow',
                'changefreq'       => 'monthly',
                'priority'         => 0.7,
                'is_in_sitemap'    => true,
            ],
            [
                'page_key'         => 'blogs',
                'page_name'        => 'Logistics Insights (Blog)',
                'path'             => '/blogs',
                'meta_title'       => 'Supply Chain & Inventory Best Practices - StockFlow Blog',
                'meta_description' => 'Expert guides on warehouse automation, barcode standards, FIFO vs LIFO valuation, and freight optimization.',
                'meta_keywords'    => 'inventory blog, logistics insights, warehouse management tips, supply chain automation',
                'canonical_url'    => null,
                'og_title'         => 'StockFlow Logistics & Supply Chain Blog',
                'og_description'   => 'Insights and best practices for modern warehouse operators.',
                'og_image'         => '/assets/inventory/navbarlogo.png',
                'robots'           => 'index, follow',
                'changefreq'       => 'weekly',
                'priority'         => 0.8,
                'is_in_sitemap'    => true,
            ],
            [
                'page_key'         => 'dashboard',
                'page_name'        => 'Buyer Portal Terminal',
                'path'             => '/dashboard',
                'meta_title'       => 'Procurement Terminal & Buyer Dashboard | StockFlow',
                'meta_description' => 'Manage RFQs, track submitted purchase requests, and review allocated stock shipments.',
                'meta_keywords'    => 'buyer portal, procurement dashboard, quote terminal',
                'canonical_url'    => null,
                'og_title'         => 'Buyer Procurement Terminal',
                'og_description'   => 'Real-time quotation review and order tracking.',
                'og_image'         => '/assets/inventory/navbarlogo.png',
                'robots'           => 'noindex, nofollow',
                'changefreq'       => 'monthly',
                'priority'         => 0.3,
                'is_in_sitemap'    => false,
            ],
            [
                'page_key'         => 'portal_login',
                'page_name'        => 'Buyer Portal Login',
                'path'             => '/portal/login',
                'meta_title'       => 'Sign In - Buyer Procurement Terminal | StockFlow',
                'meta_description' => 'Secure portal authentication for corporate buyers, suppliers, and procurement personnel.',
                'meta_keywords'    => 'buyer login, corporate portal sign in',
                'canonical_url'    => null,
                'og_title'         => 'Sign In to StockFlow Buyer Terminal',
                'og_description'   => 'Secure authentication for authorized purchasers.',
                'og_image'         => '/assets/inventory/navbarlogo.png',
                'robots'           => 'noindex, follow',
                'changefreq'       => 'monthly',
                'priority'         => 0.3,
                'is_in_sitemap'    => false,
            ],
            [
                'page_key'         => 'portal_signup',
                'page_name'        => 'Buyer Portal Signup',
                'path'             => '/portal/signup',
                'meta_title'       => 'Register Corporate Buyer Account | StockFlow Systems',
                'meta_description' => 'Create a verified corporate buyer account to unlock commercial volume discounts and digital quotation approvals.',
                'meta_keywords'    => 'register buyer account, wholesale account signup',
                'canonical_url'    => null,
                'og_title'         => 'Register Corporate Procurement Account',
                'og_description'   => 'Get verified access to corporate inventory pricing.',
                'og_image'         => '/assets/inventory/navbarlogo.png',
                'robots'           => 'noindex, follow',
                'changefreq'       => 'monthly',
                'priority'         => 0.3,
                'is_in_sitemap'    => false,
            ],
        ];
    }

    /**
     * Ensure SEO database tables and default records exist
     */
    protected function ensurePagesPopulated()
    {
        try {
            // Check if table exists
            if (!Schema::hasTable('seo_metas')) {
                try {
                    Artisan::call('migrate', ['--force' => true]);
                } catch (\Throwable $e) {
                    \Log::warning('Auto migrate failed in controller: ' . $e->getMessage());
                }
            }

            // If table exists and has 0 rows, populate all default pages
            if (Schema::hasTable('seo_metas')) {
                if (SeoMeta::count() === 0) {
                    $defaults = $this->getDefaultPagesData();
                    foreach ($defaults as $p) {
                        SeoMeta::create($p);
                    }
                }
            }

            if (Schema::hasTable('seo_settings')) {
                if (SeoSetting::count() === 0) {
                    SeoSetting::create([
                        'site_title_suffix'        => ' | StockFlow Systems',
                        'default_meta_description' => 'StockFlow Systems delivers intelligent enterprise inventory tracking, multi-warehouse stock visibility, and streamlined corporate procurement.',
                        'default_meta_keywords'    => 'inventory management, stock tracking, warehouse logistics, b2b procurement, supply chain',
                        'default_og_image'         => '/assets/inventory/navbarlogo.png',
                        'robots_txt_content'       => "User-agent: *\nDisallow: /admin/\nDisallow: /portal/\nDisallow: /login\nDisallow: /register\nAllow: /\n\nSitemap: " . $this->buildFullUrl('/sitemap.xml'),
                    ]);
                }
            }
        } catch (\Throwable $e) {
            \Log::warning('Database check fallback in ensurePagesPopulated: ' . $e->getMessage());
        }
    }

    /**
     * SEO Interactive Master Dashboard & Page Meta Manager
     */
    public function index(Request $request)
    {
        $this->ensurePagesPopulated();

        $pages = collect();
        try {
            if (Schema::hasTable('seo_metas')) {
                $pages = SeoMeta::orderBy('id', 'asc')->get();
            }
        } catch (\Throwable $e) {
            $pages = collect();
        }

        // Fallback to memory defaults if database table could not be fetched
        if ($pages->isEmpty()) {
            $defaultList = $this->getDefaultPagesData();
            $pages = collect(array_map(function ($item, $idx) {
                $obj = new SeoMeta($item);
                $obj->id = $idx + 1;
                return $obj;
            }, $defaultList, array_keys($defaultList)));
        }

        // Determine currently active/selected page
        $selectedId = $request->query('page_id');
        $selectedPage = null;

        if ($selectedId) {
            $selectedPage = $pages->firstWhere('id', $selectedId);
        }

        if (!$selectedPage) {
            $selectedPage = $pages->first();
        }

        $settings = null;
        try {
            if (Schema::hasTable('seo_settings')) {
                $settings = SeoSetting::first();
            }
        } catch (\Throwable $e) {
            $settings = null;
        }

        $sitemapUrl = $this->buildFullUrl('/sitemap.xml');
        $robotsUrl  = $this->buildFullUrl('/robots.txt');

        return view('admin.seo.index', compact('pages', 'selectedPage', 'settings', 'sitemapUrl', 'robotsUrl'));
    }

    /**
     * Update Page SEO (Handles both single master page and dedicated edit view)
     */
    public function update(Request $request, $id)
    {
        $validated = $request->validate([
            'meta_title'       => 'nullable|string|max:255',
            'meta_description' => 'nullable|string|max:1000',
            'meta_keywords'    => 'nullable|string|max:500',
            'canonical_url'    => 'nullable|url|max:255',
            'og_title'         => 'nullable|string|max:255',
            'og_description'   => 'nullable|string|max:1000',
            'og_image'         => 'nullable|string|max:255',
            'robots'           => 'required|string|max:100',
            'changefreq'       => 'required|in:always,hourly,daily,weekly,monthly,yearly,never',
            'priority'         => 'required|numeric|between:0.0,1.0',
            'is_in_sitemap'    => 'nullable|boolean',
        ]);

        $validated['is_in_sitemap'] = $request->has('is_in_sitemap');

        // Optional page_name and path if editing custom pages
        if ($request->has('page_name')) {
            $validated['page_name'] = $request->input('page_name');
        }
        if ($request->has('path')) {
            $validated['path'] = $request->input('path');
        }

        if (Schema::hasTable('seo_metas')) {
            $page = SeoMeta::find($id);
            if ($page) {
                $page->update($validated);
            }
        }

        $this->syncSitemapFile();

        return redirect()->route('admin.seo.index', ['page_id' => $id])
            ->with('success', "SEO metadata for '{$request->input('page_name', 'selected page')}' updated successfully.");
    }

    /**
     * Store Custom Page SEO
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'page_key'         => 'required|string|max:100|unique:seo_metas,page_key',
            'page_name'        => 'required|string|max:255',
            'path'             => 'required|string|max:255',
            'meta_title'       => 'nullable|string|max:255',
            'meta_description' => 'nullable|string|max:1000',
            'meta_keywords'    => 'nullable|string|max:500',
            'canonical_url'    => 'nullable|url|max:255',
            'robots'           => 'required|string|max:100',
            'changefreq'       => 'required|in:always,hourly,daily,weekly,monthly,yearly,never',
            'priority'         => 'required|numeric|between:0.0,1.0',
        ]);

        $validated['is_in_sitemap'] = $request->has('is_in_sitemap');

        if (Schema::hasTable('seo_metas')) {
            $created = SeoMeta::create($validated);
            $this->syncSitemapFile();

            return redirect()->route('admin.seo.index', ['page_id' => $created->id])
                ->with('success', "Custom page '{$created->page_name}' added and configured successfully.");
        }

        return redirect()->route('admin.seo.index')
            ->with('success', 'Page configuration saved.');
    }

    /**
     * Delete Custom Page SEO
     */
    public function destroy($id)
    {
        if (Schema::hasTable('seo_metas')) {
            $page = SeoMeta::find($id);
            if ($page) {
                $page->delete();
                $this->syncSitemapFile();
            }
        }

        return redirect()->route('admin.seo.index')
            ->with('success', 'Page SEO configuration deleted.');
    }

    /**
     * Robots.txt Editor View
     */
    public function robots()
    {
        $settings = Schema::hasTable('seo_settings') ? SeoSetting::first() : null;
        $content = $settings->robots_txt_content ?? '';

        if (empty($content) && File::exists(public_path('robots.txt'))) {
            $content = File::get(public_path('robots.txt'));
        }

        if (empty($content)) {
            $content = "User-agent: *\nDisallow: /admin/\nDisallow: /portal/\nDisallow: /login\nDisallow: /register\nAllow: /\n\nSitemap: " . $this->buildFullUrl('/sitemap.xml');
        }

        return view('admin.seo.robots', compact('content', 'settings'));
    }

    /**
     * Update Robots.txt
     */
    public function updateRobots(Request $request)
    {
        $validated = $request->validate([
            'robots_txt_content' => 'required|string',
            'site_title_suffix'  => 'nullable|string|max:100',
        ]);

        if (Schema::hasTable('seo_settings')) {
            $setting = SeoSetting::first() ?? new SeoSetting();
            $setting->robots_txt_content = $validated['robots_txt_content'];
            if (isset($validated['site_title_suffix'])) {
                $setting->site_title_suffix = $validated['site_title_suffix'];
            }
            $setting->save();
        }

        try {
            File::put(public_path('robots.txt'), $validated['robots_txt_content']);
        } catch (\Throwable $e) {
            \Log::warning('Could not write public/robots.txt: ' . $e->getMessage());
        }

        return redirect()->route('admin.seo.robots')
            ->with('success', 'robots.txt file and settings updated successfully.');
    }

    /**
     * Header & Footer Tracking Scripts Editor View
     */
    public function scripts()
    {
        $settings = null;
        if (Schema::hasTable('seo_settings')) {
            try {
                $settings = SeoSetting::first();
            } catch (\Throwable $e) {}
        }

        return view('admin.seo.scripts', compact('settings'));
    }

    /**
     * Update Header & Footer Tracking Scripts
     */
    public function updateScripts(Request $request)
    {
        $validated = $request->validate([
            'google_analytics_id' => 'nullable|string|max:50',
            'header_scripts'      => 'nullable|string',
            'footer_scripts'      => 'nullable|string',
        ]);

        if (Schema::hasTable('seo_settings')) {
            $setting = SeoSetting::first() ?? new SeoSetting();
            $setting->google_analytics_id = $validated['google_analytics_id'] ?? null;
            $setting->header_scripts      = $validated['header_scripts'] ?? null;
            $setting->footer_scripts      = $validated['footer_scripts'] ?? null;
            $setting->save();
        }

        return redirect()->route('admin.seo.scripts')
            ->with('success', 'Google Analytics and custom tracking scripts saved and activated successfully.');
    }

    /**
     * Sitemap Manager View
     */
    public function sitemap()
    {
        $urls = $this->collectSitemapUrls();
        $xmlContent = $this->buildSitemapXml($urls);
        $lastUpdated = File::exists(public_path('sitemap.xml'))
            ? date('Y-m-d H:i:s', File::lastModified(public_path('sitemap.xml')))
            : 'Not Generated Yet';
        $liveSitemapUrl = $this->buildFullUrl('/sitemap.xml');

        return view('admin.seo.sitemap', compact('urls', 'xmlContent', 'lastUpdated', 'liveSitemapUrl'));
    }

    /**
     * Generate & Sync Sitemap File
     */
    public function generateSitemap()
    {
        $this->syncSitemapFile();

        return redirect()->route('admin.seo.sitemap')
            ->with('success', 'Sitemap.xml generated and saved successfully at ' . public_path('sitemap.xml'));
    }

    /**
     * Collect all public URLs for Sitemap
     */
    public function collectSitemapUrls(): array
    {
        $urls = [];

        // 1. Static and Custom Managed Frontend Pages
        if (Schema::hasTable('seo_metas')) {
            try {
                $pages = SeoMeta::where('is_in_sitemap', true)->orderBy('priority', 'desc')->get();
                foreach ($pages as $p) {
                    $loc = $this->buildFullUrl($p->path);
                    $urls[$loc] = [
                        'loc'        => $loc,
                        'lastmod'    => $p->updated_at ? $p->updated_at->toAtomString() : now()->toAtomString(),
                        'changefreq' => $p->changefreq ?? 'weekly',
                        'priority'   => number_format((float) ($p->priority ?? 0.8), 1, '.', ''),
                        'title'      => $p->page_name,
                    ];
                }
            } catch (\Throwable $e) {}
        }

        // Always guarantee all core public pages are included
        $defaultPages = $this->getDefaultPagesData();
        foreach ($defaultPages as $dp) {
            if (!empty($dp['is_in_sitemap'])) {
                $loc = $this->buildFullUrl($dp['path']);
                if (!isset($urls[$loc])) {
                    $urls[$loc] = [
                        'loc'        => $loc,
                        'lastmod'    => now()->toAtomString(),
                        'changefreq' => $dp['changefreq'] ?? 'weekly',
                        'priority'   => number_format((float) ($dp['priority'] ?? 0.8), 1, '.', ''),
                        'title'      => $dp['page_name'],
                    ];
                }
            }
        }

        // 2. Catalog Categories
        $categories = [
            ['name' => 'Corporate Electronics', 'slug' => 'Electronics'],
            ['name' => 'Corporate Apparel', 'slug' => 'Apparel'],
            ['name' => 'Kitchen & Dining Supplies', 'slug' => 'Home & Kitchen'],
            ['name' => 'Office Furniture & Chairs', 'slug' => 'Office'],
        ];

        if (Schema::hasTable('categories')) {
            try {
                $dbCategories = Category::all();
                foreach ($dbCategories as $cat) {
                    $categories[] = [
                        'name' => $cat->name,
                        'slug' => $cat->slug ?? $cat->name,
                    ];
                }
            } catch (\Throwable $e) {}
        }

        foreach ($categories as $cat) {
            $catSlug = rawurlencode($cat['slug']);
            $loc = $this->buildFullUrl('/products?category=' . $catSlug);
            if (!isset($urls[$loc])) {
                $urls[$loc] = [
                    'loc'        => $loc,
                    'lastmod'    => now()->toAtomString(),
                    'changefreq' => 'daily',
                    'priority'   => '0.8',
                    'title'      => 'Category: ' . $cat['name'],
                ];
            }
        }

        // 3. Blog Topics / Categories
        $blogTopics = ['Logistics', 'Management', 'Tutorials', 'Technology', 'Finance', 'Compliance'];
        foreach ($blogTopics as $topic) {
            $loc = $this->buildFullUrl('/blogs?category=' . rawurlencode($topic));
            if (!isset($urls[$loc])) {
                $urls[$loc] = [
                    'loc'        => $loc,
                    'lastmod'    => now()->toAtomString(),
                    'changefreq' => 'weekly',
                    'priority'   => '0.7',
                    'title'      => 'Blog Topic: ' . $topic,
                ];
            }
        }

        // 4. Dynamic Items from Database (Item model)
        if (Schema::hasTable('items')) {
            try {
                $items = Item::where('status', 'publish')->take(500)->get();
                if ($items->isEmpty()) {
                    $items = Item::take(500)->get();
                }
                foreach ($items as $item) {
                    $loc = $this->buildFullUrl('/products?item=' . $item->id);
                    $urls[$loc] = [
                        'loc'        => $loc,
                        'lastmod'    => $item->updated_at ? $item->updated_at->toAtomString() : now()->toAtomString(),
                        'changefreq' => 'weekly',
                        'priority'   => '0.7',
                        'title'      => $item->name,
                    ];
                }
            } catch (\Throwable $e) {}
        }

        // 5. Dynamic Products from Database (Product model)
        if (Schema::hasTable('products')) {
            try {
                $products = Product::take(500)->get();
                foreach ($products as $prod) {
                    $loc = $this->buildFullUrl('/products?item=' . $prod->id);
                    if (!isset($urls[$loc])) {
                        $urls[$loc] = [
                            'loc'        => $loc,
                            'lastmod'    => $prod->updated_at ? $prod->updated_at->toAtomString() : now()->toAtomString(),
                            'changefreq' => 'weekly',
                            'priority'   => '0.7',
                            'title'      => $prod->name,
                        ];
                    }
                }
            } catch (\Throwable $e) {}
        }

        // 6. Complete Verified Catalog Products (StockFlow Catalog)
        $catalogProducts = [
            ['id' => 1, 'name' => 'iPhone 15 Pro Max', 'category' => 'Electronics'],
            ['id' => 2, 'name' => 'MacBook Air M3', 'category' => 'Electronics'],
            ['id' => 3, 'name' => 'Sony WH-1000XM5', 'category' => 'Electronics'],
            ['id' => 4, 'name' => "Men's Slim Fit Jeans", 'category' => 'Apparel'],
            ['id' => 5, 'name' => 'Non-Stick Cookware Set', 'category' => 'Home & Kitchen'],
            ['id' => 6, 'name' => 'Ergonomic Office Chair', 'category' => 'Office'],
            ['id' => 7, 'name' => 'Wireless Charging Pad', 'category' => 'Electronics'],
            ['id' => 8, 'name' => 'Running Sneakers Alpha', 'category' => 'Apparel'],
            ['id' => 9, 'name' => 'Dell UltraSharp 32" Monitor', 'category' => 'Electronics'],
            ['id' => 10, 'name' => 'Logistics Label Printer', 'category' => 'Office'],
            ['id' => 11, 'name' => 'Steel Utility Storage Rack', 'category' => 'Office'],
            ['id' => 12, 'name' => 'Premium Leather Boardroom Chair', 'category' => 'Office'],
            ['id' => 13, 'name' => 'RFID Handheld Scanner Elite', 'category' => 'Electronics'],
            ['id' => 14, 'name' => 'Automated Barcode Terminal', 'category' => 'Office'],
            ['id' => 15, 'name' => 'Samsung Galaxy S25 Ultra', 'category' => 'Electronics'],
            ['id' => 16, 'name' => 'Gaming Mechanical Keyboard', 'category' => 'Electronics'],
            ['id' => 17, 'name' => '4K Action Camera Pro', 'category' => 'Electronics'],
            ['id' => 18, 'name' => 'Smart Fitness Watch X', 'category' => 'Electronics'],
            ['id' => 19, 'name' => 'Portable Bluetooth Speaker', 'category' => 'Electronics'],
            ['id' => 20, 'name' => 'Minimalist Wooden Desk', 'category' => 'Office'],
            ['id' => 21, 'name' => 'Adjustable Laptop Stand', 'category' => 'Office'],
            ['id' => 22, 'name' => 'Ceramic Dinner Set', 'category' => 'Home & Kitchen'],
            ['id' => 23, 'name' => 'Air Fryer XL', 'category' => 'Home & Kitchen'],
            ['id' => 24, 'name' => 'Luxury Bedding Set', 'category' => 'Home & Kitchen'],
            ['id' => 25, 'name' => "Men's Casual Hoodie", 'category' => 'Apparel'],
            ['id' => 26, 'name' => "Women's Running Jacket", 'category' => 'Apparel'],
            ['id' => 27, 'name' => 'Travel Backpack Explorer', 'category' => 'Apparel'],
            ['id' => 28, 'name' => 'Professional DSLR Camera', 'category' => 'Electronics'],
            ['id' => 29, 'name' => 'Noise Cancelling Earbuds', 'category' => 'Electronics'],
            ['id' => 30, 'name' => 'Industrial Storage Cabinet', 'category' => 'Office'],
            ['id' => 31, 'name' => 'Electric Kettle Pro', 'category' => 'Home & Kitchen'],
        ];

        foreach ($catalogProducts as $cp) {
            $loc = $this->buildFullUrl('/products?item=' . $cp['id']);
            if (!isset($urls[$loc])) {
                $urls[$loc] = [
                    'loc'        => $loc,
                    'lastmod'    => now()->toAtomString(),
                    'changefreq' => 'weekly',
                    'priority'   => '0.7',
                    'title'      => $cp['name'] . ' (' . $cp['category'] . ')',
                ];
            }
        }

        return array_values($urls);
    }

    /**
     * Build XML Sitemap String compliant with sitemaps.org 0.9 standard
     */
    public function buildSitemapXml(array $urls): string
    {
        $xml = [];
        $xml[] = '<?xml version="1.0" encoding="UTF-8"?>';
        $xml[] = '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';

        foreach ($urls as $u) {
            $lastmod = !empty($u['lastmod']) ? date('Y-m-d', strtotime($u['lastmod'])) : date('Y-m-d');
            $xml[] = '  <url>';
            $xml[] = '    <loc>' . htmlspecialchars($u['loc'], ENT_XML1, 'UTF-8') . '</loc>';
            $xml[] = '    <lastmod>' . $lastmod . '</lastmod>';
            $xml[] = '    <changefreq>' . htmlspecialchars($u['changefreq'] ?? 'weekly', ENT_XML1, 'UTF-8') . '</changefreq>';
            $xml[] = '    <priority>' . htmlspecialchars($u['priority'] ?? '0.8', ENT_XML1, 'UTF-8') . '</priority>';
            $xml[] = '  </url>';
        }

        $xml[] = '</urlset>';

        return implode("\n", $xml);
    }

    /**
     * Sync to public/sitemap.xml
     */
    public function syncSitemapFile(): void
    {
        try {
            $urls = $this->collectSitemapUrls();
            $xml = $this->buildSitemapXml($urls);
            File::put(public_path('sitemap.xml'), $xml);
        } catch (\Throwable $e) {
            \Log::warning('Error syncing sitemap.xml: ' . $e->getMessage());
        }
    }

    /**
     * Public dynamic sitemap.xml handler
     */
    public function renderSitemap()
    {
        $urls = $this->collectSitemapUrls();
        $xml = $this->buildSitemapXml($urls);

        return Response::make($xml, 200, [
            'Content-Type' => 'application/xml; charset=utf-8',
        ]);
    }

    /**
     * Public dynamic robots.txt handler
     */
    public function renderRobots()
    {
        $settings = null;
        if (Schema::hasTable('seo_settings')) {
            try {
                $settings = SeoSetting::first();
            } catch (\Throwable $e) {}
        }

        $content = $settings->robots_txt_content ?? '';

        if (empty($content) && File::exists(public_path('robots.txt'))) {
            $content = File::get(public_path('robots.txt'));
        }

        if (empty($content)) {
            $content = "User-agent: *\nDisallow: /admin/\nDisallow: /portal/\nAllow: /\n\nSitemap: " . $this->buildFullUrl('/sitemap.xml');
        }

        return Response::make($content, 200, [
            'Content-Type' => 'text/plain; charset=utf-8',
        ]);
    }
}
