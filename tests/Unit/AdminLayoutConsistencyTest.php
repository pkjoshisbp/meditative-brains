<?php

namespace Tests\Unit;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

class AdminLayoutConsistencyTest extends TestCase
{
    #[Test]
    public function admin_livewire_components_do_not_use_the_truncated_legacy_layout(): void
    {
        $adminComponents = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator(__DIR__.'/../../app/Livewire/Admin')
        );

        $legacyLayoutUsers = [];

        foreach ($adminComponents as $file) {
            if (! $file->isFile() || $file->getExtension() !== 'php') {
                continue;
            }

            $contents = file_get_contents($file->getPathname());

            if (str_contains($contents, "layout('layouts.admin'") ||
                str_contains($contents, 'layout("layouts.admin"')) {
                $legacyLayoutUsers[] = $file->getFilename();
            }
        }

        $this->assertSame(
            [],
            $legacyLayoutUsers,
            'Admin components must use components.layouts.admin so the full shared sidebar is retained.'
        );
    }

    #[Test]
    public function shared_sidebar_contains_pages_previously_using_the_legacy_layout(): void
    {
        $adminLte = require __DIR__.'/../../config/adminlte.php';
        $menuUrls = array_column(
            array_filter($adminLte['menu'], static fn (array $item): bool => isset($item['url'])),
            'url'
        );

        $this->assertContains('admin/daily-nudge-playlists', $menuUrls);
        $this->assertContains('admin/tts/attention-guides', $menuUrls);
    }
}
