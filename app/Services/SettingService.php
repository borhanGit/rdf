<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class SettingService
{
    /**
     * Default FAQ content for the Help & Support page (used until the
     * admin saves their own list under Settings → Help & Support).
     */
    public static function defaultHelpFaqs(): array
    {
        return [
            [
                'q' => 'How long does delivery take?',
                'a' => 'Inside Dhaka we deliver within 1–2 business days. Outside Dhaka takes 3–5 business days depending on your location.',
            ],
            [
                'q' => 'What payment methods do you accept?',
                'a' => 'We accept Cash on Delivery (COD) and online card payments via Stripe. Available options are shown at checkout.',
            ],
            [
                'q' => 'How can I track my order?',
                'a' => 'Sign in and go to My Account → Orders to see the live status of every order. We also send updates through notifications.',
            ],
            [
                'q' => 'What is your return and refund policy?',
                'a' => 'If you receive a damaged or wrong product, contact us within 24 hours with your order number and photos. We will arrange a replacement or refund.',
            ],
        ];
    }

    /**
     * The Help & Support FAQ list — stored JSON, falls back to defaults.
     */
    public function getHelpFaqs(): array
    {
        $faqs = json_decode((string) Setting::get('help_faqs', ''), true);

        if (! is_array($faqs) || $faqs === []) {
            return self::defaultHelpFaqs();
        }

        return collect($faqs)
            ->map(fn ($faq) => [
                'q' => (string) ($faq['q'] ?? ''),
                'a' => (string) ($faq['a'] ?? ''),
            ])
            ->filter(fn ($faq) => $faq['q'] !== '' && $faq['a'] !== '')
            ->values()
            ->all();
    }

    /**
     * Persist the Help & Support FAQ list from Settings.
     */
    public function updateHelpFaqs(array $data): void
    {
        $faqs = collect($data['help_faqs'])
            ->map(fn ($faq) => [
                'q' => trim((string) ($faq['q'] ?? '')),
                'a' => trim((string) ($faq['a'] ?? '')),
            ])
            ->filter(fn ($faq) => $faq['q'] !== '' && $faq['a'] !== '')
            ->values()
            ->all();

        Setting::set('help_faqs', json_encode($faqs));
    }

    /**
     * Persist the Store Profile (branding) section.
     */
    public function updateBranding(array $data, ?UploadedFile $logo = null, ?UploadedFile $favicon = null): void
    {
        Setting::set('site_name', $data['site_name']);
        Setting::set('site_tagline', $data['site_tagline'] ?? '');
        Setting::set('store_mission', $data['store_mission'] ?? '');
        Setting::set('store_address', $data['store_address'] ?? '');
        Setting::set('store_phone', $data['store_phone'] ?? '');
        Setting::set('store_email', $data['store_email'] ?? '');
        Setting::set('currency', $data['currency']);

        if ($logo) {
            $this->storeUploadedSetting('site_logo', $logo, 'settings/logo');
        } elseif (! empty($data['logo_media_id']) && ($media = Media::find($data['logo_media_id']))) {
            Setting::set('site_logo', app(MediaLibraryService::class)->relativePublicPath($media));
        }

        if ($favicon) {
            $this->storeUploadedSetting('site_icon', $favicon, 'settings/favicon');
        } elseif (! empty($data['favicon_media_id']) && ($media = Media::find($data['favicon_media_id']))) {
            Setting::set('site_icon', app(MediaLibraryService::class)->relativePublicPath($media));
        }

        if (! empty($data['remove_footer_logo'])) {
            Setting::set('footer_logo', '');
        } elseif (! empty($data['footer_logo']) && $data['footer_logo'] instanceof UploadedFile) {
            $this->storeUploadedSetting('footer_logo', $data['footer_logo'], 'settings/footer');
        } elseif (! empty($data['footer_logo_media_id']) && ($media = Media::find($data['footer_logo_media_id']))) {
            Setting::set('footer_logo', app(MediaLibraryService::class)->relativePublicPath($media));
        }
    }

    /**
     * Persist the Payment Methods section (COD charges + payment method selection).
     */
    public function updatePayments(array $data): void
    {
        Setting::set('cod_charge_inside', $data['cod_charge_inside'] ?? 0);
        Setting::set('cod_charge_outside', $data['cod_charge_outside'] ?? 0);

        $existing = collect(explode(',', Setting::get('payment_methods', '')))
            ->map(fn ($m) => trim($m))->filter()->values();

        $incoming = collect($data['payment_methods'] ?? [])->map(fn ($m) => trim($m))->filter();

        $methods = $existing->merge($incoming)->unique()->values();
        Setting::set('payment_methods', implode(',', $methods->all()));
    }

    /**
     * Persist the Stripe configuration and toggle its availability.
     */
    public function updateStripe(array $data): void
    {
        Setting::set('stripe_key', $data['stripe_key'] ?? '');
        Setting::set('stripe_secret', $data['stripe_secret'] ?? '');

        $existing = collect(explode(',', Setting::get('payment_methods', '')))
            ->map(fn ($m) => trim($m))->filter()->values();

        if (! empty($data['stripe_enabled'])) {
            $methods = $existing->push('stripe')->unique()->values();
        } else {
            $methods = $existing->filter(fn ($m) => $m !== 'stripe')->values();
        }

        Setting::set('payment_methods', implode(',', $methods->all()));
    }

    /**
     * Persist the SSLCommerz configuration and toggle its availability.
     */
    public function updateSslcommerz(array $data): void
    {
        Setting::set('sslcommerz_store_id', $data['sslcommerz_store_id'] ?? '');
        Setting::set('sslcommerz_store_passwd', $data['sslcommerz_store_passwd'] ?? '');
        Setting::set('sslcommerz_sandbox', ! empty($data['sslcommerz_sandbox']) ? '1' : '0');

        $existing = collect(explode(',', Setting::get('payment_methods', '')))
            ->map(fn ($m) => trim($m))->filter()->values();

        if (! empty($data['sslcommerz_enabled'])) {
            $methods = $existing->push('sslcommerz')->unique()->values();
        } else {
            $methods = $existing->filter(fn ($m) => $m !== 'sslcommerz')->values();
        }

        Setting::set('payment_methods', implode(',', $methods->all()));
    }

    /**
     * Persist the Free Delivery settings.
     */
    public function updateFreeDelivery(array $data): void
    {
        Setting::set('free_delivery_rule1_enabled', ! empty($data['free_delivery_rule1_enabled']));
        Setting::set('free_delivery_min_amount', (float) ($data['free_delivery_min_amount'] ?? 0));
        Setting::set('free_delivery_rule2_enabled', ! empty($data['free_delivery_rule2_enabled']));
        Setting::set('free_delivery_start_date', $data['free_delivery_start_date'] ?? null);
        Setting::set('free_delivery_end_date', $data['free_delivery_end_date'] ?? null);
    }

    /**
     * Persist the Star Customer rewards section.
     */
    public function updateStarCustomer(array $data): void
    {
        Setting::set('star_customer_enabled', ! empty($data['star_customer_enabled']));
        Setting::set('star_customer_threshold', (float) ($data['star_customer_threshold'] ?? 0));
        Setting::set('star_customer_discount_type', $data['star_customer_discount_type'] ?? 'percentage');
        Setting::set('star_customer_discount_value', (float) ($data['star_customer_discount_value'] ?? 0));
    }

    /**
     * Persist the SMS due-reminder settings.
     */
    public function updateSms(array $data): void
    {
        Setting::set('sms_enabled', ! empty($data['sms_enabled']));
        Setting::set('sms_first_reminder_days', (int) $data['sms_first_reminder_days']);
        Setting::set('sms_repeat_days', (int) $data['sms_repeat_days']);
        Setting::set('sms_template', (string) $data['sms_template']);
        Setting::set('sms_rate_per_sms', $data['sms_rate_per_sms'] ?? '');
        Setting::set('sms_low_balance_alert', (int) ($data['sms_low_balance_alert'] ?? 100));
    }

    /**
     * Persist the Social Media links.
     */
    public function updateSocialMedia(array $data): void
    {
        $fields = ['social_facebook', 'social_instagram', 'social_youtube', 'social_tiktok', 'social_twitter'];

        foreach ($fields as $field) {
            Setting::set($field, $data[$field] ?? '');
        }
    }

    /**
     * Return the stored banners with a resolved preview URL for the admin list.
     */
    public function getBanners(): array
    {
        $banners = json_decode(Setting::get('hero_slides', '[]'), true) ?: [];

        // Migrate legacy banners (stored before `id` existed) by assigning a
        // stable id and persisting the canonical shape.
        $needsMigration = false;
        foreach ($banners as $banner) {
            if (! isset($banner['id'])) {
                $needsMigration = true;
                break;
            }
        }

        if ($needsMigration) {
            $canonical = array_map(fn ($banner) => [
                'id' => (string) Str::random(8),
                'name' => $banner['name'] ?? '',
                'url' => $banner['url'] ?? '',
                'image' => $banner['image'] ?? null,
            ], $banners);
            Setting::set('hero_slides', json_encode($canonical));
            $banners = $canonical;
        }

        return array_map(function ($banner) {
            $banner['name'] = $banner['name'] ?? '';
            $banner['url'] = $banner['url'] ?? '';
            $banner['preview'] = ! empty($banner['image'])
                ? optional(Media::find($banner['image']))->getUrl()
                : null;

            return $banner;
        }, $banners);
    }

    /**
     * Create a new homepage banner.
     */
    public function createBanner(array $data, ?UploadedFile $image): void
    {
        $hero = Setting::firstOrCreate(['key' => 'hero_slides'], ['value' => '[]']);
        $banners = json_decode(Setting::get('hero_slides', '[]'), true) ?: [];

        $mediaId = null;
        if ($image) {
            $media = $hero->addMedia($image)->toMediaCollection('slides');
            $mediaId = $media->id;
        } elseif (! empty($data['image_media_id']) && Media::whereKey($data['image_media_id'])->exists()) {
            $mediaId = (int) $data['image_media_id'];
        }

        $banners[] = [
            'id' => Str::random(8),
            'name' => $data['name'] ?? '',
            'subtitle' => $data['subtitle'] ?? '',
            'url' => $data['url'] ?? '',
            'image' => $mediaId,
        ];

        Setting::set('hero_slides', json_encode($banners));
    }

    /**
     * Update an existing banner by its id, replacing the image when a new
     * file is supplied.
     */
    public function updateBanner(string $id, array $data, ?UploadedFile $image): void
    {
        $hero = Setting::firstOrCreate(['key' => 'hero_slides'], ['value' => '[]']);
        $banners = json_decode(Setting::get('hero_slides', '[]'), true) ?: [];

        foreach ($banners as &$banner) {
            if (($banner['id'] ?? null) === $id) {
                $banner['name'] = $data['name'] ?? ($banner['name'] ?? '');
                $banner['subtitle'] = $data['subtitle'] ?? ($banner['subtitle'] ?? '');
                $banner['url'] = $data['url'] ?? ($banner['url'] ?? '');

                if ($image) {
                    $this->deleteOwnedSettingMedia($banner['image'] ?? null);
                    $media = $hero->addMedia($image)->toMediaCollection('slides');
                    $banner['image'] = $media->id;
                } elseif (! empty($data['image_media_id']) && Media::whereKey($data['image_media_id'])->exists()) {
                    $this->deleteOwnedSettingMedia($banner['image'] ?? null);
                    $banner['image'] = (int) $data['image_media_id'];
                }
                break;
            }
        }

        Setting::set('hero_slides', json_encode($banners));
    }

    /**
     * Delete a banner by its id and remove its media.
     */
    public function deleteBanner(string $id): void
    {
        $hero = Setting::firstOrCreate(['key' => 'hero_slides'], ['value' => '[]']);
        $banners = json_decode(Setting::get('hero_slides', '[]'), true) ?: [];

        $banners = array_values(array_filter($banners, function ($banner) use ($id) {
            if (($banner['id'] ?? null) === $id) {
                $this->deleteOwnedSettingMedia($banner['image'] ?? null);

                return false;
            }

            return true;
        }));

        Setting::set('hero_slides', json_encode($banners));
    }

    /**
     * Return the single "Today's Deal" banner (image + active flag + link)
     * with a resolved preview URL, or null when none has been uploaded.
     */
    public function getTodaysDealBanner(): ?array
    {
        $banner = json_decode(Setting::get('todays_deal_banner', ''), true);

        if (empty($banner)) {
            return null;
        }

        $banner['preview'] = ! empty($banner['image'])
            ? optional(Media::find($banner['image']))->getUrl()
            : null;

        return $banner;
    }

    /**
     * Create or replace the single "Today's Deal" banner. A new image always
     * replaces the previous one (the old media is removed). The `active` flag
     * and optional `link` are persisted alongside.
     */
    public function updateTodaysDealBanner(array $data, ?UploadedFile $image): void
    {
        $hero = Setting::firstOrCreate(['key' => 'todays_deal_banner'], ['value' => '']);
        $banner = json_decode(Setting::get('todays_deal_banner', ''), true) ?: [];

        if ($image) {
            $this->deleteOwnedSettingMedia($banner['image'] ?? null);
            $media = $hero->addMedia($image)->toMediaCollection('slides');
            $banner['image'] = $media->id;
        } elseif (! empty($data['image_media_id']) && Media::whereKey($data['image_media_id'])->exists()) {
            $this->deleteOwnedSettingMedia($banner['image'] ?? null);
            $banner['image'] = (int) $data['image_media_id'];
        }

        $banner['active'] = ! empty($data['active']);
        $banner['link'] = $data['link'] ?? ($banner['link'] ?? '');

        Setting::set('todays_deal_banner', json_encode($banner));
    }

    /**
     * Remove the single "Today's Deal" banner and its media.
     */
    public function deleteTodaysDealBanner(): void
    {
        $banner = json_decode(Setting::get('todays_deal_banner', ''), true) ?: [];

        $this->deleteOwnedSettingMedia($banner['image'] ?? null);

        Setting::set('todays_deal_banner', '');
    }

    /**
     * Only delete a Media record when it was directly owned by Setting (not
     * reused from the central MediaLibrary or another model).
     */
    protected function deleteOwnedSettingMedia($mediaId): void
    {
        if (empty($mediaId)) {
            return;
        }

        $media = Media::find($mediaId);
        if ($media && $media->model_type === Setting::class) {
            $media->delete();
        }
    }

    /**
     * Persist the Chat (WhatsApp & Facebook Messenger) settings.
     */
    public function updateChat(array $data): void
    {
        Setting::set('whatsapp_chat_enabled', ! empty($data['whatsapp_chat_enabled']) ? '1' : '0');
        Setting::set('whatsapp_number', trim((string) ($data['whatsapp_number'] ?? '')));
        Setting::set('whatsapp_message', trim((string) ($data['whatsapp_message'] ?? '')));

        $messenger = trim((string) ($data['messenger_username'] ?? ''));
        $messenger = preg_replace('#^https?://(www\.)?(m\.me|facebook\.com)/#i', '', $messenger);
        $messenger = trim((string) $messenger, '/');

        Setting::set('messenger_chat_enabled', ! empty($data['messenger_chat_enabled']) ? '1' : '0');
        Setting::set('messenger_username', $messenger);
    }

    protected function storeUploadedSetting(string $key, UploadedFile $file, string $dir): string
    {
        $path = $file->store($dir, 'public');
        Setting::set($key, $path);

        return $path;
    }
}
