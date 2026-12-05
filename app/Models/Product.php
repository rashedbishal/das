<?php

namespace App\Models;

use App\Models\Concerns\LogsModelActivity;
use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $name
 * @property string $slug
 * @property string $sku
 * @property string|null $model_number
 * @property int|null $brand_id
 * @property int $category_id
 * @property int|null $subcategory_id
 * @property string|null $short_description
 * @property string|null $full_description
 * @property array<int, string>|null $highlights
 * @property string $status
 * @property bool $is_featured
 * @property bool $is_new
 * @property bool $is_on_sale
 * @property bool $show_price
 * @property bool $show_stock
 * @property string|null $regular_price
 * @property string|null $sale_price
 * @property string $currency
 * @property int $stock_quantity
 * @property string $stock_status
 * @property string|null $seo_title
 * @property string|null $seo_description
 * @property string|null $seo_keywords
 * @property string|null $canonical_url
 * @property int|null $created_by
 * @property int|null $updated_by
 * @property Carbon|null $published_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 */
#[Fillable([
    'name', 'slug', 'sku', 'model_number', 'brand_id', 'category_id', 'subcategory_id',
    'short_description', 'full_description',
    'highlights', 'status', 'is_featured', 'is_new', 'is_on_sale', 'show_price', 'show_stock', 'regular_price', 'sale_price', 'currency',
    'stock_quantity', 'stock_status', 'seo_title', 'seo_description', 'seo_keywords',
    'canonical_url', 'created_by', 'updated_by', 'published_at',
])]
class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory, LogsModelActivity, SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'highlights' => 'array',
            'is_featured' => 'boolean',
            'is_new' => 'boolean',
            'is_on_sale' => 'boolean',
            'show_price' => 'boolean',
            'show_stock' => 'boolean',
            'regular_price' => 'decimal:2',
            'sale_price' => 'decimal:2',
            'published_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Brand, $this>
     */
    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * @return BelongsTo<Subcategory, $this>
     */
    public function subcategory(): BelongsTo
    {
        return $this->belongsTo(Subcategory::class);
    }

    /**
     * @return BelongsToMany<Tag, $this>
     */
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class);
    }

    /**
     * @return HasMany<ProductMedia, $this>
     */
    public function media(): HasMany
    {
        return $this->hasMany(ProductMedia::class)->orderBy('sort_order');
    }

    /**
     * @return HasMany<StockMovement, $this>
     */
    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    /**
     * @return HasMany<ProductSpecification, $this>
     */
    public function specifications(): HasMany
    {
        return $this->hasMany(ProductSpecification::class)->orderBy('sort_order');
    }

    /**
     * @return HasMany<ProductVariant, $this>
     */
    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class)->orderBy('sort_order');
    }

    /**
     * @return BelongsToMany<Product, $this>
     */
    public function relatedProducts(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'product_related', 'product_id', 'related_product_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function mainImage(): ?ProductMedia
    {
        return $this->media->firstWhere('is_main', true)
            ?? $this->media->firstWhere('type', 'image');
    }

    /**
     * Alt text for one of this product's media items: the admin-entered text when
     * there is one, otherwise the product name, numbered in gallery order ("Name 01",
     * "Name 02", ...) when the product has more than one image.
     */
    public function mediaAltText(ProductMedia $media): string
    {
        $custom = trim((string) $media->alt_text);

        if ($custom !== '') {
            return $custom;
        }

        if ($media->type !== 'image') {
            return $this->name.' video';
        }

        $images = $this->media->where('type', 'image')->values();

        if ($images->count() < 2) {
            return $this->name;
        }

        $position = $images->search(fn (ProductMedia $image): bool => $image->is($media));

        return $position === false
            ? $this->name
            : sprintf('%s %02d', $this->name, $position + 1);
    }

    public function effectivePrice(): ?string
    {
        if ($this->regular_price === null) {
            return null;
        }

        return $this->sale_price !== null && $this->sale_price < $this->regular_price
            ? $this->sale_price
            : $this->regular_price;
    }

    /** Flagged "On sale" and still priced below the regular price (see scopeOnSale). */
    public function isOnSale(): bool
    {
        return $this->is_on_sale
            && $this->sale_price !== null
            && $this->regular_price !== null
            && (float) $this->sale_price < (float) $this->regular_price;
    }

    /** Whole percent off the regular price while on sale (rounded down), or null. */
    public function discountPercent(): ?int
    {
        if (! $this->isOnSale()) {
            return null;
        }

        $percent = (int) floor((1 - (float) $this->sale_price / (float) $this->regular_price) * 100);

        return $percent > 0 ? $percent : null;
    }

    /**
     * @param  Builder<Product>  $query
     * @return Builder<Product>
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'published');
    }

    /**
     * @param  Builder<Product>  $query
     * @return Builder<Product>
     */
    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where('is_featured', true);
    }

    /**
     * @param  Builder<Product>  $query
     * @return Builder<Product>
     */
    public function scopeNewArrivals(Builder $query): Builder
    {
        return $query->where('is_new', true);
    }

    /**
     * Flagged "On sale" and still priced below the regular price: the form
     * enforces this on save, and the query re-checks it in case prices change
     * another way (e.g. an import).
     *
     * @param  Builder<Product>  $query
     * @return Builder<Product>
     */
    public function scopeOnSale(Builder $query): Builder
    {
        return $query->where('is_on_sale', true)
            ->whereNotNull('sale_price')
            ->whereNotNull('regular_price')
            ->whereColumn('sale_price', '<', 'regular_price');
    }
}
