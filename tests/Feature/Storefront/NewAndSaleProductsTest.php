<?php

use App\Models\Product;

/**
 * Fields the admin product edit form always sends, for a product.
 *
 * @return array<string, mixed>
 */
function productFormFields(Product $product): array
{
    return [
        'name' => $product->name,
        'sku' => $product->sku,
        'stock_quantity' => $product->stock_quantity,
        'stock_status' => $product->stock_status,
        'status' => $product->status,
        'category_id' => $product->category_id,
        'subcategory_id' => $product->subcategory_id,
    ];
}

test('an admin can mark a product as new and on sale, and clear both flags', function () {
    $admin = adminUser(['products.update']);
    $product = Product::factory()->create();

    $this->actingAs($admin)->put(route('admin.products.update', $product), [
        ...productFormFields($product),
        'regular_price' => 1000,
        'sale_price' => 800,
        'is_new' => '1',
        'is_on_sale' => '1',
    ])->assertSessionHasNoErrors();

    expect($product->fresh())->is_new->toBeTrue()->is_on_sale->toBeTrue();

    // An unticked box sends only the form's hidden "0".
    $this->actingAs($admin)->put(route('admin.products.update', $product), [
        ...productFormFields($product),
        'regular_price' => 1000,
        'sale_price' => 800,
        'is_new' => '0',
        'is_on_sale' => '0',
    ])->assertSessionHasNoErrors();

    expect($product->fresh())->is_new->toBeFalse()->is_on_sale->toBeFalse();
});

test('a product can only be marked on sale with a sale price below its regular price', function (?int $regular, ?int $sale, string $errorField) {
    $admin = adminUser(['products.update']);
    $product = Product::factory()->create();

    $this->actingAs($admin)->put(route('admin.products.update', $product), [
        ...productFormFields($product),
        'regular_price' => $regular,
        'sale_price' => $sale,
        'is_on_sale' => '1',
    ])->assertSessionHasErrors($errorField);

    expect($product->fresh()->is_on_sale)->toBeFalse();
})->with([
    'no sale price' => [1000, null, 'sale_price'],
    'no regular price' => [null, 800, 'regular_price'],
    'sale price not lower' => [1000, 1000, 'sale_price'],
]);

test('the home page renders up to two published new and two published sale products, newest first', function () {
    $newest = Product::factory()->published()->create(['is_new' => true, 'created_at' => now()]);
    $older = Product::factory()->published()->create(['is_new' => true, 'created_at' => now()->subDay()]);
    Product::factory()->published()->create(['is_new' => true, 'created_at' => now()->subDays(2)]);
    Product::factory()->create(['status' => 'draft', 'is_new' => true, 'created_at' => now()->addDay()]);

    $onSale = Product::factory()->published()->create([
        'is_on_sale' => true, 'regular_price' => 1000, 'sale_price' => 800,
    ]);
    Product::factory()->create([
        'status' => 'draft', 'is_on_sale' => true, 'regular_price' => 1000, 'sale_price' => 800,
    ]);
    // Safety net: flagged, but its sale price is no longer below the regular price.
    Product::factory()->published()->create([
        'is_on_sale' => true, 'regular_price' => 1000, 'sale_price' => 1200,
    ]);

    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('newProducts', 2)
            ->where('newProducts.0.slug', $newest->slug)
            ->where('newProducts.0.is_new', true)
            ->where('newProducts.1.slug', $older->slug)
            ->has('saleProducts', 1)
            ->where('saleProducts.0.slug', $onSale->slug)
            ->where('saleProducts.0.is_on_sale', true));
});

test('the home page sends empty new and sale lists when no product is flagged', function () {
    Product::factory()->published()->create();

    $this->get(route('home'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('newProducts', 0)
            ->has('saleProducts', 0));
});

test('a product card is not shown as on sale once its sale price is no longer lower', function () {
    Product::factory()->published()->create([
        'is_on_sale' => true, 'regular_price' => 1000, 'sale_price' => null,
    ]);

    $this->getJson(route('api.v1.products.index'))
        ->assertOk()
        ->assertJsonPath('data.0.is_on_sale', false);
});

test('the public products api filters by new and on sale', function () {
    $new = Product::factory()->published()->create(['is_new' => true]);
    $sale = Product::factory()->published()->create([
        'is_on_sale' => true, 'regular_price' => 1000, 'sale_price' => 800,
    ]);
    Product::factory()->published()->create();

    $newResponse = $this->getJson(route('api.v1.products.index', ['new' => 1]))->assertOk();
    expect(collect($newResponse->json('data'))->pluck('slug')->all())->toBe([$new->slug]);

    $saleResponse = $this->getJson(route('api.v1.products.index', ['on_sale' => 1]))->assertOk();
    expect(collect($saleResponse->json('data'))->pluck('slug')->all())->toBe([$sale->slug]);
});

test('the catalogue page applies the new and sale url filters server-side', function () {
    $new = Product::factory()->published()->create(['is_new' => true]);
    $sale = Product::factory()->published()->create([
        'is_on_sale' => true, 'regular_price' => 1000, 'sale_price' => 800,
    ]);
    Product::factory()->published()->create();

    $this->get(route('catalogue', ['new' => 1]))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('initialProducts.data', 1)
            ->where('initialProducts.data.0.slug', $new->slug));

    $this->get(route('catalogue', ['sale' => 1]))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('initialProducts.data', 1)
            ->where('initialProducts.data.0.slug', $sale->slug));
});

test('the homepage api returns the new and sale products', function () {
    $new = Product::factory()->published()->create(['is_new' => true]);
    $sale = Product::factory()->published()->create([
        'is_on_sale' => true, 'regular_price' => 1000, 'sale_price' => 800,
    ]);

    $this->getJson(route('api.v1.homepage'))
        ->assertOk()
        ->assertJsonCount(1, 'new_products')
        ->assertJsonPath('new_products.0.slug', $new->slug)
        ->assertJsonCount(1, 'sale_products')
        ->assertJsonPath('sale_products.0.slug', $sale->slug);
});

test('product cards carry the whole percent off while on sale, even for guests', function () {
    $onSale = Product::factory()->published()->create([
        'is_on_sale' => true, 'regular_price' => 1000, 'sale_price' => 795,
    ]);
    $tiny = Product::factory()->published()->create([
        'is_on_sale' => true, 'regular_price' => 1000, 'sale_price' => 999.5,
    ]);
    $notFlagged = Product::factory()->published()->create([
        'regular_price' => 1000, 'sale_price' => 800,
    ]);

    $cards = collect($this->getJson(route('api.v1.products.index'))->assertOk()->json('data'))->keyBy('slug');

    expect($cards[$onSale->slug]['discount_percent'])->toBe(20)
        ->and($cards[$onSale->slug]['sale_price'])->toBeNull()
        ->and($cards[$tiny->slug]['discount_percent'])->toBeNull()
        ->and($cards[$notFlagged->slug]['discount_percent'])->toBeNull();
});
