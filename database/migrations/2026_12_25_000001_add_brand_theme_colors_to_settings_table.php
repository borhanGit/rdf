<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        $defaults = [
            'primary_brand_color' => '#E60000',
            'button_hover_color' => '#B80000',
            'secondary_card_bg' => '#F2EFE9',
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
                'primary_brand_color',
                'button_hover_color',
                'secondary_card_bg',
            ])
            ->delete();
    }
};
