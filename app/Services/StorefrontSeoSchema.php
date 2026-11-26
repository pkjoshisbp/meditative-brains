<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductCategory;

class StorefrontSeoSchema
{
    private function imageFor(Product $product): string
    {
        return $product->getFirstMediaUrl('images')
            ?: asset('images/audiobook-covers/art-'.((abs(crc32((string) ($product->catalogue_key ?: $product->slug))) % 6) + 1).'.webp');
    }

    public function product(Product $product, string $url, ?string $currency = null): array
    {
        $currency = $currency ?: (session('user_currency') === 'INR' ? 'INR' : 'USD');
        $data = [
            '@type' => 'Product',
            '@id' => $url.'#product',
            'name' => $product->display_title ?: $product->name,
            'description' => trim(strip_tags((string) ($product->short_description ?: $product->description ?: $product->name))),
            'image' => [$this->imageFor($product)],
            'url' => $url,
            'sku' => (string) ($product->slug ?: $product->id),
            'brand' => ['@type' => 'Brand', 'name' => 'Mental Fitness Lab'],
        ];
        if ($product->edition_language) {
            $data['inLanguage'] = $product->edition_language;
        }
        if ($product->canBePurchased()) {
            $prices = app(StudentPricingService::class)->forRegularProduct($product, null);
            $price = (float) $prices[$currency === 'INR' ? 'final_inr' : 'final_usd'];
            if ($price > 0) {
                $data['offers'] = [
                    '@type' => 'Offer',
                    'url' => $url,
                    'priceCurrency' => $currency,
                    'price' => number_format($price, 2, '.', ''),
                    'availability' => 'https://schema.org/InStock',
                    'itemCondition' => 'https://schema.org/NewCondition',
                    'seller' => ['@type' => 'Organization', 'name' => 'Mental Fitness Lab'],
                    'hasMerchantReturnPolicy' => [
                        '@type' => 'MerchantReturnPolicy',
                        'applicableCountry' => $currency === 'INR' ? 'IN' : 'US',
                        'returnPolicyCategory' => 'https://schema.org/MerchantReturnNotPermitted',
                        'merchantReturnLink' => route('legal.refund'),
                    ],
                ];
            }
        }
        return $data;
    }

    public function book(Product $product, string $url): array
    {
        $productData = $this->product($product, $url);
        $book = [
            '@type' => 'Audiobook',
            '@id' => $url.'#audiobook',
            'name' => $product->display_title ?: $product->name,
            'description' => trim(strip_tags((string) ($product->description ?: $product->short_description ?: $product->name))),
            'url' => $url,
            'image' => $this->imageFor($product),
            'inLanguage' => $product->edition_language ?: 'en-IN',
            'author' => ['@type' => 'Person', 'name' => 'Pawan Joshi'],
            'publisher' => ['@type' => 'Organization', 'name' => 'Mental Fitness Lab'],
        ];
        return ['@context' => 'https://schema.org', '@graph' => [$productData, $book]];
    }

    public function index($collections): array
    {
        $items = [];
        foreach ($collections as $index => $collection) {
            $items[] = [
                '@type' => 'ListItem',
                'position' => $index + 1,
                'name' => $collection->name,
                'url' => route('audiobooks.collection', ['slug' => $collection->slug, 'edition' => 'en-IN']),
                'image' => asset('images/collection-covers/collection-'.(($index % 4) + 1).'.webp'),
            ];
        }
        return [
            '@context' => 'https://schema.org',
            '@type' => 'CollectionPage',
            'name' => 'Audiobook Collections | Mental Fitness Lab',
            'url' => route('audiobooks.index'),
            'mainEntity' => ['@type' => 'ItemList', 'numberOfItems' => count($items), 'itemListElement' => $items],
        ];
    }

    public function collection(ProductCategory $collection, $books, ?Product $bundle, string $url): array
    {
        $items = [];
        foreach ($books as $index => $book) {
            $bookUrl = route('audiobooks.book', ['key' => $book->catalogue_key, 'edition' => $book->edition_language]);
            $items[] = [
                '@type' => 'ListItem',
                'position' => $index + 1,
                'name' => $book->display_title ?: $book->name,
                'url' => $bookUrl,
            ];
        }
        $coverIndex = (abs(crc32($collection->slug)) % 4) + 1;
        $graph = [[
            '@type' => 'CollectionPage',
            '@id' => $url.'#collection',
            'name' => $collection->name,
            'description' => trim(strip_tags((string) ($collection->description ?: $collection->tagline ?: $collection->name))),
            'url' => $url,
            'image' => asset('images/collection-covers/collection-'.$coverIndex.'.webp'),
            'mainEntity' => [
                '@type' => 'ItemList',
                'numberOfItems' => count($items),
                'itemListElement' => $items,
            ],
        ]];
        if ($bundle && $bundle->is_active) {
            $graph[] = $this->product($bundle, $url);
        }
        return ['@context' => 'https://schema.org', '@graph' => $graph];
    }

    public function encode(array $schema): string
    {
        return json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_THROW_ON_ERROR);
    }
}
