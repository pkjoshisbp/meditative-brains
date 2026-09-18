<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use App\Models\TtsSourceCategory;
use Illuminate\Support\Facades\Log; // loaded

class CategoryManagement extends Component
{
    public $categories = [];
    public $categoryName = '';
    public $editingCategoryId = null;
    public $editingCategoryName = '';

    protected $rules = [
        'categoryName' => 'required|string|min:2|max:100',
        'editingCategoryName' => 'required|string|min:2|max:100',
    ];

    public function mount()
    {
        $this->loadCategories();
    }

    public function loadCategories()
    {
        $rows = TtsSourceCategory::with(['tracks:id,source_category_id,track_name,language'])
            ->withCount('tracks')
            ->orderBy('category')
            ->get()
            ->mapWithKeys(fn($c) => [(string) $c->id => [
                '_id' => (string)$c->id,
                'mongo_id' => $c->mongo_id,
                'category' => $c->category,
                'createdAt' => $c->created_at?->toIso8601String(),
                'tracks_count' => $c->tracks_count,
                'languages' => $c->tracks->pluck('language')->filter()->unique()->values()->all(),
                'tracks' => $c->tracks->map(fn ($track) => [
                    'id' => $track->id,
                    'name' => $track->track_name ?: 'Untitled track',
                    'source_category_id' => (string) $track->source_category_id,
                ])->all(),
            ]]);

        // Present legacy "Category - Track" rows under an existing parent
        // category without rewriting their source IDs or breaking linked products.
        $categoryIdsByName = $rows->mapWithKeys(fn ($row, $id) => [$row['category'] => $id]);
        foreach ($rows->keys()->all() as $id) {
            if (! isset($rows[$id])) {
                continue;
            }

            $parts = preg_split('/\s+[\-–—]\s+/', $rows[$id]['category'], 2);
            $parentId = count($parts) === 2 ? $categoryIdsByName->get($parts[0]) : null;
            if (! $parentId || (string) $parentId === (string) $id || ! isset($rows[$parentId])) {
                continue;
            }

            $parent = $rows[$parentId];
            $parent['tracks'] = array_merge($parent['tracks'], $rows[$id]['tracks']);
            $parent['tracks_count'] = count($parent['tracks']);
            $parent['languages'] = array_values(array_unique(array_merge($parent['languages'], $rows[$id]['languages'])));
            $rows[$parentId] = $parent;
            $rows->forget($id);
        }

        $this->categories = $rows->sortBy('category')->values()->all();
    }

    public function addCategory()
    {
        $this->validate(['categoryName' => 'required|string|min:2|max:100']);

        try {
            TtsSourceCategory::create(['category' => $this->categoryName]);
            session()->flash('success', 'Category added successfully!');
            $this->categoryName = '';
            $this->loadCategories();
        } catch (\Exception $e) {
            Log::error('Exception adding category: ' . $e->getMessage());
            session()->flash('error', 'Error adding category: ' . $e->getMessage());
        }
    }

    public function editCategory($categoryId)
    {
        $category = collect($this->categories)->firstWhere('_id', (string)$categoryId);
        if ($category) {
            $this->editingCategoryId = $categoryId;
            $this->editingCategoryName = $category['category'];
        }
    }

    public function updateCategory()
    {
        $this->validate(['editingCategoryName' => 'required|string|min:2|max:100']);

        try {
            TtsSourceCategory::where('id', $this->editingCategoryId)
                ->update(['category' => $this->editingCategoryName]);
            session()->flash('success', 'Category updated successfully!');
            $this->cancelEdit();
            $this->loadCategories();
        } catch (\Exception $e) {
            Log::error('Exception updating category: ' . $e->getMessage());
            session()->flash('error', 'Error updating category: ' . $e->getMessage());
        }
    }

    public function deleteCategory($categoryId)
    {
        try {
            TtsSourceCategory::where('id', $categoryId)->delete();
            session()->flash('success', 'Category deleted successfully!');
            $this->loadCategories();
        } catch (\Exception $e) {
            Log::error('Exception deleting category: ' . $e->getMessage());
            session()->flash('error', 'Error deleting category: ' . $e->getMessage());
        }
    }

    public function cancelEdit()
    {
        $this->editingCategoryId = null;
        $this->editingCategoryName = '';
    }

    /** MySQL is always available — just counts categories. */
    public function testConnection()
    {
        $count = TtsSourceCategory::count();
        session()->flash('success', "MySQL connected. Found {$count} categories.");
    }

    public function render()
    {
        return view('livewire.admin.category-management')
            ->extends('adminlte::page')
            ->section('content');
    }
}
