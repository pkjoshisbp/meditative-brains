<?php

namespace App\Livewire;

use App\Models\Product;
use Livewire\Component;

class ProductDetail extends Component
{
    public Product $product;

    public function mount(string $slug): void
    {
        $this->product = Product::with(['category', 'media', 'linkedAudiobook', 'relatedAudioProduct.category'])
            ->where('slug', $slug)
            ->where('is_active', true)
            ->firstOrFail();
        if ($this->product->catalogue_key) {
            $this->redirectRoute($this->product->is_bundle ? 'audiobooks.collection' : 'audiobooks.book',
                ($this->product->is_bundle ? ['slug' => $this->product->category->slug] : ['key' => $this->product->catalogue_key]) + ['edition' => $this->product->edition_language]);
        }
    }

    public function addToCart(): void
    {
        $this->product->refresh();
        abort_unless($this->product->canBePurchased(), 422, 'This product is not available for purchase yet.');
        if (auth()->check()) {
            auth()->user()->cartItems()->updateOrCreate(
                ['product_id' => $this->product->id],
                [
                    'quantity' => 1,
                    'price' => $this->product->getCurrentPrice(),
                ]
            );

            $count = auth()->user()->cartItems()->count();
        } else {
            $cart = session()->get('cart', []);
            $cart[$this->product->id] = [
                'name' => $this->product->name,
                'price' => $this->product->getCurrentPrice(),
                'quantity' => 1,
            ];
            session()->put('cart', $cart);
            $count = count($cart);
        }

        app(\App\Services\MarketingTracker::class)->record('AddToCart', [
            'content_name' => $this->product->name,
            'content_ids' => [(string) $this->product->id],
            'content_type' => 'product',
        ], null, null, auth()->user());

        $this->dispatch('cart-updated', count: $count);
        session()->flash('message', '"' . $this->product->name . '" added to cart!');
    }

    public function render()
    {
        $similarProducts = Product::with(['category', 'media'])
            ->where('is_active', true)
            ->where('id', '!=', $this->product->id)
            ->where('category_id', $this->product->category_id)
            ->when($this->product->related_audio_product_id, fn ($query) => $query->where('id', '!=', $this->product->related_audio_product_id))
            ->orderBy('is_featured', 'desc')
            ->orderBy('sort_order')
            ->limit(3)
            ->get();

        $bundleProduct = null;
        if (preg_match('/^practicing-happiness-(en-in|en-us|hi)-(audio|ebook)$/', $this->product->slug, $matches)) {
            $bundleProduct = Product::where('slug', 'practicing-happiness-'.$matches[1].'-bundle')->first();
        }

        return view('livewire.product-detail', [
            'product' => $this->product,
            'similarProducts' => $similarProducts,
            'bundleProduct' => $bundleProduct,
        ])->layout('layouts.app-frontend', [
            'title' => $this->product->meta_title ?: $this->product->name,
            'description' => $this->product->meta_description ?: ($this->product->short_description ?: ($this->product->name . ' — explore the digital edition, preview available audio, and purchase securely at Mental Fitness Store.')),
            'keywords' => $this->product->meta_keywords ?: ('mental fitness, ' . $this->product->name . ', ebook, audiobook, mindfulness, emotional resilience, wellness audio'),
        ]);
    }
}
