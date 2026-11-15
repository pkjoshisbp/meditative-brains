<?php

namespace App\Livewire\Admin;

use App\Livewire\AdminComponent;
use Livewire\WithPagination;
use Livewire\WithFileUploads;
use Livewire\Attributes\On;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\TtsAudiobook;
use App\Services\AudioSecurityService;
use Illuminate\Support\Facades\Storage;

class ProductManager extends AdminComponent
{
    use WithPagination, WithFileUploads;
    
    protected string $pageTitle = 'Product Manager';
    protected string $pageHeader = 'Product Manager';

    public $is_bundle = false;
    public $is_purchasable = true;
    public $editorial_ready = false;
    public $catalogue_key = '';
    public $display_title = '';
    public $edition_language = '';
    public $bundle_item_ids = [];
    public $name = '';
    public $description = '';
    public $short_description = '';
    public $purchase_panel_description = '';
    public $price = '';
    public $sale_price = '';
    public $inr_price = '';
    public $inr_sale_price = '';
    public $student_price = '';
    public $student_inr_price = '';
    public $type = 'digital';
    public $content_type = 'audio';
    public $audio_type = '';
    public $audio_features = [];
    public $preview_duration = 30;
    public $tags = '';
    public $meta_title = '';
    public $meta_description = '';
    public $meta_keywords = '';
    public $is_active = true;
    public $is_featured = false;
    public $sort_order = 0;
    public $category_id = '';
    
    public $preview_file;
    public $full_file;
    public $pdf_book;

    public $linked_audiobook_id = '';
    public $related_audio_product_id = '';
    public $pdf_file_path = '';
    public $pdf_file_url = '';
    public $html_book_path = '';
    public $html_book_url = '';
    public $existingPreviewImageUrl = '';
    public $linkedAudiobookPreviewUrl = '';
    public $linkedAudiobookPreviewTitle = '';
    public $linkedAudiobookChapterCount = 0;
    
    // File browser integration
    public $selectedOriginalFile = '';
    public $showFileBrowser = false;
    
    public $editingProduct = null;
    public $showForm = false;
    public $search = '';
    public $filterCategory = '';

    protected $paginationTheme = 'bootstrap';

    protected $audioFeatureOptions = [
        'solfeggio' => 'Solfeggio Frequencies',
        'isochronic' => 'Isochronic Tones',
        'monoaural' => 'Monoaural Beats',
        'pink_noise' => 'Pink Noise',
        'nature_sounds' => 'Nature Sounds',
        'binaural' => 'Binaural Beats',
    ];

    public function rules()
    {
        return [
            'is_bundle' => 'boolean',
            'is_purchasable' => 'boolean',
            'editorial_ready' => 'boolean',
            'catalogue_key' => ['nullable','string','max:200','regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', \Illuminate\Validation\Rule::unique('products','catalogue_key')->where('edition_language',$this->edition_language)->ignore($this->editingProduct)],
            'display_title' => 'nullable|string|max:255',
            'edition_language' => 'nullable|in:en-IN,en-US',
            'bundle_item_ids' => 'array',
            'bundle_item_ids.*' => 'integer|distinct|exists:products,id',
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'short_description' => 'nullable|string|max:500',
            'purchase_panel_description' => 'nullable|string|max:1000',
            'price' => 'required|numeric|min:0',
            'sale_price' => 'nullable|numeric|min:0',
            'inr_price' => 'nullable|numeric|min:0',
            'inr_sale_price' => 'nullable|numeric|min:0',
            'student_price' => 'nullable|numeric|min:0',
            'student_inr_price' => 'nullable|numeric|min:0',
            'type' => 'required|in:digital,physical',
            'content_type' => 'required|in:audio,pdf_book,book_with_audio',
            'audio_type' => 'nullable|string',
            'preview_duration' => 'nullable|integer|min:10|max:1800',
            'tags' => 'nullable|string',
            'meta_title' => 'nullable|string|max:255',
            'meta_description' => 'nullable|string',
            'meta_keywords' => 'nullable|string',
            'is_active' => 'boolean',
            'is_featured' => 'boolean',
            'sort_order' => 'integer|min:0',
            'category_id' => 'required|exists:product_categories,id',
            'preview_file' => 'nullable|image|mimes:jpg,jpeg,png,webp,gif|max:10240',
            'full_file' => 'nullable|file|mimes:mp3,wav,ogg|max:51200',
            'pdf_book' => 'nullable|file|mimes:pdf|max:51200',
            'html_book_path' => 'nullable|string|max:500',
            'html_book_url' => 'nullable|string|max:500',
            'linked_audiobook_id' => 'nullable|exists:tts_audiobooks,id',
            'related_audio_product_id' => 'nullable|exists:products,id',
        ];
    }

    public function mount()
    {
        $this->resetForm();
        $this->filterCategory = request()->integer('collection') ?: '';
        if (request()->integer('edit')) $this->edit(request()->integer('edit'));
    }

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function updatingFilterCategory()
    {
        $this->resetPage();
    }

    public function resetForm()
    {
        $this->is_bundle = false;
        $this->is_purchasable = true;
        $this->editorial_ready = false;
        $this->catalogue_key = '';
        $this->display_title = '';
        $this->edition_language = '';
        $this->bundle_item_ids = [];
        $this->name = '';
        $this->description = '';
        $this->short_description = '';
        $this->purchase_panel_description = '';
        $this->price = '';
        $this->sale_price = '';
        $this->inr_price = '';
        $this->inr_sale_price = '';
        $this->student_price = '';
        $this->student_inr_price = '';
        $this->type = 'digital';
        $this->content_type = 'audio';
        $this->audio_type = '';
        $this->audio_features = [];
        $this->preview_duration = 30;
        $this->tags = '';
        $this->meta_title = '';
        $this->meta_description = '';
        $this->meta_keywords = '';
        $this->is_active = true;
        $this->is_featured = false;
        $this->sort_order = 0;
        $this->category_id = '';
        $this->selectedOriginalFile = '';
        $this->preview_file = null;
        $this->full_file = null;
        $this->pdf_book = null;
        $this->linked_audiobook_id = '';
        $this->related_audio_product_id = '';
        $this->pdf_file_path = '';
        $this->pdf_file_url = '';
        $this->html_book_path = '';
        $this->html_book_url = '';
        $this->existingPreviewImageUrl = '';
        $this->linkedAudiobookPreviewUrl = '';
        $this->linkedAudiobookPreviewTitle = '';
        $this->linkedAudiobookChapterCount = 0;
        $this->editingProduct = null;
        $this->showForm = false;
        $this->showFileBrowser = false;
    }

    public function updatedLinkedAudiobookId()
    {
        $this->syncLinkedAudiobookPreview();
    }

    #[On('file-selected')]
    public function handleFileSelection($filePath)
    {
        $this->selectedOriginalFile = $filePath;
        $this->showFileBrowser = false;
        session()->flash('message', 'File selected: ' . basename($filePath));
    }

    public function create()
    {
        $this->resetForm();
        $this->showForm = true;
    }

    public function edit($productId)
    {
        $product = Product::with('category')->findOrFail($productId);
        $this->editingProduct = $product->id;
        $this->is_bundle = $product->is_bundle;
        $this->is_purchasable = $product->is_purchasable;
        $this->editorial_ready = $product->editorial_ready;
        $this->catalogue_key = $product->catalogue_key ?? '';
        $this->display_title = $product->display_title ?? '';
        $this->edition_language = $product->edition_language ?? '';
        $this->bundle_item_ids = $product->bundleItems->modelKeys();
        $this->name = $product->name;
        $this->description = $product->description;
        $this->short_description = $product->short_description;
        $this->purchase_panel_description = $product->purchase_panel_description ?? '';
        $this->price = $product->price;
        $this->sale_price = $product->sale_price;
        $this->inr_price = $product->inr_price;
        $this->inr_sale_price = $product->inr_sale_price;
        $this->student_price = $product->student_price;
        $this->student_inr_price = $product->student_inr_price;
        $this->type = $product->type;
        $this->content_type = $product->content_type ?: 'audio';
        $this->audio_type = $product->audio_type;
        $this->audio_features = $product->audio_features ?? [];
        $this->preview_duration = $product->preview_duration;
        $this->tags = $product->tags;
        $this->meta_title = $product->meta_title;
        $this->meta_description = $product->meta_description;
        $this->meta_keywords = $product->meta_keywords;
        $this->is_active = $product->is_active;
        $this->is_featured = $product->is_featured;
        $this->sort_order = $product->sort_order;
        $this->category_id = $product->category_id;
        $this->linked_audiobook_id = $product->linked_audiobook_id ?? '';
        $this->related_audio_product_id = $product->related_audio_product_id ?? '';
        $this->pdf_file_path = $product->pdf_file_path ?? '';
        $this->pdf_file_url = $product->pdf_file_url
            ?: ($product->pdf_file_path ? Storage::disk('public')->url($product->pdf_file_path) : '');
        $this->html_book_path = $product->html_book_path ?? '';
        $this->html_book_url = $product->html_book_url ?? '';
        $this->existingPreviewImageUrl = $product->preview_file
            ? Storage::disk('public')->url($product->preview_file)
            : '';
        $this->syncLinkedAudiobookPreview();
        $this->showForm = true;
    }

    public function save()
    {
        $this->normalizePriceFields();

        $this->validate();

        if ($this->editingProduct && (int) $this->related_audio_product_id === (int) $this->editingProduct) {
            $this->addError('related_audio_product_id', 'A product cannot be related to itself.');
            return;
        }

        $data = [
            'is_bundle' => $this->is_bundle, 'is_purchasable' => $this->is_purchasable,
            'editorial_ready' => $this->editorial_ready, 'catalogue_key' => $this->catalogue_key ?: null,
            'display_title' => $this->display_title ?: null, 'edition_language' => $this->edition_language ?: null,
            'name' => $this->name,
            'description' => $this->description,
            'short_description' => $this->short_description,
            'purchase_panel_description' => $this->purchase_panel_description,
            'price' => (float) $this->price,
            'sale_price' => $this->sale_price !== '' ? (float) $this->sale_price : null,
            'inr_price' => $this->inr_price !== '' ? (float) $this->inr_price : null,
            'inr_sale_price' => $this->inr_sale_price !== '' ? (float) $this->inr_sale_price : null,
            'student_price' => $this->student_price !== '' ? (float) $this->student_price : null,
            'student_inr_price' => $this->student_inr_price !== '' ? (float) $this->student_inr_price : null,
            'type' => $this->type,
            'content_type' => $this->content_type,
            'audio_type' => $this->audio_type,
            'audio_features' => $this->audio_features,
            'linked_audiobook_id' => $this->linked_audiobook_id ?: null,
            'related_audio_product_id' => $this->related_audio_product_id ?: null,
            'preview_duration' => $this->preview_duration ?: 30,
            'tags' => $this->tags,
            'meta_title' => $this->meta_title,
            'meta_description' => $this->meta_description,
            'meta_keywords' => $this->meta_keywords,
            'is_active' => $this->is_active,
            'is_featured' => $this->is_featured,
            'sort_order' => $this->sort_order,
            'category_id' => $this->category_id,
            'pdf_file_path' => $this->pdf_file_path ?: null,
            'pdf_file_url' => $this->pdf_file_url ?: null,
            'html_book_path' => $this->html_book_path ?: null,
            'html_book_url' => $this->html_book_url ?: null,
        ];

        $candidate = $this->editingProduct ? Product::findOrFail($this->editingProduct) : new Product;
        if ($candidate->exists && $candidate->is_bundle !== (bool) $this->is_bundle) {
            $this->addError('is_bundle', 'Create a separate product to change between an individual book and a bundle.');
            return;
        }
        $candidate->fill($data);
        if ($this->catalogue_key || $this->is_bundle) {
            if (! $this->display_title || ! $this->edition_language || ! $this->catalogue_key) {
                $this->addError('catalogue_key', 'Collection products need a display title, stable title key, and narration edition.');
                return;
            }
            if ($this->is_bundle) {
                app(\App\Services\ProductBundleService::class)->validateComposition($candidate, $this->bundle_item_ids);
                $data['linked_audiobook_id'] = null;
            } elseif (! $candidate->linkedAudiobook || $candidate->linkedAudiobook->language !== $this->edition_language) {
                $this->addError('linked_audiobook_id', 'Choose the audiobook matching the narration edition.');
                return;
            }
        }
        $audioService = app(AudioSecurityService::class);

        // Handle file uploads with encryption
        if ($this->preview_file) {
            // Store preview file normally for public access
            $data['preview_file'] = $this->preview_file->store('products/previews', 'public');
        }

        // Handle selected original file encryption
        if ($this->selectedOriginalFile) {
            try {
                // Create a temporary product ID for encryption if creating new product
                $tempProductId = $this->editingProduct ?: time();
                $encryptedPath = $audioService->encryptOriginalFile($this->selectedOriginalFile, $tempProductId);
                $data['audio_path'] = $encryptedPath;
            } catch (\Exception $e) {
                session()->flash('error', 'Failed to encrypt selected audio file: ' . $e->getMessage());
                return;
            }
        }

        // Legacy file upload handling (keep for backward compatibility)
        if ($this->full_file) {
            // Encrypt and store full audio file
            $tempPath = $this->full_file->storeAs('temp', uniqid() . '.' . $this->full_file->getClientOriginalExtension());
            $fullPath = storage_path('app/' . $tempPath);
            
            try {
                $encryptedPath = $audioService->encryptAndStore($fullPath);
                $data['audio_path'] = $encryptedPath;
                
                // Clean up temp file
                Storage::delete($tempPath);
            } catch (\Exception $e) {
                Storage::delete($tempPath);
                session()->flash('error', 'Failed to encrypt audio file: ' . $e->getMessage());
                return;
            }
        }

        $uploadedPdf = false;

        if ($this->pdf_book) {
            try {
                Storage::disk('public')->makeDirectory('products/pdfs');
                $pdfPath = $this->pdf_book->store('products/pdfs', 'public');
                $data['pdf_file_path'] = $pdfPath;
                $data['pdf_file_url'] = Storage::disk('public')->url($pdfPath);
                $uploadedPdf = true;
            } catch (\Throwable $e) {
                session()->flash('error', 'Failed to upload PDF book: ' . $e->getMessage());
                return;
            }
        }

        \Illuminate\Support\Facades\DB::transaction(function () use ($data, $uploadedPdf) {
        if ($this->editingProduct) {
            $product = Product::findOrFail($this->editingProduct);
            
            // Delete old files if new ones are uploaded
            if ($this->preview_file && $product->preview_file) {
                Storage::disk('public')->delete($product->preview_file);
            }
            if (($this->selectedOriginalFile || $this->full_file) && $product->audio_path) {
                Storage::disk('local')->delete($product->audio_path);
            }
            if ($this->pdf_book && $product->pdf_file_path) {
                Storage::disk('public')->delete($product->pdf_file_path);
            }
            
            $product->update($data);
            session()->flash('message', $uploadedPdf ? 'Product updated successfully. PDF book attached.' : 'Product updated successfully!');
        } else {
            $product = Product::create($data);
            session()->flash('message', $uploadedPdf ? 'Product created successfully. PDF book attached.' : 'Product created successfully!');
        }

        if ($product->is_bundle) app(\App\Services\ProductBundleService::class)->sync($product, $this->bundle_item_ids);
        });
        $this->resetForm();
    }

    public function delete($productId)
    {
        $product = Product::findOrFail($productId);
        if ($product->catalogue_key || $product->is_bundle) {
            session()->flash('error', 'Deactivate collection products instead of deleting them, to preserve purchased libraries.');
            return;
        }
        
        // Delete associated files
        if ($product->preview_file) {
            Storage::disk('public')->delete($product->preview_file);
        }
        if ($product->audio_path) {
            Storage::disk('local')->delete($product->audio_path);
        }
        if ($product->pdf_file_path) {
            Storage::disk('public')->delete($product->pdf_file_path);
        }
        
        $product->delete();
        session()->flash('message', 'Product deleted successfully!');
    }

    public function moveBundleItem(int $index, int $direction): void
    {
        $target=$index+($direction<0?-1:1);
        if(!isset($this->bundle_item_ids[$index],$this->bundle_item_ids[$target]))return;
        [$this->bundle_item_ids[$index],$this->bundle_item_ids[$target]]=[$this->bundle_item_ids[$target],$this->bundle_item_ids[$index]];
    }

    public function cancel()
    {
        $this->resetForm();
    }

    protected function getViewData(): array
    {
        $products = Product::with(['category', 'linkedAudiobook'])
            ->when($this->search, function ($query) {
                return $query->where('name', 'like', '%' . $this->search . '%')
                           ->orWhere('description', 'like', '%' . $this->search . '%')
                           ->orWhere('tags', 'like', '%' . $this->search . '%');
            })
            ->when($this->filterCategory, function ($query) {
                return $query->where('category_id', $this->filterCategory);
            })
            ->orderBy('sort_order')
            ->orderBy('name')
            ->paginate(10);

        $categories = ProductCategory::where('is_active', true)
            ->orderBy('name')
            ->get();

        $audiobooks = TtsAudiobook::withCount('chapters')
            ->orderBy('book_title')
            ->get();

        $audioProducts = Product::where('is_active', true)
            ->where(function ($query) {
                $query->whereIn('content_type', ['audio', 'book_with_audio'])
                    ->orWhereNull('content_type');
            })
            ->when($this->editingProduct, fn ($query) => $query->where('id', '!=', $this->editingProduct))
            ->orderBy('name')
            ->get(['id', 'name']);

        return [
            'bundleCandidates' => Product::where('is_bundle', false)->whereNotNull('catalogue_key')
                ->when($this->category_id, fn($q)=>$q->where('category_id',$this->category_id))
                ->when($this->edition_language, fn($q)=>$q->where('edition_language',$this->edition_language))
                ->orderBy('sort_order')->get(),
            'savedReleaseChecks' => $this->editingProduct ? Product::find($this->editingProduct)?->purchaseBlockers(false) : null,
            'products' => $products,
            'categories' => $categories,
            'audiobooks' => $audiobooks,
            'audioProducts' => $audioProducts,
            'audioFeatureOptions' => $this->audioFeatureOptions,
        ];
    }

    protected function syncLinkedAudiobookPreview(): void
    {
        $this->linkedAudiobookPreviewUrl = '';
        $this->linkedAudiobookPreviewTitle = '';
        $this->linkedAudiobookChapterCount = 0;

        if (!$this->linked_audiobook_id) {
            return;
        }

        $audiobook = TtsAudiobook::with('chapters')->find($this->linked_audiobook_id);
        if (!$audiobook) {
            return;
        }

        $this->linkedAudiobookPreviewTitle = $audiobook->resolvePreviewTitle();
        $this->linkedAudiobookChapterCount = $audiobook->chapters->count();
        $this->linkedAudiobookPreviewUrl = $audiobook->resolvePreviewUrl();
    }

    protected function normalizePriceFields(): void
    {
        foreach (['price', 'sale_price', 'inr_price', 'inr_sale_price', 'student_price', 'student_inr_price'] as $field) {
            $this->{$field} = $this->normalizeMoneyValue($this->{$field});
        }
    }

    protected function normalizeMoneyValue($value): string
    {
        if ($value === null) {
            return '';
        }

        $value = trim((string) $value);

        if ($value === '') {
            return '';
        }

        return preg_replace('/[^0-9.]/', '', $value) ?? '';
    }
}
