<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Settings\UpdateAboutSettingsRequest;
use App\Http\Requests\Admin\Settings\UpdateAuthSettingsRequest;
use App\Http\Requests\Admin\Settings\UpdateCatalogSeoSettingsRequest;
use App\Http\Requests\Admin\Settings\UpdateGeneralSettingsRequest;
use App\Http\Requests\Admin\Settings\UpdateMessengerSettingsRequest;
use App\Http\Requests\Admin\Settings\UpdateTrackingSettingsRequest;
use App\Http\Requests\Admin\Settings\UpdateWhatsappSettingsRequest;
use App\Models\Setting;
use App\Services\BannerImageService;
use App\Services\SettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Inertia\Inertia;
use Inertia\Response;

class SettingsController extends Controller
{
    public function __construct(private readonly SettingsService $settings) {}

    public function edit(): Response
    {
        $this->authorize('view', Setting::class);

        $canManageTracking = request()->user()?->can('manageTracking', Setting::class) ?? false;

        return Inertia::render('admin/settings/Index', [
            'general' => $this->settings->group('general'),
            'authSettings' => $this->settings->group('auth'),
            'whatsapp' => $this->settings->group('whatsapp'),
            'messenger' => $this->settings->group('messenger'),
            'about' => $this->settings->aboutPage(),
            'catalog' => $this->settings->group('catalog'),
            'seo' => $this->settings->group('seo'),
            // Raw scripts are only sent to admins who may edit them (Mother Admin).
            'tracking' => $canManageTracking ? $this->settings->group('tracking') : [],
            'canManageTracking' => $canManageTracking,
        ]);
    }

    public function updateGeneral(UpdateGeneralSettingsRequest $request): RedirectResponse
    {
        $this->persist('general', $request->validated());

        return $this->backWithToast('General settings saved.');
    }

    public function updateAuth(UpdateAuthSettingsRequest $request): RedirectResponse
    {
        $this->persist('auth', $request->validated());

        return $this->backWithToast('Authentication settings saved.');
    }

    public function updateWhatsapp(UpdateWhatsappSettingsRequest $request): RedirectResponse
    {
        $this->persist('whatsapp', $request->validated());

        return $this->backWithToast('WhatsApp settings saved.');
    }

    public function updateMessenger(UpdateMessengerSettingsRequest $request): RedirectResponse
    {
        $this->persist('messenger', $request->validated());

        return $this->backWithToast('Messenger settings saved.');
    }

    public function updateAbout(UpdateAboutSettingsRequest $request, BannerImageService $images): RedirectResponse
    {
        $data = $request->validated();
        unset($data['hero_image'], $data['remove_hero_image']);
        $data['principles'] = array_map(
            fn (array $principle) => ['title' => $principle['title'], 'text' => $principle['text']],
            array_values($data['principles']),
        );

        // A new upload replaces the hero image; "Remove" goes back to the default.
        $oldImage = $this->settings->get('about', 'hero_image');
        $oldImage = is_string($oldImage) ? $oldImage : null;
        $file = $request->file('hero_image');
        $newImage = match (true) {
            $file instanceof UploadedFile => $images->render($file, 'about', 'hero_image'),
            $request->boolean('remove_hero_image') => null,
            default => $oldImage,
        };

        $this->persist('about', $data);

        if ($newImage !== $oldImage) {
            $this->settings->set('about', 'hero_image', $newImage);
            $images->delete($oldImage);
        }

        return $this->backWithToast('About page saved.');
    }

    public function updateCatalogSeo(UpdateCatalogSeoSettingsRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $this->settings->set('catalog', 'page_size', $data['page_size']);
        $this->settings->set('catalog', 'featured_limit', $data['featured_limit']);
        if (isset($data['delivery_note'])) {
            $this->settings->set('catalog', 'delivery_note', $data['delivery_note']);
        }
        $this->settings->set('seo', 'default_title', $data['default_title'] ?? null);
        $this->settings->set('seo', 'default_description', $data['default_description'] ?? null);
        $this->settings->set('seo', 'google_site_verification', ($data['google_site_verification'] ?? null) ?: null);
        $this->settings->set('seo', 'bing_site_verification', ($data['bing_site_verification'] ?? null) ?: null);

        return $this->backWithToast('Catalog & SEO settings saved.');
    }

    public function updateTracking(UpdateTrackingSettingsRequest $request): RedirectResponse
    {
        $this->persist('tracking', $request->validated());

        return $this->backWithToast('Tracking scripts saved.');
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function persist(string $group, array $data): void
    {
        foreach ($data as $key => $value) {
            $this->settings->set($group, $key, $value);
        }
    }

    private function backWithToast(string $message): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => $message]);

        return back();
    }
}
