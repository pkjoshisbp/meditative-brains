<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $categoryIds = DB::table('tts_source_categories')
            ->where('category', 'Quit Smoking')
            ->orWhere('category', 'like', 'Quit Smoking - %')
            ->pluck('id');

        DB::table('tts_motivation_messages')
            ->whereIn('source_category_id', $categoryIds)
            ->orderBy('id')
            ->chunkById(200, function ($tracks): void {
                foreach ($tracks as $track) {
                    $name = trim((string) $track->track_name);
                    $name = trim((string) preg_replace(
                        '/^Quit Smoking\s*(?:[-\x{2013}\x{2014}]\s*)?/iu',
                        '',
                        $name
                    ));

                    DB::table('tts_motivation_messages')
                        ->where('id', $track->id)
                        ->update(['track_name' => $name !== '' ? $name : 'General']);
                }
            });
    }

    public function down(): void
    {
        // Track titles cannot be reliably expanded after administrators edit them.
    }
};
