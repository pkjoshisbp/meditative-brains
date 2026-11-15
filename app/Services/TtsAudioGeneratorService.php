<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;

/**
 * TtsAudioGeneratorService
 *
 * Drop-in PHP replacement for Node.js utils/audioGenerator.js
 *
 * Supports:
 *  - engine: "azure"  → Azure Cognitive Services TTS (SSML, multi-language, styles)
 *  - engine: "vits"   → Local VITS Python model (English p225/p227, Hindi hi-female/hi-male)
 *
 * Output format: AAC in an MPEG-4 audio container (.m4a), stored under
 * storage/app/audio-cache/…
 * Audio URLs are routed via the existing Laravel /audio/stream signed-URL endpoint.
 */
class TtsAudioGeneratorService
{
    private string $audioCacheBase;
    private string $productsAudioBase;
    private string $tempTextDir;
    private string $azureKey;
    private string $azureRegion;
    private string $azureEndpoint;
    private string $vitsVenv;
    private string $vitsScriptPath;

    private string $audiobooksBase;

    public function __construct()
    {
        $this->audioCacheBase   = storage_path('app/audio-cache');
        $this->productsAudioBase = storage_path('app/products-audio');
        $this->audiobooksBase   = storage_path('app/audiobook');
        $this->tempTextDir      = storage_path('app/temp-texts');
        $this->azureKey         = config('services.azure_tts.key', env('AZURE_KEY', ''));
        $this->azureRegion      = config('services.azure_tts.region', env('AZURE_REGION', 'centralindia'));
        $this->azureEndpoint    = "https://{$this->azureRegion}.tts.speech.microsoft.com/cognitiveservices/v1";
        $this->vitsVenv         = base_path('../tts-backend/tts-venv/bin/python3');
        $this->vitsScriptPath   = base_path('../tts-backend/run_infer.py');

        foreach ([$this->audioCacheBase, $this->productsAudioBase, $this->audiobooksBase, $this->tempTextDir] as $dir) {
            if (!is_dir($dir)) {
                mkdir($dir, 0775, true);
            }
        }
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  Public API
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Generate audio for a single text string.
     *
     * @param string $text
     * @param array  $options  engine, language, speaker, speakerStyle, speakerPersonality,
     *                         ssml, prosodyRate, prosodyPitch, prosodyVolume,
     *                         category, storageType (cache|products)
     * @return array{relativePath: string, audioUrl: string}
     */
    public function generateForMessage(string $text, array $options = []): array
    {
        $options = $this->normaliseOptions($options);
        $paths   = $this->buildPaths($text, $options);

        // Return cached result if file already present unless the caller has
        // explicitly requested a fresh synthesis (for example, a full
        // audiobook chapter overwrite).
        if (file_exists($paths['absolutePath']) && !($options['forceRegenerate'] ?? false)) {
            Log::info('[TTS] CACHE HIT — returning existing audio', [
                'path'         => $paths['relativePath'],
                'speaker'      => $options['speaker'],
                'rate'         => $options['prosodyRate'],
                'pitch'        => $options['prosodyPitch'],
                'volume'       => $options['prosodyVolume'],
                'style'        => $options['speakerStyle'] ?? null,
                'personality'  => $options['speakerPersonality'] ?? null,
            ]);
            return ['relativePath' => $paths['relativePath'], 'audioUrl' => $paths['audioUrl'], 'absolutePath' => $paths['absolutePath']];
        }

        $dir = dirname($paths['absolutePath']);
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        if ($options['engine'] === 'azure') {
            $this->generateAzure($text, $paths['absolutePath'], $options);
        } elseif ($options['engine'] === 'elevenlabs') {
            app(ElevenLabsTtsService::class)->generate($text, $paths['absolutePath'], $options);
        } elseif ($options['engine'] === 'vits') {
            $this->generateVits($text, $paths['absolutePath'], $options);
        } else {
            throw new \InvalidArgumentException('Unsupported speech engine.');
        }

        return ['relativePath' => $paths['relativePath'], 'audioUrl' => $paths['audioUrl'], 'absolutePath' => $paths['absolutePath']];
    }

    /**
     * Synthesize distinct Azure audiobook sections with bounded concurrent HTTP requests.
     * Results retain caller keys and are returned only after their audio files are saved.
     * Existing per-section cache and usage accounting are preserved.
     */
    public function generateAzureParallel(array $items, array $options, int $concurrency = 3): array
    {
        $options = $this->normaliseOptions(array_merge($options, ['engine' => 'azure']));
        $concurrency = max(1, min(3, $concurrency));
        $results = [];
        $pending = [];

        foreach ($items as $key => $item) {
            $text = (string) $item['text'];
            $opts = array_merge($options, ['forceRegenerate' => (bool) ($item['forceRegenerate'] ?? false)]);
            $paths = $this->buildPaths($text, $opts);
            if (file_exists($paths['absolutePath']) && !$opts['forceRegenerate']) {
                $results[$key] = $paths;
                continue;
            }
            if (!is_dir(dirname($paths['absolutePath']))) {
                mkdir(dirname($paths['absolutePath']), 0775, true);
            }
            $pending[$key] = ['text' => $text, 'options' => $opts, 'paths' => $paths];
        }

        foreach (array_chunk($pending, $concurrency, true) as $batch) {
            $responses = Http::pool(function ($pool) use ($batch) {
                $requests = [];
                foreach ($batch as $key => $item) {
                    $ssml = $this->buildSSML(array_merge($item['options'], ['text' => $item['text']]));
                    $requests[] = $pool->as((string) $key)->timeout(180)->withHeaders([
                        'Ocp-Apim-Subscription-Key' => $this->azureKey,
                        'Content-Type' => 'application/ssml+xml',
                        'X-Microsoft-OutputFormat' => 'riff-48khz-16bit-mono-pcm',
                        'User-Agent' => 'MentalFitnessLaravelClient',
                    ])->withBody($ssml, 'application/ssml+xml')->post($this->azureEndpoint);
                }
                return $requests;
            });

            foreach ($batch as $key => $item) {
                $response = $responses[(string) $key] ?? null;
                if (!$response instanceof \Illuminate\Http\Client\Response || !$response->successful()) {
                    $status = $response instanceof \Illuminate\Http\Client\Response ? $response->status() : 0;
                    $body = $response instanceof \Illuminate\Http\Client\Response ? $response->body() : 'Connection error';
                    $this->notifyAzureQuotaIssue($status, $body);
                    throw new \RuntimeException("Azure TTS section {$key} failed: HTTP {$status} - " . substr($body, 0, 500));
                }

                $wav = $response->body();
                if ($wav === '') {
                    throw new \RuntimeException("Azure TTS section {$key} returned empty audio");
                }
                $output = $item['paths']['absolutePath'];
                $temp = $output . '.wav';
                try {
                    if (file_put_contents($temp, $wav) === false) {
                        throw new \RuntimeException("Unable to write Azure WAV for section {$key}");
                    }
                    $this->audioToM4a($temp, $output);
                } finally {
                    if (file_exists($temp)) {
                        unlink($temp);
                    }
                }
                app(AzureTtsUsageService::class)->recordSuccessfulRequest(
                    $item['text'], $item['options']['language'] ?? null,
                    $item['options']['speaker'] ?? null, 'tts-audio-generator'
                );
                $results[$key] = $item['paths'];
            }
        }

        return $results;
    }

    /**
     * Generate audio for every sentence in $messages, return array of results.
     */
    public function generateBatch(array $messages, array $options = []): array
    {
        $results = [];
        foreach ($messages as $msg) {
            try {
                $results[] = $this->generateForMessage($msg, $options);
            } catch (\Throwable $e) {
                Log::error('TTS batch item failed', ['text' => substr($msg, 0, 80), 'error' => $e->getMessage()]);
                $results[] = ['relativePath' => null, 'audioUrl' => null, 'error' => $e->getMessage()];
            }
        }
        return $results;
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  SSML helpers
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Convert custom markup notation (same set as Node.js convertMarkupToSSML).
     */
    public function convertMarkupToSSML(string $text): string
    {
        // [pause:N] / [silence:N]
        $text = preg_replace('/\[pause:(\d+)\]/i', '<break time="$1ms"/>', $text);
        $text = preg_replace('/\[silence:(\d+)\]/i', '<break time="$1ms"/>', $text);

        // [personality:X]…[/personality]  (strips surrounding quotes from value)
        $text = preg_replace_callback(
            '/\[personality:([^\]]+)\]([\s\S]*?)\[\/personality\]/i',
            fn ($m) => '<mstts:express-as style="' . strtolower(trim($m[1], " \t\r\n\"'")) . '">' . $m[2] . '</mstts:express-as>',
            $text
        );

        // [rate:X]…[/rate]  — strips quotes; absolute % (e.g. "90%") auto-converted to relative ("-10%")
        $text = preg_replace_callback(
            '/\[rate:([^\]]+)\]([\s\S]*?)\[\/rate\]/i',
            function ($m) {
                $val = $this->convertToRelativePercent(trim($m[1], " \t\r\n\"'")) ?? 'medium';
                return '<prosody rate="' . $val . '">' . $m[2] . '</prosody>';
            },
            $text
        );

        // [pitch:X]…[/pitch]  — strips quotes; absolute % auto-converted to relative
        $text = preg_replace_callback(
            '/\[pitch:([^\]]+)\]([\s\S]*?)\[\/pitch\]/i',
            function ($m) {
                $val = $this->convertToRelativePercent(trim($m[1], " \t\r\n\"'")) ?? 'medium';
                return '<prosody pitch="' . $val . '">' . $m[2] . '</prosody>';
            },
            $text
        );

        // [volume:X]…[/volume]  — strips quotes; absolute % auto-converted to relative
        $text = preg_replace_callback(
            '/\[volume:([^\]]+)\]([\s\S]*?)\[\/volume\]/i',
            function ($m) {
                $val = $this->convertToRelativePercent(trim($m[1], " \t\r\n\"'")) ?? 'medium';
                return '<prosody volume="' . $val . '">' . $m[2] . '</prosody>';
            },
            $text
        );

        // **strong**
        $text = preg_replace('/\*\*([^*]+)\*\*/u', '<emphasis level="strong">$1</emphasis>', $text);
        // *moderate*
        $text = preg_replace('/\*([^*]+)\*/u', '<emphasis level="moderate">$1</emphasis>', $text);

        // Strip unrecognised tags
        $text = preg_replace('/\[[^\]]*\]/', '', $text);

        return $text;
    }

    /**
     * Convert an absolute-percentage prosody value to Azure's relative-change format.
     *
     * Azure SSML interprets rate/pitch percentages as relative offsets from the default:
     *   rate="90%"  → +90% faster (190% of normal)
     *   rate="-10%" → 10% slower  (90% of normal)
     *
     * Our UI stores values as absolute percentages (90 = 90% of normal speed),
     * so we convert:  90% → -10%,  100% → medium,  110% → +10%
     *
     * Named values (medium, slow, fast, x-slow, x-fast, default) are passed through.
     */
    private function convertToRelativePercent(?string $value): ?string
    {
        if ($value === null || $value === '') return null;

        // 'default' means "do not set this attribute" — return null so no prosody attr is emitted
        if (strtolower(trim($value)) === 'default') return null;

        // Match values like "90%", "110%", "100", "90" (with or without %-sign)
        if (preg_match('/^(\d+(?:\.\d+)?)%?$/', trim($value), $m)) {
            $rel = (float)$m[1] - 100.0;
            if ($rel == 0.0) return 'medium';
            return ($rel > 0 ? '+' : '') . rtrim(rtrim(number_format($rel, 1), '0'), '.') . '%';
        }

        return $value; // named value (slow, medium, fast, etc.) — pass through
    }

    /**
     * Build a full Azure SSML document.
     * Same logic as Node.js buildSSML / keeps root xml:lang="en-US" for multilingual voices.
     */
    public function buildSSML(array $opts): string
    {
        if (!empty($opts['ssml'])) {
            return $opts['ssml'];
        }

        $text       = $this->convertMarkupToSSML($opts['text'] ?? '');
        $language   = $opts['language'] ?? 'en-US';
        $speaker    = $opts['speaker']  ?? 'en-US-AriaNeural';
        $style      = $opts['speakerStyle']       ?? null;
        $personality = $opts['speakerPersonality'] ?? null;
        // Convert absolute-percentage values (e.g. "90%") to Azure's relative-change
        // format (e.g. "-10%"). Azure treats rate/pitch percentages as relative offsets
        // from the default, so "90%" would mean +90% (=190% speed), not 90% of normal.
        $rate       = $this->convertToRelativePercent($opts['prosodyRate']   ?? null);
        $pitch      = $this->convertToRelativePercent($opts['prosodyPitch']  ?? null);
        $volume     = $this->convertToRelativePercent($opts['prosodyVolume'] ?? null);

        $needsProsody = ($rate && $rate !== 'medium')
                     || ($pitch && $pitch !== 'medium')
                     || ($volume && $volume !== 'medium');

        $ssml  = "<?xml version=\"1.0\"?>\n";
        $ssml .= "<speak version=\"1.0\"\n";
        $ssml .= "       xmlns=\"http://www.w3.org/2001/10/synthesis\"\n";
        $ssml .= "       xmlns:mstts=\"http://www.w3.org/2001/mstts\"\n";
        $ssml .= "       xmlns:emo=\"http://www.w3.org/2009/10/emotionml\"\n";
        $ssml .= "       xml:lang=\"en-US\">\n";
        $ssml .= "  <voice name=\"{$speaker}\">\n";

        if ($personality) {
            $ssml .= "    <mstts:express-as role=\"{$personality}\">\n";
        }
        if ($style) {
            $ssml .= "    <mstts:express-as style=\"{$style}\">\n";
        }
        if ($needsProsody) {
            $attrs = '';
            if ($rate && $rate !== 'medium')   $attrs .= " rate=\"{$rate}\"";
            if ($pitch && $pitch !== 'medium') $attrs .= " pitch=\"{$pitch}\"";
            if ($volume && $volume !== 'medium') $attrs .= " volume=\"{$volume}\"";
            $ssml .= "      <prosody{$attrs}>\n";
        }

        $ssml .= "      <lang xml:lang=\"{$language}\">{$text}</lang>\n";

        if ($needsProsody) $ssml .= "      </prosody>\n";
        if ($style)        $ssml .= "    </mstts:express-as>\n";
        if ($personality)  $ssml .= "    </mstts:express-as>\n";

        $ssml .= "  </voice>\n</speak>";

        return $ssml;
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  Azure generation
    // ─────────────────────────────────────────────────────────────────────────

    private function generateAzure(string $text, string $absolutePath, array $options): void
    {
        $ssml = $this->buildSSML(array_merge($options, ['text' => $text]));

        Log::info('[TTS][AZURE] Sending request to Azure', [
            'speaker'      => $options['speaker'],
            'language'     => $options['language'],
            'style'        => $options['speakerStyle']       ?? null,
            'personality'  => $options['speakerPersonality'] ?? null,
            'prosodyRate'  => $options['prosodyRate']   ?? 'medium',
            'prosodyPitch' => $options['prosodyPitch']  ?? 'medium',
            'prosodyVolume'=> $options['prosodyVolume'] ?? 'medium',
            'text_length'  => strlen($text),
            'ssml_full'    => $ssml,
        ]);

        $response = Http::timeout(180)->withHeaders([
            'Ocp-Apim-Subscription-Key' => $this->azureKey,
            'Content-Type'              => 'application/ssml+xml',
            'X-Microsoft-OutputFormat'  => 'riff-48khz-16bit-mono-pcm',
            'User-Agent'                => 'MentalFitnessLaravelClient',
        ])->withBody($ssml, 'application/ssml+xml')
          ->post($this->azureEndpoint);

        if (!$response->successful()) {
            $this->notifyAzureQuotaIssue($response->status(), $response->body());

            throw new \RuntimeException(
                'Azure TTS failed: HTTP ' . $response->status() . ' - ' . $response->body()
            );
        }

        app(AzureTtsUsageService::class)->recordSuccessfulRequest(
            $text,
            $options['language'] ?? null,
            $options['speaker'] ?? null,
            'tts-audio-generator'
        );

        $wavContent = $response->body();
        if (empty($wavContent)) {
            throw new \RuntimeException('Azure TTS returned empty audio data');
        }

        // Write temp WAV, convert to an M4A (AAC-in-MP4) file via FFmpeg.
        $tempWav = $absolutePath . '.wav';
        file_put_contents($tempWav, $wavContent);

        $this->audioToM4a($tempWav, $absolutePath);

        if (file_exists($tempWav)) {
            unlink($tempWav);
        }

        Log::info('Azure TTS generated', ['path' => $absolutePath, 'bytes' => filesize($absolutePath)]);
    }

    /**
     * Send a throttled alert when Azure appears to have rejected TTS because of
     * quota, rate-limit, subscription, billing, or free-tier exhaustion.
     */
    private function notifyAzureQuotaIssue(int $status, string $body): void
    {
        $haystack = strtolower($body);
        $quotaLike = in_array($status, [402, 403, 429], true)
            || str_contains($haystack, 'quota')
            || str_contains($haystack, 'limit')
            || str_contains($haystack, 'exceed')
            || str_contains($haystack, 'billing')
            || str_contains($haystack, 'subscription')
            || str_contains($haystack, 'free tier')
            || str_contains($haystack, 'too many requests');

        if (!$quotaLike) {
            return;
        }

        // One alert per 12 hours prevents a failed batch/chapter from flooding email.
        if (!Cache::add('azure_tts_quota_alert_sent', true, now()->addHours(12))) {
            return;
        }

        try {
            $subject = 'MentalFitness: Azure TTS quota / billing alert';
            $message = "Azure TTS generation has failed and may require switching from F0 to S0.\n\n"
                . "HTTP status: {$status}\n"
                . "Time: " . now()->toDateTimeString() . "\n"
                . "Region: {$this->azureRegion}\n"
                . "Response: " . Str::limit(trim($body), 1200) . "\n\n"
                . "Please check the Azure Speech resource quota/billing tier.";

            Mail::raw($message, function ($mail) use ($subject) {
                $mail->to('pkjoshi.sbp@gmail.com')->subject($subject);
            });

            Log::warning('[TTS][AZURE] Quota/billing alert email sent', [
                'status' => $status,
                'recipient' => 'pkjoshi.sbp@gmail.com',
            ]);
        } catch (\Throwable $e) {
            Log::error('[TTS][AZURE] Failed to send quota alert email', [
                'error' => $e->getMessage(),
                'status' => $status,
            ]);

            // Allow another request to retry the notification if SMTP itself failed.
            Cache::forget('azure_tts_quota_alert_sent');
        }
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  VITS generation
    // ─────────────────────────────────────────────────────────────────────────

    private function generateVits(string $text, string $absolutePath, array $options): void
    {
        $speaker  = $this->resolveVitsSpeaker($options);
        $language = $options['language'] ?? 'en';

        // Determine model path
        if (in_array($language, ['hi', 'hi-IN', 'hi_IN'])) {
            $modelDir = str_contains($speaker, 'female')
                ? base_path('../tts-backend/tts_vits_coquiai_HindiFemale')
                : base_path('../tts-backend/tts_vits_coquiai_HindiMale');
        } else {
            $modelDir = base_path('../tts-backend/tts-venv/lib/python3.10/site-packages/TTS/models');
        }

        $textFile = $this->tempTextDir . '/' . md5($text) . '.txt';
        file_put_contents($textFile, $text);

        $tempWav = $absolutePath . '.wav';

        $process = new Process([
            $this->vitsVenv,
            $this->vitsScriptPath,
            '--text',     $text,
            '--speaker',  $speaker,
            '--out',      $tempWav,
            '--language', $language,
        ]);
        $process->setTimeout(120);
        $process->run();

        if (!$process->isSuccessful() || !file_exists($tempWav)) {
            throw new \RuntimeException('VITS generation failed: ' . $process->getErrorOutput());
        }

        $this->audioToM4a($tempWav, $absolutePath);
        if (file_exists($tempWav)) unlink($tempWav);
        if (file_exists($textFile)) unlink($textFile);

        Log::info('VITS generated', ['path' => $absolutePath, 'speaker' => $speaker]);
    }

    private function resolveVitsSpeaker(array $options): string
    {
        $speaker  = $options['speaker'] ?? 'p225';
        $language = $options['language'] ?? 'en';

        if (in_array($language, ['hi', 'hi-IN', 'hi_IN'])) {
            if (str_contains($speaker, 'female') || $speaker === 'hi-female') return 'hi-female';
            if (str_contains($speaker, 'male')   || $speaker === 'hi-male')   return 'hi-male';
            return 'hi-female';
        }

        $map = ['p225' => 'p225', 'p227' => 'p227', 'p230' => 'p230', 'p245' => 'p245'];
        foreach ($map as $key => $val) {
            if (str_contains($speaker, $key)) return $val;
        }

        return 'p225';
    }

    // ─────────────────────────────────────────────────────────────────────────
    //  Helpers
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Convert any FFmpeg-supported audio input to AAC in an M4A container.
     * Used for browser voice recordings, background music imports, and format
     * normalization of legacy assets.
     *
     * Supported options:
     *  - bitrate: e.g. 96k, 128k, 192k
     *  - channels: 1 for mono, 2 for stereo
     *  - sample_rate: e.g. 44100, 48000
     */
    public function convertAudioToM4a(string $inputPath, string $outputPath, array $options = []): void
    {
        $this->audioToM4a($inputPath, $outputPath, $options);
    }

    /**
     * Backward-compatible alias for older callers. The output container is
     * selected by the target extension, so new code should use .m4a paths.
     */
    public function convertAudioToAac(string $inputPath, string $outputPath, array $options = []): void
    {
        $this->convertAudioToM4a($inputPath, $outputPath, $options);
    }

    /**
     * Concatenate AAC tracks into a single M4A output via ffmpeg concat demuxer.
     * The input list must contain absolute file paths in the intended playback order.
     */
    public function concatenateAudioFiles(array $inputPaths, string $outputPath): void
    {
        $inputPaths = array_values(array_filter($inputPaths, fn ($path) => is_string($path) && $path !== ''));

        if ($inputPaths === []) {
            throw new \InvalidArgumentException('No audio files were provided for concatenation.');
        }

        foreach ($inputPaths as $path) {
            if (!file_exists($path)) {
                throw new \RuntimeException('Audio chunk missing for concatenation: ' . $path);
            }
        }

        $dir = dirname($outputPath);
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        $concatList = tempnam(sys_get_temp_dir(), 'audiobook-concat-');
        if ($concatList === false) {
            throw new \RuntimeException('Unable to create temporary concat manifest.');
        }

        try {
            $lines = array_map(
                fn ($path) => "file '" . str_replace(["'", "\n", "\r"], ["'\\''", '', ''], $path) . "'",
                $inputPaths
            );
            file_put_contents($concatList, implode(PHP_EOL, $lines) . PHP_EOL);

            $process = new Process([
                'ffmpeg', '-f', 'concat', '-safe', '0', '-i', $concatList,
                '-c:a', 'copy',
                '-movflags', '+faststart',
                $outputPath, '-y',
            ]);
            $process->setTimeout(120);
            $process->run();

            if (!$process->isSuccessful() || !file_exists($outputPath)) {
                throw new \RuntimeException('ffmpeg concat failed: ' . $process->getErrorOutput());
            }
        } finally {
            @unlink($concatList);
        }
    }

    /**
     * Return a cached M4A containing an exact duration of digital silence.
     */
    public function createSilenceAudio(int $milliseconds): string
    {
        if ($milliseconds <= 0) {
            throw new \InvalidArgumentException('Silence duration must be greater than zero.');
        }

        $relativePath = 'audiobook/_silence/silence-' . $milliseconds . 'ms-48khz-mono-192k.m4a';
        $absolutePath = storage_path('app/' . $relativePath);

        if (file_exists($absolutePath)) {
            return $absolutePath;
        }

        if (!is_dir(dirname($absolutePath))) {
            mkdir(dirname($absolutePath), 0775, true);
        }

        $process = new Process([
            'ffmpeg',
            '-f', 'lavfi',
            '-i', 'anullsrc=channel_layout=mono:sample_rate=48000',
            '-t', number_format($milliseconds / 1000, 3, '.', ''),
            '-c:a', 'aac',
            '-b:a', '192k',
            '-movflags', '+faststart',
            $absolutePath,
            '-y',
        ]);
        $process->setTimeout(30);
        $process->run();

        if (!$process->isSuccessful() || !file_exists($absolutePath)) {
            throw new \RuntimeException('ffmpeg silence generation failed: ' . $process->getErrorOutput());
        }

        return $absolutePath;
    }

    private function audioToM4a(string $inputPath, string $m4aPath, array $options = []): void
    {
        $bitrate = (string) ($options['bitrate'] ?? '192k');
        $channels = (string) ($options['channels'] ?? '1');
        $sampleRate = (string) ($options['sample_rate'] ?? '48000');

        // Existing raw AAC can be remuxed losslessly and very quickly. Other
        // inputs are encoded to AAC with the requested channel/sample settings.
        $codecArguments = in_array(strtolower(pathinfo($inputPath, PATHINFO_EXTENSION)), ['aac', 'm4a'], true)
            ? ['-c:a', 'copy']
            : ['-c:a', 'aac', '-b:a', $bitrate, '-ac', $channels, '-ar', $sampleRate];

        if (file_exists($m4aPath)) {
            @unlink($m4aPath);
        }

        $process = new Process(array_merge(
            ['ffmpeg', '-i', $inputPath],
            $codecArguments,
            ['-movflags', '+faststart', $m4aPath, '-y'],
        ));
        $process->setTimeout(60);
        $process->run();

        if (!$process->isSuccessful() || !file_exists($m4aPath)) {
            throw new \RuntimeException('ffmpeg audio→M4A failed: ' . $process->getErrorOutput());
        }
    }

    private function normaliseOptions(array $opts): array
    {
        $defaults = [
            'engine'             => 'azure',
            'language'           => 'en-US',
            'speaker'            => 'en-US-AriaNeural',
            'speakerStyle'       => null,
            'speakerPersonality' => null,
            'ssml'               => null,
            'prosodyRate'        => 'medium',
            'prosodyPitch'       => 'medium',
            'prosodyVolume'      => 'medium',
            'category'           => 'default',
            'storageType'        => 'cache',
            'speed'              => 1.0,
            'noise'              => 0.667,
            'noiseW'             => 0.8,
            'forceRegenerate'    => false,
        ];

        $opts = array_merge($defaults, array_filter($opts, fn ($v) => $v !== null && $v !== ''));

        // Normalise language code  (hn-IN → hi-IN, underscores → dashes)
        $opts['language'] = $this->normaliseLanguageCode($opts['language']);

        // For VITS engine keep language as 'en' not 'en-US'
        if ($opts['engine'] === 'vits') {
            $opts['speaker'] = $this->resolveVitsSpeaker($opts);
        }

        return $opts;
    }

    public function normaliseLanguageCode(string $lang): string
    {
        $lang = str_replace('_', '-', trim($lang));
        if ($lang === 'hn-IN') $lang = 'hi-IN';
        $parts = explode('-', $lang);
        if (count($parts) === 1) {
            $base   = strtolower($parts[0]);
            $region = ($base === 'en') ? 'US' : strtoupper($base);
            return "{$base}-{$region}";
        }
        return strtolower($parts[0]) . '-' . strtoupper($parts[1]);
    }

    private function buildPaths(string $text, array $options): array
    {
        $hash    = md5($text);
        $slug    = $this->slugify($text, 40);
        $ext     = 'm4a';
        $engine  = $options['engine'];
        $lang    = $options['language'];
        $speaker = $options['speaker'];
        $cat     = $this->slugify($options['category'] ?? 'default', 60);

        if ($engine === 'vits') {
            $speaker = $this->resolveVitsSpeaker($options);
        }

        // Include a settings fingerprint so that changing rate/pitch/volume/style
        // produces a different file rather than reusing stale cached audio.
        $settingsFingerprint = substr(md5(implode('|', [
            $options['prosodyRate']        ?? 'medium',
            $options['prosodyPitch']       ?? 'medium',
            $options['prosodyVolume']      ?? 'medium',
            $options['speakerStyle']       ?? '',
            $options['speakerPersonality'] ?? '',
            $options['engine'] ?? 'azure',
            $options['model'] ?? '',
            $options['stability'] ?? '',
            $options['similarity'] ?? '',
        ])), 0, 8);

        $relative = $engine === 'elevenlabs'
            ? implode('/', ['elevenlabs', $lang, $cat, $this->slugify($speaker, 100), "{$slug}-{$hash}-{$settingsFingerprint}.{$ext}"])
            : implode('/', [$lang, $cat, $speaker, "{$slug}-{$hash}-{$settingsFingerprint}.{$ext}"]);

        if ($options['storageType'] === 'products') {
            $base       = $this->productsAudioBase;
            $storageKey = 'products-audio/' . $relative;
        } elseif ($options['storageType'] === 'audiobook') {
            $base       = $this->audiobooksBase;
            $storageKey = 'audiobook/' . $relative;
        } else {
            $base       = $this->audioCacheBase;
            $storageKey = 'audio-cache/' . $relative;
        }

        $absolute = $base . '/' . $relative;
        // NOTE: audioUrl is intentionally left empty here; callers that serve audio
        // to Flutter must encrypt and sign the file via AudioSecurityService::encryptRawAudioAndSign().
        $audioUrl = '';

        return [
            'relativePath' => $storageKey,
            'absolutePath' => $absolute,
            'audioUrl'     => $audioUrl,
        ];
    }

    private function slugify(string $text, int $max = 60): string
    {
        $text = strtolower($text);
        $text = str_replace('&', 'and', $text);
        $text = preg_replace('/[^a-z0-9\s-]/', '', $text);
        $text = preg_replace('/[\s]+/', '-', trim($text));
        $text = trim($text, '-');
        return substr($text, 0, $max);
    }
}
