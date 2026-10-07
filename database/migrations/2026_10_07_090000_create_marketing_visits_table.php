<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('marketing_visits', function (Blueprint $table) {
            $table->id();
            $table->uuid('visitor_id')->index();
            $table->string('session_key', 120)->nullable()->index();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->text('landing_url')->nullable();
            $table->string('landing_path', 500)->nullable();
            $table->text('referrer')->nullable();
            $table->string('source', 120)->default('direct')->index();
            $table->string('utm_source', 120)->nullable()->index();
            $table->string('utm_medium', 120)->nullable();
            $table->string('utm_campaign', 190)->nullable()->index();
            $table->string('utm_content', 190)->nullable();
            $table->string('utm_term', 190)->nullable();
            $table->string('fbclid', 500)->nullable();
            $table->string('gclid', 500)->nullable();
            $table->string('fbp', 255)->nullable();
            $table->string('fbc', 255)->nullable();
            $table->string('device_type', 30)->nullable();
            $table->string('country', 8)->nullable();
            $table->text('user_agent')->nullable();
            $table->string('consent_status', 20)->default('pending');
            $table->unsignedInteger('page_views')->default(1);
            $table->dateTime('first_seen_at');
            $table->dateTime('last_seen_at');
            $table->timestamps();
            $table->index(['utm_source', 'utm_campaign', 'first_seen_at'], 'marketing_visit_campaign_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('marketing_visits');
    }
};
