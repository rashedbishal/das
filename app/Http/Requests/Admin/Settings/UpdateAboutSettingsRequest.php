<?php

namespace App\Http\Requests\Admin\Settings;

use App\Models\Setting;
use App\Services\BannerImageService;
use App\Support\FieldLimits;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateAboutSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manageAbout', Setting::class) ?? false;
    }

    /**
     * Every field is required: the limits are sized so the About page layout holds.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'headline_line_1' => ['required', 'string', FieldLimits::max('about.headline_line')],
            'headline_line_2' => ['required', 'string', FieldLimits::max('about.headline_line')],
            'intro' => ['required', 'string', FieldLimits::max('about.intro')],
            'heading' => ['required', 'string', FieldLimits::max('about.heading')],
            'paragraph_1' => ['required', 'string', FieldLimits::max('about.paragraph')],
            'paragraph_2' => ['required', 'string', FieldLimits::max('about.paragraph')],
            'principles' => ['required', 'array', 'size:3'],
            'principles.*.title' => ['required', 'string', FieldLimits::max('about.principle_title')],
            'principles.*.text' => ['required', 'string', FieldLimits::max('about.principle_text')],
            // Raw upload; BannerImageService crops it to the hero's 1920x1024 WebP.
            'hero_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:20480', 'dimensions:min_width=1200,min_height=640,max_width='.BannerImageService::MAX_SOURCE_DIMENSION.',max_height='.BannerImageService::MAX_SOURCE_DIMENSION],
            'remove_hero_image' => ['nullable', 'boolean'],
            'hero_image_alt' => ['required', 'string', FieldLimits::max('about.hero_image_alt')],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'headline_line_1' => 'headline line 1',
            'headline_line_2' => 'headline line 2',
            'paragraph_1' => 'paragraph 1',
            'paragraph_2' => 'paragraph 2',
            'principles.*.title' => 'card title',
            'principles.*.text' => 'card text',
            'hero_image' => 'hero image',
            'hero_image_alt' => 'hero image alt text',
        ];
    }
}
