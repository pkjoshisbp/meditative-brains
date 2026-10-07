<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('marketing_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('visit_id')->nullable()->constrained('marketing_visits')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->uuid('event_id')->unique();
            $table->string('event_name', 80)->index();
            $table->string('source_type', 80)->nullable();
            $table->unsignedBigInteger('source_id')->nullable();
            $table->text('page_url')->nullable();
            $table->decimal('value', 12, 2)->nullable();
            $table->string('currency', 3)->nullable();
            $table->json('properties')->nullable();
            $table->string('meta_status', 30)->nullable();
            $table->text('meta_response')->nullable();
            $table->timestamp('meta_sent_at')->nullable();
            $table->timestamps();
            $table->unique(['event_name', 'source_type', 'source_id'], 'marketing_event_source_unique');
            $table->index(['event_name', 'created_at'], 'marketing_event_name_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('marketing_events');
    }
};
