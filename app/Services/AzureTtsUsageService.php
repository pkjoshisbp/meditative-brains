<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class AzureTtsUsageService
{
    /**
     * Azure bills successful text-to-speech requests by input character.
     * CJK unified ideographs count as two billable characters.
     */
    public function countBillableCharacters(string $text): int
    {
        $characters = mb_strlen($text, 'UTF-8');
        preg_match_all('/[\x{3400}-\x{4DBF}\x{4E00}-\x{9FFF}\x{F900}-\x{FAFF}]/u', $text, $cjkCharacters);

        return $characters + count($cjkCharacters[0]);
    }

    public function recordSuccessfulRequest(
        string $text,
        ?string $language = null,
        ?string $voice = null,
        string $source = 'application'
    ): void {
        try {
            DB::table('azure_tts_usage')->insert([
                'characters' => $this->countBillableCharacters($text),
                'language' => $language,
                'voice' => $voice,
                'source' => $source,
                'generated_at' => now(),
            ]);
        } catch (\Throwable $exception) {
            // Usage telemetry must never turn a successful synthesis into a failed one.
            Log::warning('[TTS][AZURE] Could not record usage', [
                'error' => $exception->getMessage(),
            ]);
        }
    }

    /**
     * @return array<string, int|float|string|bool>
     */
    public function currentMonthSummary(): array
    {
        $now = now();
        $freeCharacters = max(0, (int) config('services.azure_tts.monthly_free_characters', 500000));
        $pricePerMillion = max(0, (float) config('services.azure_tts.price_per_million_characters', 15));
        $trackedCharacters = 0;
        $trackingReady = Schema::hasTable('azure_tts_usage');
        $trackingStartedAt = null;
        $baselineCharacters = 0;

        if ($trackingReady) {
            $monthlyUsage = DB::table('azure_tts_usage')
                ->where('generated_at', '>=', $now->copy()->startOfMonth())
                ->where('generated_at', '<', $now->copy()->addMonthNoOverflow()->startOfMonth());

            $trackedCharacters = (int) (clone $monthlyUsage)->sum('characters');
            $baselineCharacters = (int) (clone $monthlyUsage)
                ->where('source', 'azure-portal-baseline')
                ->sum('characters');
            $trackingStartedAt = DB::table('azure_tts_usage')->min('generated_at');
        }

        $freeRemaining = max(0, $freeCharacters - $trackedCharacters);
        $overageCharacters = max(0, $trackedCharacters - $freeCharacters);
        $estimatedCharge = ($overageCharacters / 1000000) * $pricePerMillion;

        return [
            'month' => $now->format('F Y'),
            'tracked_characters' => $trackedCharacters,
            'free_characters' => $freeCharacters,
            'free_remaining' => $freeRemaining,
            'overage_characters' => $overageCharacters,
            'estimated_charge' => $estimatedCharge,
            'price_per_million' => $pricePerMillion,
            'currency' => (string) config('services.azure_tts.currency', 'USD'),
            'percent_used' => $freeCharacters > 0
                ? min(100, round(($trackedCharacters / $freeCharacters) * 100, 1))
                : ($trackedCharacters > 0 ? 100 : 0),
            'tracking_ready' => $trackingReady,
            'baseline_characters' => $baselineCharacters,
            'tracking_since' => $trackingStartedAt
                ? date('j M Y, g:i A', strtotime((string) $trackingStartedAt))
                : '',
            'partial_month' => $trackingStartedAt
                ? $baselineCharacters === 0
                    && strtotime((string) $trackingStartedAt) > $now->copy()->startOfMonth()->getTimestamp()
                : $trackingReady,
        ];
    }
}
