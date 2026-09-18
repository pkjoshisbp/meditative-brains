<?php

namespace Tests\Unit;

use App\Services\AzureTtsUsageService;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class AzureTtsUsageServiceTest extends TestCase
{
    #[DataProvider('billableCharacterCases')]
    public function test_it_counts_azure_billable_characters(string $text, int $expected): void
    {
        $service = new AzureTtsUsageService();

        $this->assertSame($expected, $service->countBillableCharacters($text));
    }

    public static function billableCharacterCases(): array
    {
        return [
            'letters, spaces, and punctuation' => ['Hello world!', 12],
            'unicode characters' => ['नमस्ते', 6],
            'CJK characters count twice' => ['你好!', 5],
        ];
    }
}
