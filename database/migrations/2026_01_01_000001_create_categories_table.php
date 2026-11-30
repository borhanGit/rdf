<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code', 10)->nullable()->unique();
            $table->string('slug')->unique();
            $table->boolean('is_active')->default(true);
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_curated')->default(false);
            $table->timestamps();
            $table->index(['is_featured', 'is_active'], 'idx_categories_featured');
            $table->index(['is_curated', 'is_active'], 'idx_categories_curated');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('categories');
    }
};
