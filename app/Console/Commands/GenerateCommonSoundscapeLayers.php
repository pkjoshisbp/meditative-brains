<?php

namespace App\Console\Commands;

use App\Models\SoundscapeLayerTrack;
use App\Services\SoundscapeLayerGenerator;
use Illuminate\Console\Command;

class GenerateCommonSoundscapeLayers extends Command
{
    protected $signature = 'soundscapes:generate-common {--force : Regenerate files and metadata for existing common slugs}';

    protected $description = 'Generate the compact core sound-layer library downloaded by Flutter';

    public function handle(SoundscapeLayerGenerator $generator): int
    {
        $definitions = $generator->commonDefinitions();
        $duration = (int) config('soundscapes.common_library.duration_seconds', 30);
        $created = 0;
        $updated = 0;
        $skipped = 0;

        $progress = $this->output->createProgressBar(count($definitions));
        $progress->start();

        foreach ($definitions as $definition) {
            $track = SoundscapeLayerTrack::where('slug', $definition['slug'])->first();
            if ($track && ! $this->option('force')) {
                $skipped++;
                $progress->advance();

                continue;
            }

            try {
                $metadata = $generator->generate($definition, $duration);
                SoundscapeLayerTrack::updateOrCreate(
                    ['slug' => $definition['slug']],
                    array_merge($definition, $metadata, ['is_active' => true]),
                );
                $track ? $updated++ : $created++;
            } catch (\Throwable $exception) {
                $progress->finish();
                $this->newLine(2);
                $this->error($definition['name'].': '.$exception->getMessage());

                return self::FAILURE;
            }

            $progress->advance();
        }

        $progress->finish();
        $this->newLine(2);
        $totalBytes = SoundscapeLayerTrack::where('is_core', true)->sum('size_bytes');
        $this->info(sprintf(
            'Common library ready: %d created, %d updated, %d skipped; core download %.2f MB.',
            $created,
            $updated,
            $skipped,
            $totalBytes / 1048576,
        ));

        return self::SUCCESS;
    }
}
