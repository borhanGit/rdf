<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\TestSmsRequest;
use App\Http\Requests\Admin\UpdateBannerRequest;
use App\Http\Requests\Admin\UpdateBrandingRequest;
use App\Http\Requests\Admin\UpdateChatRequest;
use App\Http\Requests\Admin\UpdateFacebookReelsRequest;
use App\Http\Requests\Admin\UpdateFreeDeliveryRequest;
use App\Http\Requests\Admin\UpdateHelpSupportRequest;
use App\Http\Requests\Admin\UpdatePaymentMethodsRequest;
use App\Http\Requests\Admin\UpdateSmsRequest;
use App\Http\Requests\Admin\UpdateSocialMediaRequest;
use App\Http\Requests\Admin\UpdateSslcommerzRequest;
use App\Http\Requests\Admin\UpdateStarCustomerRequest;
use App\Http\Requests\Admin\UpdateStripeRequest;
use App\Http\Requests\Admin\UpdateThemeColorsRequest;
use App\Http\Requests\Admin\UpdateTodaysDealBannerRequest;
use App\Models\Setting;
use App\Services\FacebookReelsService;
use App\Services\SettingService;
use App\Services\SmsService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Spatie\Permission\Models\Role;

class SettingController extends Controller
{
    public function __construct()
    {
        $this->middleware(['permission:view_settings'])->only(['index']);
        $this->middleware(['permission:update_settings'])->only(['updateBranding', 'updatePayments', 'updateStripe', 'updateSslcommerz', 'updateFreeDelivery', 'updateStarCustomer', 'updateHelpFaqs', 'storeBanner', 'updateBanner', 'deleteBanner', 'updateTodaysDealBanner', 'deleteTodaysDealBanner', 'updateSocialMedia', 'updateThemeColors', 'updateChat', 'updateFacebookReels', 'syncFacebookReels', 'updateSms', 'testSms', 'refreshSmsBalance', 'clearHomepageCache']);
    }

    public function clearHomepageCache(FacebookReelsService $reelsService)
    {
        Cache::forget('all_settings');
        Cache::forget('homepage_v2');
        Cache::forget('nav_categories');
        $reelsService->clearCache();
        Artisan::call('view:clear');

        return back()->with('success', 'All frontend caches cleared.');
    }

    public function index()
    {
        return view('admin.settings.index', [
            'settings' => [
                'site_name' => Setting::get('site_name', 'My Store'),
                'site_tagline' => Setting::get('site_tagline', ''),
                'store_mission' => Setting::get('store_mission', ''),
                'store_address' => Setting::get('store_address', ''),
                'store_phone' => Setting::get('store_phone', ''),
                'store_email' => Setting::get('store_email', ''),
                'currency' => Setting::get('currency', 'BDT'),
                'payment_methods' => Setting::get('payment_methods', 'cod,stripe'),
                'cod_charge_inside' => Setting::get('cod_charge_inside', 0),
                'cod_charge_outside' => Setting::get('cod_charge_outside', 0),
                'stripe_key' => Setting::get('stripe_key', ''),
                'stripe_secret' => Setting::get('stripe_secret', ''),
                'sslcommerz_store_id' => Setting::get('sslcommerz_store_id', ''),
                'sslcommerz_store_passwd' => Setting::get('sslcommerz_store_passwd', ''),
                'sslcommerz_sandbox' => (string) Setting::get('sslcommerz_sandbox', '1'),
                'site_logo' => Setting::get('site_logo', ''),
                'site_icon' => Setting::get('site_icon', ''),
                'footer_logo' => Setting::get('footer_logo', ''),
                'star_customer_enabled' => Setting::get('star_customer_enabled', false),
                'star_customer_threshold' => Setting::get('star_customer_threshold', 0),
                'star_customer_discount_type' => Setting::get('star_customer_discount_type', 'percentage'),
                'star_customer_discount_value' => Setting::get('star_customer_discount_value', 0),
                'free_delivery_rule1_enabled' => Setting::get('free_delivery_rule1_enabled', false),
                'free_delivery_min_amount' => Setting::get('free_delivery_min_amount', 0),
                'free_delivery_rule2_enabled' => Setting::get('free_delivery_rule2_enabled', false),
                'free_delivery_start_date' => Setting::get('free_delivery_start_date', ''),
                'free_delivery_end_date' => Setting::get('free_delivery_end_date', ''),
                'social_facebook' => Setting::get('social_facebook', ''),
                'social_instagram' => Setting::get('social_instagram', ''),
                'social_youtube' => Setting::get('social_youtube', ''),
                'social_tiktok' => Setting::get('social_tiktok', ''),
                'social_twitter' => Setting::get('social_twitter', ''),
                'frontend_bg_color' => Setting::get('frontend_bg_color', '#fbf7f0'),
                'frontend_text_color' => Setting::get('frontend_text_color', '#0f3329'),
                'topbar_bg_color' => Setting::get('topbar_bg_color', '#0f3329'),
                'topbar_text_color' => Setting::get('topbar_text_color', '#dcebe4'),
                'navbar_bg_color' => Setting::get('navbar_bg_color', '#0b2620'),
                'navbar_text_color' => Setting::get('navbar_text_color', '#ffffff'),
                'footer_bg_color' => Setting::get('footer_bg_color', '#0b2620'),
                'footer_text_color' => Setting::get('footer_text_color', '#dcebe4'),
                'primary_brand_color' => Setting::get('primary_brand_color', '#E60000'),
                'button_hover_color' => Setting::get('button_hover_color', '#B80000'),
                'secondary_card_bg' => Setting::get('secondary_card_bg', '#F2EFE9'),
                'whatsapp_chat_enabled' => (bool) filter_var(Setting::get('whatsapp_chat_enabled', false), FILTER_VALIDATE_BOOLEAN),
                'whatsapp_number' => Setting::get('whatsapp_number', ''),
                'whatsapp_message' => Setting::get('whatsapp_message', ''),
                'messenger_chat_enabled' => (bool) filter_var(Setting::get('messenger_chat_enabled', false), FILTER_VALIDATE_BOOLEAN),
                'messenger_username' => Setting::get('messenger_username', ''),
                'enable_fb_reels' => (bool) filter_var(Setting::get('enable_fb_reels', false), FILTER_VALIDATE_BOOLEAN),
                'fb_page_id' => Setting::get('fb_page_id', ''),
                'fb_page_access_token' => Setting::get('fb_page_access_token', ''),
                'fb_reels_limit' => (int) Setting::get('fb_reels_limit', 6),
                'help_faqs' => app(SettingService::class)->getHelpFaqs(),
                'sms_enabled' => (bool) filter_var(Setting::get('sms_enabled'), FILTER_VALIDATE_BOOLEAN),
                'sms_first_reminder_days' => (int) Setting::get('sms_first_reminder_days', 7),
                'sms_repeat_days' => (int) Setting::get('sms_repeat_days', 7),
                'sms_template' => (string) Setting::get('sms_template', SmsService::DEFAULT_TEMPLATE),
                'sms_rate_per_sms' => (string) Setting::get('sms_rate_per_sms', ''),
                'sms_low_balance_alert' => (int) Setting::get('sms_low_balance_alert', 100),
            ],
            'banners' => app(SettingService::class)->getBanners(),
            'todaysDealBanner' => app(SettingService::class)->getTodaysDealBanner(),
            'roles' => Role::with('permissions')->orderBy('name')->get(),
            'smsBalance' => app(SmsService::class)->getBalance(),
            'smsBalanceCheckedAt' => Cache::get('sms.balance_checked_at'),
            'smsGateway' => app(SmsService::class)->gatewayStatus(),
        ]);
    }

    /**
     * Save the Store Profile / Branding section.
     */
    public function updateBranding(UpdateBrandingRequest $request)
    {
        app(SettingService::class)->updateBranding(
            $request->validated(),
            $request->file('logo'),
            $request->file('favicon')
        );

        return redirect()->route('admin.settings.index', ['tab' => 'branding'])
            ->with('success', 'Store profile saved.');
    }

    /**
     * Save the Payment Methods section (COD charges + payment method selection).
     */
    public function updatePayments(UpdatePaymentMethodsRequest $request)
    {
        app(SettingService::class)->updatePayments($request->validated());

        return redirect()->route('admin.settings.index', ['tab' => 'payments'])
            ->with('success', 'Payment methods saved.');
    }

    /**
     * Save the Stripe configuration and toggle its availability.
     */
    public function updateStripe(UpdateStripeRequest $request)
    {
        app(SettingService::class)->updateStripe($request->validated());

        return redirect()->route('admin.settings.index', ['tab' => 'payments'])
            ->with('success', 'Stripe configuration saved.');
    }

    /**
     * Save the SSLCommerz configuration and toggle its availability.
     */
    public function updateSslcommerz(UpdateSslcommerzRequest $request)
    {
        app(SettingService::class)->updateSslcommerz($request->validated());

        return redirect()->route('admin.settings.index', ['tab' => 'payments'])
            ->with('success', 'SSLCommerz configuration saved.');
    }

    /**
     * Save the Free Delivery settings.
     */
    public function updateFreeDelivery(UpdateFreeDeliveryRequest $request)
    {
        app(SettingService::class)->updateFreeDelivery($request->validated());

        return redirect()->route('admin.settings.index', ['tab' => 'payments'])
            ->with('success', 'Free delivery settings saved.');
    }

    /**
     * Save the Help & Support FAQ list.
     */
    public function updateHelpFaqs(UpdateHelpSupportRequest $request)
    {
        app(SettingService::class)->updateHelpFaqs($request->validated());

        return redirect()->route('admin.settings.index', ['tab' => 'help'])
            ->with('success', 'Help & Support content saved.');
    }

    /**
     * Save Social Media links.
     */
    public function updateSocialMedia(UpdateSocialMediaRequest $request)
    {
        app(SettingService::class)->updateSocialMedia($request->validated());

        return redirect()->route('admin.settings.index', ['tab' => 'slider'])
            ->with('success', 'Social media links saved.');
    }

    /**
     * Save the Star Customer rewards section.
     */
    public function updateStarCustomer(UpdateStarCustomerRequest $request)
    {
        app(SettingService::class)->updateStarCustomer($request->validated());

        return redirect()->route('admin.settings.index', ['tab' => 'star'])
            ->with('success', 'Star customer rewards saved.');
    }

    /**
     * Create a new homepage banner.
     */
    public function storeBanner(UpdateBannerRequest $request)
    {
        app(SettingService::class)->createBanner($request->validated(), $request->file('image'));

        return redirect()->route('admin.settings.index', ['tab' => 'slider'])
            ->with('success', 'Banner added.');
    }

    /**
     * Update an existing homepage banner.
     */
    public function updateBanner(UpdateBannerRequest $request, string $banner)
    {
        app(SettingService::class)->updateBanner($banner, $request->validated(), $request->file('image'));

        return redirect()->route('admin.settings.index', ['tab' => 'slider'])
            ->with('success', 'Banner updated.');
    }

    /**
     * Delete a homepage banner.
     */
    public function deleteBanner(string $banner)
    {
        app(SettingService::class)->deleteBanner($banner);

        return redirect()->route('admin.settings.index', ['tab' => 'slider'])
            ->with('success', 'Banner removed.');
    }

    /**
     * Create or replace the single "Today's Deal" banner.
     */
    public function updateTodaysDealBanner(UpdateTodaysDealBannerRequest $request)
    {
        app(SettingService::class)->updateTodaysDealBanner($request->validated(), $request->file('image'));

        return redirect()->route('admin.settings.index', ['tab' => 'slider'])
            ->with('success', 'Today\'s Deal banner saved.');
    }

    /**
     * Remove the single "Today's Deal" banner.
     */
    public function deleteTodaysDealBanner()
    {
        app(SettingService::class)->deleteTodaysDealBanner();

        return redirect()->route('admin.settings.index', ['tab' => 'slider'])
            ->with('success', 'Today\'s Deal banner removed.');
    }

    /**
     * Save the SMS due-reminder tab.
     */
    public function updateSms(UpdateSmsRequest $request)
    {
        app(SettingService::class)->updateSms($request->validated());

        return redirect()->route('admin.settings.index', ['tab' => 'sms'])
            ->with('success', 'SMS reminder settings saved.');
    }

    /**
     * Send one test SMS (super-admin only, throttled on the route).
     */
    public function testSms(TestSmsRequest $request)
    {
        abort_unless($request->user()?->is_admin, 403);

        $sms = app(SmsService::class);
        $phone = $sms->normalizePhone($request->input('phone'));

        if ($phone === null) {
            return redirect()->route('admin.settings.index', ['tab' => 'sms'])
                ->withErrors(['sms_test' => 'Enter a valid Bangladeshi number, e.g. 01712345678.']);
        }

        $result = $sms->send($phone, 'Test SMS from '.(string) Setting::get('site_name', config('app.name')).'.');

        if (! $result['success']) {
            return redirect()->route('admin.settings.index', ['tab' => 'sms'])
                ->withErrors(['sms_test' => 'Test SMS failed: '.($result['error'] ?? 'gateway rejected it.')]);
        }

        return redirect()->route('admin.settings.index', ['tab' => 'sms'])
            ->with('success', 'Test SMS sent to '.$phone.'.');
    }

    /**
     * Clear the cached balance and check it again.
     */
    public function refreshSmsBalance()
    {
        $sms = app(SmsService::class);
        $sms->refreshBalance();
        $balance = $sms->getBalance();

        if ($balance['balance'] === null && ! $balance['test_mode']) {
            return redirect()->route('admin.settings.index', ['tab' => 'sms'])
                ->withErrors(['sms_balance' => 'Could not check balance.']);
        }

        return redirect()->route('admin.settings.index', ['tab' => 'sms'])
            ->with('success', 'Balance refreshed.');
    }

    /**
     * Save the Frontend Appearance (background & text colors) section.
     */
    public function updateThemeColors(UpdateThemeColorsRequest $request)
    {
        foreach ($request->validated() as $key => $value) {
            Setting::set($key, $value);
        }

        Cache::forget('homepage_v2');

        return redirect()->route('admin.settings.index', ['tab' => 'slider'])
            ->with('success', 'Frontend colors saved.');
    }

    /**
     * Save the Chat (WhatsApp & Messenger) settings.
     */
    public function updateChat(UpdateChatRequest $request)
    {
        app(SettingService::class)->updateChat($request->validated());

        return redirect()->route('admin.settings.index', ['tab' => 'chat'])
            ->with('success', 'Chat settings saved.');
    }

    /**
     * Save the Facebook Reels Integration settings.
     */
    public function updateFacebookReels(UpdateFacebookReelsRequest $request, FacebookReelsService $reelsService)
    {
        $data = $request->validated();

        $reelsService->clearCache();

        Setting::set('enable_fb_reels', ! empty($data['enable_fb_reels']) ? '1' : '0');
        Setting::set('fb_page_id', trim((string) ($data['fb_page_id'] ?? '')));
        Setting::set('fb_page_access_token', trim((string) ($data['fb_page_access_token'] ?? '')));
        Setting::set('fb_reels_limit', (string) ($data['fb_reels_limit'] ?? 6));

        return redirect()->route('admin.settings.index', ['tab' => 'reels'])
            ->with('success', 'Facebook Reels settings saved.');
    }

    /**
     * Clear the cached reels and immediately sync from Facebook Graph API.
     */
    public function syncFacebookReels(FacebookReelsService $reelsService)
    {
        if (! $reelsService->isEnabled()) {
            $reelsService->clearCache();

            return redirect()->route('admin.settings.index', ['tab' => 'reels'])
                ->with('success', 'Facebook Reels cache cleared.');
        }

        $reels = $reelsService->syncNow();

        if ($reels === []) {
            return redirect()->route('admin.settings.index', ['tab' => 'reels'])
                ->withErrors(['fb_reels' => 'Cache cleared, but no reels were returned. Verify your Page ID, Access Token, and permissions.']);
        }

        return redirect()->route('admin.settings.index', ['tab' => 'reels'])
            ->with('success', count($reels).' Facebook reel(s) synced successfully.');
    }
}
