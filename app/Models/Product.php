<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Sluggable\HasSlug;
use Spatie\Sluggable\SlugOptions;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use App\Models\TtsAudiobook;
use App\Services\AudioSecurityService;
use App\Services\StudentPricingService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class Product extends Model implements HasMedia
{
    use HasFactory, HasSlug, InteractsWithMedia;

    protected $fillable = [
        'name',
        'slug',
        'description',
        'short_description',
        'purchase_panel_description',
        'price',
        'sale_price',
        'inr_price',
        'inr_sale_price',
        'student_price',
        'student_inr_price',
        'type',
        'content_type',
        'audio_type',
        'audio_features',
        'audio_path',
        'linked_audiobook_id',
        'related_audio_product_id',
        'preview_duration',
        'preview_file',
        'full_file',
        'pdf_file_path',
        'mobile_pdf_file_path',
        'pdf_file_url',
        'html_book_path',
        'html_book_url',
        'tags',
        'meta_title',
        'meta_description',
        'meta_keywords',
        'is_active',
        'is_featured',
        'sort_order',
        'downloads',
        'average_rating',
        'total_reviews',
        'category_id', 'is_bundle', 'is_purchasable', 'editorial_ready', 'catalogue_key', 'display_title', 'edition_language'
    ];

    protected $casts = [
        'is_bundle' => 'boolean',
        'is_purchasable' => 'boolean',
        'editorial_ready' => 'boolean',
        'audio_features' => 'array',
        'linked_audiobook_id' => 'integer',
        'related_audio_product_id' => 'integer',
        'is_active' => 'boolean',
        'is_featured' => 'boolean',
        'price' => 'decimal:2',
        'sale_price' => 'decimal:2',
        'inr_price' => 'decimal:2',
        'inr_sale_price' => 'decimal:2',
        'student_price' => 'decimal:2',
        'student_inr_price' => 'decimal:2',
        'average_rating' => 'decimal:2',
    ];

    public function getSlugOptions(): SlugOptions
    {
        return SlugOptions::create()
            ->generateSlugsFrom('name')
            ->saveSlugsTo('slug')
            ->doNotGenerateSlugsOnUpdate();
    }


    public function bundleItems()
    {
        return $this->belongsToMany(self::class, 'product_bundle_items', 'bundle_product_id', 'included_product_id')
            ->withPivot('position')->orderBy('product_bundle_items.position');
    }

    public function containingBundles()
    {
        return $this->belongsToMany(self::class, 'product_bundle_items', 'included_product_id', 'bundle_product_id');
    }

    public function editionLabel(): string
    {
        return $this->edition_language === 'en-US' ? 'English (US)' : 'English (India)';
    }

    public function canBePurchased(): bool
    {
        return $this->purchaseBlockers() === [];
    }

    /** Shared by storefront, cart, API payments, and the admin release checklist. */
    public function purchaseBlockers(bool $includeSwitches = true): array
    {
        $issues = [];
        if ($includeSwitches && ! $this->is_active) $issues[] = 'Product is not active.';
        if ($includeSwitches && ! $this->is_purchasable) $issues[] = 'Purchasing is disabled.';
        if ($issues) return $issues;
        // Existing music and Practicing Happiness products keep their current release rules.
        if (! $this->catalogue_key && ! $this->is_bundle) return [];
        if ((float) $this->price <= 0 || (float) $this->inr_price <= 0
            || ($this->sale_price !== null && (float) $this->sale_price <= 0)
            || ($this->inr_sale_price !== null && (float) $this->inr_sale_price <= 0)) {
            $issues[] = 'Set positive USD and INR prices before release.';
        }
        if (! $this->category?->is_active) $issues[] = 'Collection is hidden.';
        if ($this->is_bundle) {
            $items = $this->bundleItems()->get();
            try {
                app(\App\Services\ProductBundleService::class)->validateComposition($this, $items->modelKeys());
            } catch (\Illuminate\Validation\ValidationException $e) {
                $issues[] = 'Bundle membership is incomplete or invalid.';
            }
            foreach ($items as $item) {
                if ($item->is_bundle || ! $item->canBePurchased()) {
                    $issues[] = 'Every included audiobook must be ready for purchase.';
                    break;
                }
            }
            return array_values(array_unique($issues));
        }
        if (! $this->editorial_ready) $issues[] = 'Final editorial approval is pending.';
        $book = $this->linkedAudiobook;
        if (! $book || $book->language !== $this->edition_language) {
            $issues[] = 'Link the matching narration edition.';
        } else {
            $chapters = $book->chapters;
            if ($chapters->count() !== 8 || $chapters->contains(fn ($c) =>
                $c->status !== 'done' || ! $c->audio_path || ! Storage::disk('local')->exists($c->audio_path))) {
                $issues[] = 'All eight chapter recordings must be ready.';
            }
        }
        return $issues;
    }

    public function category()
    {
        return $this->belongsTo(ProductCategory::class);
    }

    public function linkedAudiobook()
    {
        return $this->belongsTo(TtsAudiobook::class, 'linked_audiobook_id');
    }

    public function relatedAudioProduct()
    {
        return $this->belongsTo(Product::class, 'related_audio_product_id');
    }

    public function cartItems()
    {
        return $this->hasMany(Cart::class);
    }

    public function getCurrentPrice($user = null)
    {
        $pricing = app(StudentPricingService::class)->forRegularProduct($this, $user ?: Auth::user());

        return $pricing['final_usd'];
    }

    public function getStudentPriceData($user = null): array
    {
        return app(StudentPricingService::class)->forRegularProduct($this, $user ?: Auth::user());
    }

    public function productImageUrl(string $conversion = ''): ?string
    {
        $mediaUrl = $conversion !== ''
            ? $this->getFirstMediaUrl('images', $conversion)
            : $this->getFirstMediaUrl('images');

        if ($mediaUrl) {
            return $mediaUrl;
        }

        if ($this->preview_file) {
            return Storage::disk('public')->url($this->preview_file);
        }

        return null;
    }

    public function resolvePreviewUrl(): ?string
    {
        if ($this->isPdfOnlyBook()) {
            return null;
        }

        if ($this->audio_path) {
            return app(AudioSecurityService::class)->generateSignedUrl(
                $this->audio_path,
                $this->preview_duration
            );
        }

        $audiobook = $this->relationLoaded('linkedAudiobook')
            ? $this->linkedAudiobook
            : $this->linkedAudiobook()->with('chapters')->first();

        if (!$audiobook) {
            return null;
        }

        // Serve a separately encrypted 150-second sample whenever available.
        // Never expose the complete chapter's signed URL to non-buyers.
        if ($audiobook->preview_audio_path && Storage::disk('local')->exists($audiobook->preview_audio_path)) {
            return app(AudioSecurityService::class)->generateSignedUrl(
                $audiobook->preview_audio_path,
                null,
                15
            );
        }

        $chapter = $audiobook->resolvePreviewChapter();
        if ($chapter && $chapter->audio_path && Storage::disk('local')->exists($chapter->audio_path)) {
            return app(AudioSecurityService::class)->generateSignedUrl(
                $chapter->audio_path,
                min(180, max(120, (int) ($this->preview_duration ?: 150)))
            );
        }

        return null;
    }

    public function isPdfOnlyBook(): bool
    {
        return $this->content_type === 'pdf_book';
    }

    public function isBookWithAudio(): bool
    {
        return $this->content_type === 'book_with_audio';
    }

    public function hasAudioPreviewSource(): bool
    {
        return ! $this->isPdfOnlyBook()
            && ($this->audio_path || $this->linked_audiobook_id);
    }

    public function previewDisplayDuration(): ?int
    {
        return $this->preview_duration ?: null;
    }

    public function hasDiscount()
    {
        return $this->sale_price && $this->sale_price < $this->price;
    }

    public function getDiscountPercentage()
    {
        if (!$this->hasDiscount()) {
            return 0;
        }
        
        return round((($this->price - $this->sale_price) / $this->price) * 100);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeFeatured($query)
    {
        return $query->where('is_featured', true);
    }

    public function scopeByCategory($query, $categoryId)
    {
        return $query->where('category_id', $categoryId);
    }

    public function scopeSearch($query, $search)
    {
        return $query->where(function ($q) use ($search) {
            $q->whereFullText(['name', 'description', 'tags'], $search)
                ->orWhere('name', 'like', "%{$search}%")
                ->orWhere('description', 'like', "%{$search}%")
                ->orWhere('tags', 'like', "%{$search}%");
        });
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('images')
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp']);

        $this->addMediaCollection('audio')
            ->acceptsMimeTypes(['audio/mp4', 'audio/aac', 'audio/mpeg', 'audio/wav', 'audio/ogg']);

        $this->addMediaCollection('preview')
            ->acceptsMimeTypes(['audio/mpeg', 'audio/wav', 'audio/ogg'])
            ->singleFile();
    }

    public function registerMediaConversions(Media $media = null): void
    {
        $this->addMediaConversion('thumb')
            ->width(300)
            ->height(300)
            ->sharpen(10)
            ->performOnCollections('images');

        $this->addMediaConversion('cover')
            ->width(800)
            ->height(600)
            ->performOnCollections('images');
    }

    /**
     * Get secure preview URL
     */
    public function getPreviewUrl($duration = null)
    {
        if (!$this->full_file) {
            return null;
        }

        $audioService = app(\App\Services\AudioSecurityService::class);
        return $audioService->generateSecureUrl(
            $this->full_file,
            $duration ?: $this->preview_duration,
            30 // 30 minutes expiry
        );
    }

    /**
     * Get secure full audio URL (for purchased content)
     */
    public function getFullAudioUrl()
    {
        if (!$this->full_file) {
            return null;
        }

        $audioService = app(\App\Services\AudioSecurityService::class);
        return $audioService->generateSecureUrl(
            $this->full_file,
            null, // No duration limit
            120 // 2 hours expiry
        );
    }

    /**
     * Check if user can access full audio
     */
    public function canUserAccessFull($user)
    {
        if (!$user) {
            return false;
        }

        // Check active subscription
        $hasSubscription = $user->subscriptions()
            ->where('status', 'active')
            ->where('ends_at', '>', now())
            ->exists();

        if ($hasSubscription) {
            return true;
        }

        // Check individual purchase
        return $user->hasMusicProductAccess($this->id);
    }

    /**
     * Get audio metadata
     */
    public function getAudioMetadata()
    {
        if (!$this->full_file) {
            return null;
        }

        $audioService = app(\App\Services\AudioSecurityService::class);
        return $audioService->getAudioMetadata($this->full_file);
    }
}
