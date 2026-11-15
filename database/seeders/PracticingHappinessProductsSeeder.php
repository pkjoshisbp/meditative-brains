<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;

class PracticingHappinessProductsSeeder extends Seeder
{
    public function run(): void
    {
        $editions = [
            'en-in' => [
                'label' => 'English (India)',
                'cover' => 'products/covers/practicing-happiness-en-in.webp',
                'html' => 'ebook/practicing-happiness-india-edition/practicing-happiness-complete-reader.html',
                'pdf' => 'ebook/practicing-happiness-india-edition/Practicing Happiness - Complete Book.pdf',
                'audio' => 1,
            ],
            'en-us' => [
                'label' => 'English (US)',
                'cover' => 'products/covers/practicing-happiness-en-us.webp',
                'html' => 'ebook/practicing-happiness-us-edition/practicing-happiness-complete-reader.html',
                'pdf' => 'ebook/practicing-happiness-us-edition/Practicing Happiness - Complete Book.pdf',
                'audio' => null,
            ],
            'hi' => [
                'label' => 'Hindi',
                'cover' => 'products/covers/practicing-happiness-hi.webp',
                'html' => 'ebook/practicing-happiness-hindi-edition/practicing-happiness-complete-reader.html',
                'pdf' => null,
                'audio' => 18,
            ],
        ];

        foreach ($editions as $locale => $edition) {
            $shared = [
                'type' => 'digital',
                'category_id' => 7,
                'preview_file' => $edition['cover'],
                'is_featured' => true,
                'preview_duration' => 150,
                'tags' => 'Practicing Happiness, mental fitness, personal growth, '.$edition['label'],
                'meta_description' => 'Practicing Happiness by Pawan Joshi — '.$edition['label'].' edition.',
            ];

            $formats = [
                'audio' => [
                    'name' => 'Practicing Happiness — Audiobook — '.$edition['label'],
                    'short_description' => 'The complete narrated edition to listen to at your own pace.',
                    'content_type' => 'audio',
                    'linked_audiobook_id' => $edition['audio'],
                    'pdf_file_path' => null,
                    'html_book_path' => null,
                    'inr_price' => 290,
                    'price' => 3.49,
                    'is_active' => (bool) $edition['audio'],
                ],
                'ebook' => [
                    'name' => 'Practicing Happiness — Ebook — '.$edition['label'],
                    'short_description' => 'One purchase includes the PDF and responsive HTML reading edition.',
                    'content_type' => 'pdf_book',
                    'linked_audiobook_id' => null,
                    'pdf_file_path' => $edition['pdf'],
                    'html_book_path' => $edition['html'],
                    'inr_price' => 290,
                    'price' => 3.49,
                    'is_active' => (bool) $edition['pdf'],
                ],
                'bundle' => [
                    'name' => 'Practicing Happiness — Complete Bundle — '.$edition['label'],
                    'short_description' => 'Audiobook, downloadable PDF and responsive HTML reader in one edition.',
                    'content_type' => 'book_with_audio',
                    'linked_audiobook_id' => $edition['audio'],
                    'pdf_file_path' => $edition['pdf'],
                    'html_book_path' => $edition['html'],
                    'inr_price' => 490,
                    'price' => 5.99,
                    'is_active' => (bool) ($edition['audio'] && $edition['pdf']),
                ],
            ];

            foreach ($formats as $format => $attributes) {
                $slug = 'practicing-happiness-'.$locale.'-'.$format;
                $product = Product::firstOrNew(['slug' => $slug]);
                if ($product->exists) {
                    // Preserve operator changes and purchased editions on subsequent runs.
                    continue;
                }
                $product->fill(array_merge($shared, $attributes, [
                    'slug' => $slug,
                    'description' => 'Practicing Happiness by Pawan Joshi. '.$attributes['short_description'],
                    'sort_order' => match ($format) { 'bundle' => 1, 'audio' => 2, default => 3 },
                ]));
                $product->save();
            }
        }
    }
}
