<?php

namespace App\Http\Requests\Admin\Product;

use App\Models\Product;
use App\Services\ProductMediaService;
use App\Support\FieldLimits;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProductRequest extends FormRequest
{
    use ChecksPublishPermission;
    use PreparesProductLists;

    public function authorize(): bool
    {
        return $this->user()?->can('create', Product::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', FieldLimits::max('product.name')],
            'slug' => ['nullable', 'string', FieldLimits::max('product.slug')],
            'sku' => ['required', 'string', FieldLimits::max('product.sku'), Rule::unique('products', 'sku')],
            'model_number' => ['nullable', 'string', FieldLimits::max('product.model_number')],
            'brand_id' => ['nullable', 'integer', 'exists:brands,id'],
            'short_description' => ['nullable', 'string', FieldLimits::max('product.short_description')],
            'full_description' => ['nullable', 'string', FieldLimits::max('product.full_description')],
            'status' => ['required', Rule::in(['draft', 'published', 'archived'])],
            'is_featured' => ['boolean'],
            'is_new' => ['boolean'],
            'is_on_sale' => ['boolean'],
            'show_price' => ['sometimes', 'boolean'],
            'show_stock' => ['sometimes', 'boolean'],
            // "On sale" needs a sale price below the regular price (lt:regular_price).
            'regular_price' => ['nullable', 'required_if_accepted:is_on_sale', 'numeric', 'min:0', 'max:'.FieldLimits::get('number.price')],
            'sale_price' => ['nullable', 'required_if_accepted:is_on_sale', 'numeric', 'min:0', 'max:'.FieldLimits::get('number.price'), 'lt:regular_price'],
            'currency' => ['nullable', 'string', 'size:3'],
            'stock_quantity' => ['sometimes', 'integer', 'min:0', 'max:'.FieldLimits::get('number.stock_quantity')],
            'stock_status' => ['required', Rule::in(['in_stock', 'out_of_stock', 'backorder', 'on_order'])],
            'seo_title' => ['nullable', 'string', FieldLimits::max('product.seo_title')],
            'seo_description' => ['nullable', 'string', FieldLimits::max('product.seo_description')],
            'seo_keywords' => ['nullable', 'string', FieldLimits::max('product.seo_keywords')],
            'canonical_url' => ['nullable', 'url:http,https', FieldLimits::max('product.canonical_url')],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'subcategory_id' => ['nullable', 'integer', Rule::exists('subcategories', 'id')->where('category_id', $this->input('category_id'))],
            'tag_ids' => ['nullable', 'array'],
            'tag_ids.*' => ['integer', 'exists:tags,id'],
            'related_product_ids' => ['nullable', 'array'],
            'related_product_ids.*' => ['integer', 'exists:products,id'],
            ...$this->listRules(null),
            'images' => ['nullable', 'array', 'max:'.ProductMediaService::MAX_IMAGES],
            'images.*' => [
                'nullable',
                'file',
                'image',
                'mimes:'.implode(',', ProductMediaService::IMAGE_FORMATS),
                'max:'.ProductMediaService::MAX_IMAGE_UPLOAD_SIZE_KB,
                'dimensions:max_width='.ProductMediaService::MAX_IMAGE_SOURCE_DIMENSION
                    .',max_height='.ProductMediaService::MAX_IMAGE_SOURCE_DIMENSION,
            ],
        ];
    }

    /**
     * Name the offending image by position instead of "images.2".
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        $attributes = [
            'name' => 'name',
            'sku' => 'SKU',
            'category_id' => 'category',
            'subcategory_id' => 'subcategory',
            'brand_id' => 'brand',
            'stock_status' => 'stock status',
            'status' => 'status',
            'regular_price' => 'regular price',
            'sale_price' => 'sale price',
            'seo_title' => 'SEO title',
            'seo_description' => 'SEO description',
            ...$this->listAttributes(),
        ];

        foreach (array_keys((array) $this->file('images', [])) as $index) {
            $attributes["images.{$index}"] = 'image '.($index + 1);
        }

        return $attributes;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'sku.unique' => 'This SKU is already used by another product. If you deleted that product, restore it or delete it permanently from the trash.',
            'regular_price.required_if_accepted' => 'Set a regular price to show this product as on sale.',
            'sale_price.required_if_accepted' => 'Set a sale price lower than the regular price to show this product as on sale.',
            'images.*.mimes' => ':Attribute must be WebP, JPG or PNG.',
            'images.*.image' => ':Attribute must be WebP, JPG or PNG.',
            'images.*.max' => ':Attribute must be '.(ProductMediaService::MAX_IMAGE_UPLOAD_SIZE_KB / 1024).' MB or smaller.',
            'images.*.dimensions' => ':Attribute can be at most '.ProductMediaService::MAX_IMAGE_SOURCE_DIMENSION.'px on either side.',
        ];
    }
}
