<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tts_motivation_messages', function (Blueprint $table): void {
            $table->string('track_name')->nullable()->after('source_category_id')->index();
        });

        // Preserve useful labels for existing records. Administrators can then
        // move these tracks into a broader category without losing their title.
        $categories = DB::table('tts_source_categories')->pluck('category', 'id');

        DB::table('tts_motivation_messages')
            ->whereNull('track_name')
            ->orderBy('id')
            ->chunkById(200, function ($records) use ($categories): void {
                foreach ($records as $record) {
                    $categoryName = (string) ($categories[$record->source_category_id] ?? 'Track '.$record->id);
                    $parts = preg_split('/\s+[\-–—]\s+/', $categoryName, 2);
                    $trackName = trim($parts[1] ?? $categoryName);

                    DB::table('tts_motivation_messages')
                        ->where('id', $record->id)
                        ->update(['track_name' => $trackName]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('tts_motivation_messages', function (Blueprint $table): void {
            $table->dropIndex(['track_name']);
            $table->dropColumn('track_name');
        });
    }
};
