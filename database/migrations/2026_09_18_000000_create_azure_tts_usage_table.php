<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('azure_tts_usage', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('characters');
            $table->string('language', 20)->nullable();
            $table->string('voice')->nullable();
            $table->string('source', 80)->default('application');
            $table->timestamp('generated_at')->index();
        });

        DB::table('azure_tts_usage')->insert([
            'characters' => 0,
            'source' => 'tracking-start',
            'generated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('azure_tts_usage');
    }
};
