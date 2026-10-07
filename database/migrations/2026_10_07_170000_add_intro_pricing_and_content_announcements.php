<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subscription_plans', function (Blueprint $table) {
            $table->decimal('intro_inr_price', 10, 2)->nullable()->after('student_inr_price');
            $table->decimal('intro_student_inr_price', 10, 2)->nullable()->after('intro_inr_price');
            $table->unsignedTinyInteger('intro_months')->default(1)->after('intro_student_inr_price');
        });

        Schema::table('tts_audio_products', function (Blueprint $table) {
            $table->decimal('bundle_sale_price_inr', 10, 2)->nullable()->after('bundle_price_inr');
        });

        Schema::create('content_announcements', function (Blueprint $table) {
            $table->id();
            $table->string('section', 30)->default('coming_next');
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('action_url')->nullable();
            $table->string('badge', 60)->nullable();
            $table->date('available_on')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->index(['section', 'is_active', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('content_announcements');
        Schema::table('tts_audio_products', function (Blueprint $table) {
            $table->dropColumn('bundle_sale_price_inr');
        });
        Schema::table('subscription_plans', function (Blueprint $table) {
            $table->dropColumn(['intro_inr_price', 'intro_student_inr_price', 'intro_months']);
        });
    }
};
