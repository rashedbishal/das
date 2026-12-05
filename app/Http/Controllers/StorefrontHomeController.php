<?php

namespace App\Http\Controllers;

use App\Http\Resources\HomepageSectionResource;
use App\Http\Resources\ProductCardResource;
use App\Models\HomepageSection;
use App\Models\Product;
use App\Services\SettingsService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class StorefrontHomeController extends Controller
{
    /** Products per half of the "New Arrivals | On Sale" section. */
    public const NEW_AND_SALE_LIMIT = 2;

    public function __construct(private readonly SettingsService $settings) {}

    /**
     * Banners and featured products are passed as page props so the hero renders on
     * first paint and the product links are in the server-rendered HTML. The same goes
     * for the "New Arrivals" and "On Sale" products, picked with product flags.
     */
    public function __invoke(Request $request): Response
    {
        $featuredLimit = (int) $this->settings->get('catalog', 'featured_limit', 8);

        return Inertia::render('storefront/Home', [
            'featuredProducts' => ProductCardResource::collection(
                Product::query()->published()->featured()->with(['brand', 'media'])->latest()->limit($featuredLimit)->get(),
            )->resolve($request),
            'newProducts' => ProductCardResource::collection(
                Product::query()->published()->newArrivals()->with(['brand', 'media'])->latest()->limit(self::NEW_AND_SALE_LIMIT)->get(),
            )->resolve($request),
            'saleProducts' => ProductCardResource::collection(
                Product::query()->published()->onSale()->with(['brand', 'media'])->latest()->limit(self::NEW_AND_SALE_LIMIT)->get(),
            )->resolve($request),
            'banners' => HomepageSectionResource::collection(
                HomepageSection::query()
                    ->visible()
                    ->where('type', 'banner')
                    ->whereNotNull('image')
                    ->orderBy('sort_order')
                    ->orderBy('id')
                    ->get(),
            )->resolve(),
        ]);
    }
}
