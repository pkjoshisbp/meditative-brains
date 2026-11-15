<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('tts_audiobooks', function (Blueprint $table) {
            $table->string('eleven_model', 64)->nullable();
            $table->decimal('eleven_stability', 4, 3)->nullable();
            $table->decimal('eleven_similarity', 4, 3)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('tts_audiobooks', function (Blueprint $table) {
            $table->dropColumn(['eleven_model', 'eleven_stability', 'eleven_similarity']);
        });
    }
};
