<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\TtsAudiobook;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/** Strictly allowlisted playback recovery; no client-defined command execution. */
class PlaybackRecoveryController extends Controller
{
    public function recover(Request $request, LibraryController $library)
    {
        $input = $request->validate([
            'code' => 'required|string|in:expired_audio_url,playback_source_failed,stale_chapter_metadata',
            'audiobook_id' => 'required|integer|min:1',
            'chapter_id' => 'required|integer|min:1',
        ]);

        // Reuse the existing library authorization, including subscriptions and purchases.
        $book = TtsAudiobook::findOrFail($input['audiobook_id']);
        $payload = $library->audiobook($request, $book)->getData(true);
        $chapter = collect($payload['chapters'] ?? [])->firstWhere('id', $input['chapter_id']);
        if (!$chapter || empty($chapter['stream_url'])) {
            Log::warning('[PlaybackRecovery] unavailable chapter', [
                'user_id' => $request->user()->id,
                'book_id' => $book->id,
                'chapter_id' => $input['chapter_id'],
                'code' => $input['code'],
            ]);
            return response()->json(['resolved' => false, 'code' => 'chapter_unavailable'], 404);
        }

        Log::info('[PlaybackRecovery] signed chapter URL refreshed', [
            'user_id' => $request->user()->id,
            'book_id' => $book->id,
            'chapter_id' => $input['chapter_id'],
            'code' => $input['code'],
        ]);
        return response()->json([
            'resolved' => true,
            'action' => 'retry_source',
            'chapter_id' => $input['chapter_id'],
            'stream_url' => $chapter['stream_url'],
        ]);
    }
}
