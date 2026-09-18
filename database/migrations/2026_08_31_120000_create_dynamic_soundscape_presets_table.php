<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('dynamic_soundscape_presets', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique()->comment('Unique identifier for the preset');
            $table->string('name')->comment('Display name for users');
            $table->text('description')->nullable()->comment('Detailed description of the preset');
            $table->text('suggested_use')->nullable()->comment('Recommended use case');
            $table->string('category')->default('general')->comment('Category: sleep, focus, relax, meditation, etc.');
            $table->json('settings')->comment('Complete preset settings including monaural, isochronic, nature, voice, etc.');
            $table->boolean('is_active')->default(true)->comment('Whether this preset is available to users');
            $table->boolean('is_featured')->default(false)->comment('Whether to feature this preset in the app');
            $table->unsignedInteger('sort_order')->default(0)->comment('Display order');
            $table->timestamps();

            $table->index('is_active');
            $table->index('category');
            $table->index('sort_order');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('dynamic_soundscape_presets');
    }
};
