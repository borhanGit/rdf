<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        $defaults = [
            'enable_fb_reels' => '0',
            'fb_page_id' => null,
            'fb_page_access_token' => null,
            'fb_reels_limit' => '6',
        ];

        foreach ($defaults as $key => $value) {
            DB::table('settings')->updateOrInsert(
                ['key' => $key],
                ['value' => $value, 'updated_at' => $now, 'created_at' => $now]
            );
        }
    }

    public function down(): void
    {
        DB::table('settings')
            ->whereIn('key', [
                'enable_fb_reels',
                'fb_page_id',
                'fb_page_access_token',
                'fb_reels_limit',
            ])
            ->delete();
    }
};
