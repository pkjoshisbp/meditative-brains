<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AudiobookCollectionGrouping
{
    public const OTHER = [
        'collection_key' => 'standalone',
        'collection_name' => 'Standalone & other audiobooks',
        'collection_order' => 999999,
        'title_order' => 999999,
    ];

    public function __construct(private ?string $editorialRoot = null)
    {
    }

    /** Include draft narration records: public availability is unrelated to production grouping. */
    public function membershipByBookId(): array
    {
        $root = $this->editorialRoot ?? storage_path('app/editorial/audio-collections');
        $memberships = [];
        $catalogue = $this->readJson($root . '/catalogue.json');

        foreach (($catalogue['groups'] ?? []) as $index => $group) {
            $key = !empty($group['category_id'])
                ? 'category:' . (int) $group['category_id']
                : 'editorial:' . Str::slug($group['name'] ?? 'collection-' . $index);
            $this->addEditorialGroup($memberships, $group, $key, (int) ($group['order'] ?? $index + 1));
        }

        $core = $this->readJson($root . '/core-practice-collection/collection-plan.json');
        if (!empty($core['name'])) {
            $this->addEditorialGroup(
                $memberships,
                ['name' => $core['name'], 'titles' => $core['titles'] ?? []],
                'editorial:core-practice-collection',
                count($catalogue['groups'] ?? []) + 1
            );
        }

        // Existing category/product assignments take precedence over the editorial fallback,
        // including moves to a non-collection category. Never infer membership from a title.
        $products = DB::table('products as p')
            ->leftJoin('product_categories as c', 'c.id', '=', 'p.category_id')
            ->whereNotNull('p.linked_audiobook_id')
            ->where('p.is_bundle', false)
            ->orderByRaw('COALESCE(c.sort_order, 999999)')
            ->orderBy('c.id')
            ->orderBy('p.sort_order')
            ->orderBy('p.id')
            ->get([
                'p.linked_audiobook_id', 'p.sort_order as title_order',
                'c.id as collection_id', 'c.name as collection_name',
                'c.sort_order as collection_order', 'c.is_audiobook_collection',
            ]);

        $descriptors = [];
        foreach ($products->groupBy('linked_audiobook_id') as $id => $links) {
            $collection = $links->first(fn ($link) => (bool) $link->is_audiobook_collection);
            if (!$collection) {
                unset($memberships[(int) $id]);
                continue;
            }

            $key = 'category:' . $collection->collection_id;
            $descriptors[$key] = [
                'collection_key' => $key,
                'collection_name' => $collection->collection_name,
                'collection_order' => (int) $collection->collection_order,
            ];
            $memberships[(int) $id] = $descriptors[$key] + [
                'title_order' => (int) $collection->title_order,
            ];
        }

        foreach ($memberships as &$membership) {
            if (isset($descriptors[$membership['collection_key']])) {
                $membership = array_replace($membership, $descriptors[$membership['collection_key']]);
            }
        }
        unset($membership);

        return $memberships;
    }

    /** Preserve every saved variant once, then order titles and narration editions within collections. */
    public function groups(array $savedBooks): array
    {
        $groups = [];
        foreach ($savedBooks as $book) {
            foreach (($book['variants'] ?? []) as $variant) {
                $variant = array_replace(self::OTHER, $variant);
                $key = $variant['collection_key'];
                $groups[$key] ??= [
                    'key' => $key,
                    'name' => $variant['collection_name'],
                    'order' => $variant['collection_order'],
                    'variants' => [],
                ];
                $groups[$key]['variants'][] = $variant;
            }
        }

        foreach ($groups as &$group) {
            usort($group['variants'], function ($a, $b) {
                $languageOrder = ['en-IN' => 0, 'en-US' => 1, 'hi-IN' => 2];
                return [
                    $a['title_order'], mb_strtolower($a['book_title'] ?? ''),
                    $languageOrder[$a['language'] ?? ''] ?? 3,
                    $a['language'] ?? '', $a['label'] ?? '', (int) $a['id'],
                ] <=> [
                    $b['title_order'], mb_strtolower($b['book_title'] ?? ''),
                    $languageOrder[$b['language'] ?? ''] ?? 3,
                    $b['language'] ?? '', $b['label'] ?? '', (int) $b['id'],
                ];
            });

            $positions = [];
            foreach ($group['variants'] as &$variant) {
                $title = $variant['book_title'] ?? '';
                $positions[$title] ??= count($positions) + 1;
                $variant['collection_position'] = $positions[$title];
            }
            unset($variant);
            $group['books_count'] = count($positions);
            $group['variants_count'] = count($group['variants']);
        }
        unset($group);

        uasort($groups, fn ($a, $b) => [$a['order'], $a['name'], $a['key']] <=> [$b['order'], $b['name'], $b['key']]);

        return array_values($groups);
    }

    private function addEditorialGroup(array &$memberships, array $group, string $key, int $order): void
    {
        foreach (($group['titles'] ?? []) as $position => $title) {
            foreach (($title['editions'] ?? []) as $edition) {
                $id = (int) ($edition['id'] ?? 0);
                if ($id > 0) {
                    $memberships[$id] = [
                        'collection_key' => $key,
                        'collection_name' => $group['name'] ?? 'Audiobook collection',
                        'collection_order' => $order,
                        'title_order' => $position + 1,
                    ];
                }
            }
        }
    }

    private function readJson(string $path): array
    {
        if (!is_readable($path)) {
            return [];
        }

        $data = json_decode(file_get_contents($path), true);
        return is_array($data) ? $data : [];
    }
}
