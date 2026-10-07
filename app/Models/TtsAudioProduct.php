<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use App\Models\TtsAudiobook;
use App\Services\StudentPricingService;
use Illuminate\Support\Facades\Auth;

class TtsAudioProduct extends Model
{
    use HasFactory;

    protected static ?bool $hasBackendCategoryNameColumn = null;

    protected $fillable = [
        'name',
        'description',
        'category',
        'language',
        'accent',
        'price',
        'sale_price',
        'inr_price',
        'inr_sale_price',
        'product_type',
        'pdf_price',
        'bundle_price',
        'audio_only_price',
        'pdf_price_inr',
        'bundle_price_inr',
        'bundle_sale_price_inr',
        'student_audio_price',
        'student_audio_price_inr',
        'student_pdf_price',
        'student_pdf_price_inr',
        'student_bundle_price',
        'student_bundle_price_inr',
        'pdf_file_path',
        'mobile_pdf_file_path',
        'pdf_file_url',
        'html_book_path',
        'html_book_url',
        'linked_audiobook_id',
        'parent_product_id',
        'preview_duration',
        'background_music_url',
        'cover_image_url',
        'sample_messages',
        'total_messages_count',
        'backend_category_id',
        'backend_category_name',
        'is_active',
        'short_description',
        'tags',
        'sort_order',
        'is_featured',
        'cover_image_path',
        'meta_title',
        'meta_description',
        'meta_keywords',
        'bg_music_volume',
        'message_repeat_count',
        'repeat_interval',
        'message_interval',
        'fade_in_duration',
        'fade_out_duration',
        'enable_silence_padding',
        'silence_start',
        'silence_end',
        'has_background_music',
        'background_music_type',
        'background_music_track',
        'audio_urls',
        'preview_audio_url',
        'slug',
        'group_key'
    ];

    protected $casts = [
        'sample_messages' => 'array',
        'audio_urls' => 'array',
        'price' => 'decimal:2',
        'sale_price' => 'decimal:2',
        'inr_price' => 'decimal:2',
        'inr_sale_price' => 'decimal:2',
        'pdf_price' => 'decimal:2',
        'bundle_price' => 'decimal:2',
        'audio_only_price' => 'decimal:2',
        'pdf_price_inr' => 'decimal:2',
        'bundle_price_inr' => 'decimal:2',
        'bundle_sale_price_inr' => 'decimal:2',
        'student_audio_price' => 'decimal:2',
        'student_audio_price_inr' => 'decimal:2',
        'student_pdf_price' => 'decimal:2',
        'student_pdf_price_inr' => 'decimal:2',
        'student_bundle_price' => 'decimal:2',
        'student_bundle_price_inr' => 'decimal:2',
        'preview_duration' => 'integer',
        'linked_audiobook_id' => 'integer',
        'total_messages_count' => 'integer',
        'is_active' => 'boolean',
        'is_featured' => 'boolean',
        'enable_silence_padding' => 'boolean',
        'has_background_music' => 'boolean',
        'bg_music_volume' => 'float',
        'message_repeat_count' => 'integer',
        'repeat_interval' => 'float',
        'message_interval' => 'float',
        'fade_in_duration' => 'float',
        'fade_out_duration' => 'float',
        'silence_start' => 'float',
        'silence_end' => 'float'
    ];

    // Dynamically expose display_name when serialized (used by Flutter UI)
    protected $appends = ['display_name'];

    /**
     * Get the category this product belongs to
     */
    public function ttsCategory()
    {
        return $this->belongsTo(TtsCategory::class, 'category', 'name');
    }

    /**
     * Get all purchases of this product
     */
    public function purchases()
    {
        return $this->hasMany(TtsProductPurchase::class);
    }

    public function linkedAudiobook()
    {
        return $this->belongsTo(TtsAudiobook::class, 'linked_audiobook_id');
    }

    /**
     * Get all versions of this product
     */
    public function versions()
    {
        return $this->hasMany(\App\Models\ProductVersion::class, 'product_id');
    }

    /**
     * Get completed purchases of this product
     */
    public function completedPurchases()
    {
        return $this->purchases()->where('status', 'completed');
    }

    /**
     * Check if a specific user has purchased this product
     */
    public function isPurchasedByUser($userId)
    {
        return $this->completedPurchases()
            ->where('user_id', $userId)
            ->exists();
    }

    /**
     * Get purchase record for a specific user
     */
    public function getPurchaseByUser($userId)
    {
        return $this->completedPurchases()
            ->where('user_id', $userId)
            ->first();
    }

    /**
     * Scope for active products
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope for products by category
     */
    public function scopeByCategory($query, $category)
    {
        return $query->where('category', $category);
    }

    /**
     * Scope for products by language
     */
    public function scopeByLanguage($query, $language)
    {
        return $query->where('language', $language);
    }

    /**
     * Get formatted price with currency
     */
    public function getFormattedPriceAttribute()
    {
        return '$' . number_format($this->price, 2);
    }

    public function getStudentPriceData(string $productType = 'audio', $user = null): array
    {
        return app(StudentPricingService::class)->forTtsProduct($this, $productType, $user ?: Auth::user());
    }

    /**
     * Accessor for combined language + product name for frontend display
     */
    public function getDisplayNameAttribute()
    {
        // Avoid duplicating language if already prefixed
        $prefix = $this->language;
        if (!$prefix) {
            return $this->name;
        }
        $normalized = strtolower($this->name ?? '');
        if (str_starts_with($normalized, strtolower($prefix).' -') || str_starts_with($normalized, strtolower($prefix).':')) {
            return $this->name; // already contains language
        }
        return trim($prefix.' - '.$this->name);
    }

    /**
     * Check if product has preview samples
     */
    public function hasPreviewSamples()
    {
        return !empty($this->sample_messages) && count($this->sample_messages) > 0;
    }

    /**
     * Get random sample message for preview
     */
    public function getRandomSampleMessage()
    {
        if (!$this->hasPreviewSamples()) {
            return null;
        }

        return $this->sample_messages[array_rand($this->sample_messages)];
    }

    public static function supportsBackendCategoryName(): bool
    {
        if (static::$hasBackendCategoryNameColumn === null) {
            static::$hasBackendCategoryNameColumn = Schema::hasColumn('tts_audio_products', 'backend_category_name');
        }

        return static::$hasBackendCategoryNameColumn;
    }

    // Ensure slug present when saving (basic auto-generation if missing)
    protected static function booted()
    {
        static::saving(function ($model) {
            if (empty($model->slug) && !empty($model->name)) {
                $base = Str::slug($model->name);
                $slug = $base;
                $i = 1;
                while (static::where('slug', $slug)->where('id', '!=', $model->id)->exists()) {
                    $slug = $base.'-'.$model->id.'-'.$i;
                    $i++;
                }
                $model->slug = $slug;
            }
            // derive group_key if not set: base name without locale suffix or hash of first sample
            if (empty($model->group_key)) {
                $baseName = preg_replace('/-(en|hi|es|fr|de|it|pt|ja|ko|zh)(_[A-Z]{2})?(-[a-z0-9]+)?$/i','',$model->slug ?? '');
                $candidate = $baseName ?: ($model->name ? Str::slug($model->name) : null);
                if (!$candidate && is_array($model->sample_messages) && count($model->sample_messages)) {
                    $candidate = substr(sha1($model->sample_messages[0]),0,16);
                }
                $model->group_key = $candidate;
            }
        });
    }
}
