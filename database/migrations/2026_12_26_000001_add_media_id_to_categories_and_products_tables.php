<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->unsignedBigInteger('media_id')->nullable()->after('slug')->index();
        });

        Schema::table('products', function (Blueprint $table) {
            $table->json('reused_media_ids')->nullable()->after('slug');
        });
    }

    public function down(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->dropIndex(['media_id']);
            $table->dropColumn('media_id');
        });

        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('reused_media_ids');
        });
    }
};
