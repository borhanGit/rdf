<?php

namespace App\Http\Controllers;

use App\Services\SettingService;

class PageController extends Controller
{
    /**
     * Public Help & Support page — FAQ list from Settings, contact
     * details pulled by the view from the Branding settings.
     */
    public function helpSupport()
    {
        return view('pages.help-support', [
            'title' => 'Help & Support',
            'faqs' => app(SettingService::class)->getHelpFaqs(),
        ]);
    }
}
