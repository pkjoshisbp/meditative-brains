<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\Admin\DynamicSoundscapePresetController;
use App\Http\Controllers\Admin\SoundscapeLayerController;
use App\Http\Controllers\Admin\TtsAudioClipController;
use App\Http\Controllers\AudioStreamController;
use App\Http\Controllers\Auth\OtpLoginController;
use App\Http\Controllers\Auth\PasskeyLoginOptionsController;
use App\Http\Controllers\BgMusicStreamController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\MarketingEventController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ProductPreviewController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\SubscriptionController;
use App\Livewire\Admin\AffiliateManager;
use App\Livewire\Admin\ContentAnnouncementManager;
use App\Livewire\Admin\AttentionGuideManager;
use App\Livewire\Admin\AudioBookChapterSections;
use App\Livewire\Admin\AudioBookGenerator;
use App\Livewire\Admin\AudioGenerator;
use App\Livewire\Admin\CategoryManagement;
use App\Livewire\Admin\CategoryManager;
use App\Livewire\Admin\CampaignAnalytics;
use App\Livewire\Admin\CustomerManager;
use App\Livewire\Admin\DailyNudgePlaylistManager;
use App\Livewire\Admin\MotivationMessageForm;
use App\Livewire\Admin\MotivationMessageFormWorking;
use App\Livewire\Admin\OrderManager;
use App\Livewire\Admin\ProductManager;
use App\Livewire\Admin\ProductManagerSimple;
use App\Livewire\Admin\PromoCodeManager;
use App\Livewire\Admin\StudentVerificationManager;
use App\Livewire\Admin\SubscriptionManager;
use App\Livewire\Admin\SubscriptionPlanManager;
use App\Livewire\Admin\TestComponent;
use App\Livewire\Admin\TestComponentFixed;
use App\Livewire\Admin\TtsProductManager;
use App\Livewire\Admin\TtsTest;
use App\Livewire\Admin\UserManager;
use App\Livewire\Admin\VoiceTrainingManager;
use App\Livewire\AudioExperienceCatalog;
use App\Livewire\AudioExperienceDetail;
use App\Livewire\Homepage;
use App\Livewire\ProductCatalog;
use App\Livewire\ProductDetail;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use Laravel\Passkeys\Http\Controllers\PasskeyConfirmationController;
use Laravel\Passkeys\Http\Controllers\PasskeyLoginController;
use Laravel\Passkeys\Http\Controllers\PasskeyRegistrationController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

// First-party campaign events and consent choices.
Route::post('/marketing/event', [MarketingEventController::class, 'store'])->middleware('throttle:120,1')->name('marketing.event');
Route::post('/marketing/consent', [MarketingEventController::class, 'consent'])->middleware('throttle:30,1')->name('marketing.consent');

Route::post('/products/{product}/reviews', [\App\Http\Controllers\ProductReviewController::class, 'store'])->middleware(['auth','throttle:5,1'])->name('products.reviews.store');

// Audiobook collections: draft metadata is browsable; purchase gates are enforced server-side.
Route::get('/audiobooks', [\App\Http\Controllers\AudiobookCollectionController::class, 'index'])->name('audiobooks.index');
Route::get('/audiobooks/collections/{slug}', [\App\Http\Controllers\AudiobookCollectionController::class, 'collection'])->name('audiobooks.collection');
Route::get('/audiobooks/books/{key}', [\App\Http\Controllers\AudiobookCollectionController::class, 'book'])->name('audiobooks.book');

// Focused landing page for the broader Mental Fitness collection campaign.
Route::get('/discover-mental-fitness', function () {
    $edition = session('user_currency') === 'INR' ? 'en-IN' : 'en-US';
    $collections = \App\Models\ProductCategory::active()
        ->where('is_audiobook_collection', true)
        ->with(['products' => fn ($q) => $q->where('is_bundle', false)
            ->where('edition_language', $edition)->orderBy('sort_order')])
        ->ordered()->get();
    return view('pages.discover-mental-fitness', compact('collections', 'edition'));
})->name('mental-fitness.discover');

// Free-access campaign paused. Keep route name for any existing links; do not publish landing page.
Route::get('/start-free', function () {
    abort(404);
})->name('mental-fitness.start-free');

// Frontend Routes
Route::get('/', Homepage::class)->name('home');
Route::get('/practicing-happiness', function () {
    // Visitors who have already heard the long Facebook audiobook advertisement
    // reach the focused offer first. "Know More" bypasses this redirect.
    if (request()->query('utm_campaign') === 'mf_brian_collection_20261120'
        && !request()->boolean('details')) {
        return redirect()->route('quick-buy', array_merge(request()->query(), [
            'featured' => 'practicing-happiness-en-us-audio',
        ]), 302);
    }
    $products = \App\Models\Product::whereIn('slug', [
        'practicing-happiness-en-in-audio', 'practicing-happiness-en-in-ebook', 'practicing-happiness-en-in-bundle',
        'practicing-happiness-en-us-audio', 'practicing-happiness-en-us-ebook', 'practicing-happiness-en-us-bundle',
        'practicing-happiness-hi-audio', 'practicing-happiness-hi-ebook', 'practicing-happiness-hi-bundle',
    ])->get()->keyBy('slug');

    return view('pages.practicing-happiness', [
        'products' => $products,
        'membership' => \App\Models\SubscriptionPlan::findOrFail(3),
    ]);
})->name('practicing-happiness.landing');
Route::get('/campaign/{theme}', function (string $theme) {
    $campaigns = [
        'confidence-personal-growth' => [
            'title' => 'Confidence & Personal Growth',
            'headline' => 'What might you try if self-doubt no longer made the decisions?',
            'lead' => 'Confidence is not something you must possess before you begin. It is something you can practice, one meaningful step at a time.',
            'description' => 'Explore confidence, self-doubt, fear of failure, self-worth and the courage to begin with five practical audiobooks.',
            'previewTitle' => 'Practicing Confidence',
            'books' => ['Practicing Confidence', 'Overcoming Self-Doubt', 'Breaking the Fear of Failure', 'Building Self-Worth', 'The Courage to Begin'],
            'prefix' => 'confidence-personal-growth-collection',
            'previewPrefix' => 'practicing-confidence',
        ],
        'success-motivation' => [
            'title' => 'Success & Motivation',
            'headline' => 'Motivation helps you begin. What helps you keep going?',
            'lead' => 'Build habits that carry you forward when the first burst of excitement disappears. Discover practical approaches to focus, discipline and progress.',
            'description' => 'Five audiobooks exploring productive self-talk, discipline, procrastination, growth mindset and focus.',
            'previewTitle' => 'Self-Talk for Success',
            'books' => ['Self-Talk for Success', 'Practicing Discipline', 'Breaking Procrastination', 'Developing a Growth Mindset', 'Practicing Focus'],
            'prefix' => 'success-motivation-collection',
            'previewPrefix' => 'self-talk-for-success',
        ],
    ];
    abort_unless(isset($campaigns[$theme]), 404);
    $campaign = $campaigns[$theme];
    // Facebook campaign landing pages default to the Ryan-narrated US edition,
    // regardless of visitor location; currency/pricing remains geo-localized.
    $edition = request()->query('edition', 'en-us');
    abort_unless(in_array($edition, ['en-in', 'en-us'], true), 404);
    $bundle = \App\Models\Product::where('slug', $campaign['prefix'].'-'.$edition.'-bundle')->where('is_active', true)->firstOrFail();
    $previewProduct = \App\Models\Product::where('slug', $campaign['previewPrefix'].'-'.$edition.'-audio')->where('is_active', true)->firstOrFail();
    return view('pages.campaign-collection', compact('campaign', 'edition', 'bundle', 'previewProduct', 'theme'));
})->name('campaign.collection');

Route::get('/quick-buy', function () {
    // Campaign-facing offer is intentionally smaller than the full shopping list.
    // Only explicitly supported, active audiobook products can use this mode.
    $focus = request()->query('focus');
    if (is_string($focus) && in_array($focus, [
        'practicing-happiness-en-us-audio',
        'practicing-happiness-en-in-audio',
    ], true)) {
        $product = \App\Models\Product::where('slug', $focus)->where('is_active', true)->firstOrFail();
        return view('pages.quick-buy-focused', compact('product'));
    }
    $collections = \App\Models\ProductCategory::where('is_active', true)
        ->where('is_audiobook_collection', true)
        ->with(['products' => fn($q) => $q->where('is_active', true)->with('bundleItems')->orderBy('sort_order')])
        ->orderBy('sort_order')->get();
    $tts = \App\Models\Product::with('category')->where('is_active', true)->whereNull('catalogue_key')
        ->where('is_bundle', false)->where(function($q) {
            $q->where('audio_type', 'tts')->orWhereHas('category',
                fn($c) => $c->where('name','like','%TTS%')->orWhere('name','like','%Affirmation%'));
        })->orderBy('sort_order')->limit(80)->get();
    $featuredProduct = \App\Models\Product::where('slug', request()->query('featured') === 'practicing-happiness-en-us-audio'
        ? 'practicing-happiness-en-us-audio'
        : (session('user_currency') === 'INR' ? 'practicing-happiness-en-in-audio' : 'practicing-happiness-en-us-audio'))
        ->where('is_active',true)->first();
    return view('pages.quick-buy', compact('collections','tts','featuredProduct'));
})->name('quick-buy');
Route::get('/products', ProductCatalog::class)->name('products');
Route::get('/products/{slug}', ProductDetail::class)->name('products.show');
// Ebook assets are gated to admins. Book content is served to buyers/subscribers
// only through the authenticated /api/library/.../html-content endpoints; this
// public route is intentionally NOT open to avoid leaking the full book text.
Route::middleware(['auth', 'role:admin'])->get('/ebook/{assetPath?}', function (?string $assetPath = null) {
    $ebookRoot = realpath(base_path('ebook'));
    abort_unless($ebookRoot, 404);

    $assetPath = trim((string) $assetPath, '/');
    $candidate = $ebookRoot.($assetPath !== '' ? DIRECTORY_SEPARATOR.$assetPath : '');

    if (is_dir($candidate)) {
        $candidate .= DIRECTORY_SEPARATOR.'index.html';
    }

    $path = realpath($candidate);

    abort_unless(
        $path
        && is_file($path)
        && (str_starts_with($path, $ebookRoot.DIRECTORY_SEPARATOR) || $path === $ebookRoot),
        404
    );

    return response()->file($path);
})->where('assetPath', '.*')->name('ebook.asset');
Route::get('/simple-test', function () {
    return view('test-page');
})->name('simple-test');

// Audio streaming with signed URLs
Route::get('/audio/stream', [AudioStreamController::class, 'stream'])->name('audio.stream');
Route::get('/audio/signed-stream', [AudioStreamController::class, 'signedStream'])
    ->name('audio.signed-stream')
    ->middleware('signed')
    ->withoutMiddleware([
        StartSession::class,
        ShareErrorsFromSession::class,
        PreventRequestForgery::class,
    ]);

// Public Audio Experiences (Meditative Minds Audio) - avoid /audio directory conflict
Route::get('/mind-audio', AudioExperienceCatalog::class)->name('audio.catalog');
Route::get('/mind-audio/{slug}', AudioExperienceDetail::class)->name('audio.detail');

// Background music secure issue endpoint (admin only for now)
Route::middleware(['auth', 'role:admin'])->get('/bg-music/issue', [BgMusicStreamController::class, 'issue'])
    ->name('bg-music.issue');

// Product preview URLs
Route::post('/audio/preview-url', [ProductPreviewController::class, 'getPreviewUrl'])
    ->name('audio.preview-url');

// Admin Routes (protected by auth middleware)
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::view('/video-studio', 'admin.video-studio')->name('video-studio');
    Route::get('/dashboard', function () {
        $azureUsage = app(\App\Services\AzureTtsUsageService::class)->currentMonthSummary();

        return view('admin.dashboard', compact('azureUsage'));
    })->name('dashboard');

    Route::get('/product-reviews', [\App\Http\Controllers\ProductReviewController::class, 'index'])->name('product-reviews.index');
    Route::post('/product-reviews/offline', [\App\Http\Controllers\ProductReviewController::class, 'storeOffline'])->name('product-reviews.offline');
    Route::patch('/product-reviews/{review}', [\App\Http\Controllers\ProductReviewController::class, 'moderate'])->name('product-reviews.moderate');
    Route::get('/categories', CategoryManager::class)->name('categories');
    Route::get('/audiobook-collections', CategoryManager::class)->name('audiobook-collections');
    Route::get('/products', ProductManager::class)->name('products');
    Route::get('/products-simple', ProductManagerSimple::class)->name('products.simple');
    Route::get('/test', TestComponent::class)->name('test');
    Route::get('/test-fixed', TestComponentFixed::class)->name('test-fixed');

    // TTS Integration Routes
    Route::get('/tts/messages', MotivationMessageForm::class)->name('tts.messages');
    Route::get('/tts/messages-working', MotivationMessageFormWorking::class)->name('tts.messages-working');
    Route::get('/tts/categories', CategoryManagement::class)->name('tts.categories');
    Route::get('/tts/generator', AudioGenerator::class)->name('tts.generator');
    Route::get('/tts/audio-clips/{clip}/stream', [TtsAudioClipController::class, 'stream'])->name('tts.audio-clips.stream');
    Route::get('/tts/audio-clips/{clip}/download', [TtsAudioClipController::class, 'download'])->name('tts.audio-clips.download');
    Route::get('/tts/test', TtsTest::class)->name('tts.test');

    // TTS Products Management Routes
    Route::get('/tts/products', TtsProductManager::class)->name('tts.products');

    // Audiobook Generator
    Route::get('/tts/audiobook', AudioBookGenerator::class)->name('tts.audiobook');
    Route::get('/tts/audiobook/{bookId}/chapters/{chapterNumber}/sections', AudioBookChapterSections::class)
        ->name('tts.audiobook.sections');

    // XTTS Voice Training (vast.ai)
    Route::get('/tts/voice-training', VoiceTrainingManager::class)->name('tts.voice-training');

    // Attention Guide Manager
    Route::get('/tts/attention-guides', AttentionGuideManager::class)->name('tts.attention-guides');

    // Ready-to-use Mental Fitness playlists exposed to Daily Nudges in the app.
    Route::get('/daily-nudge-playlists', DailyNudgePlaylistManager::class)
        ->name('daily-nudge-playlists');

    // BG Music Manager
    Route::get('/bg-music', [BgMusicStreamController::class, 'adminIndex'])->name('bg-music');
    Route::post('/bg-music/upload', [BgMusicStreamController::class, 'adminUpload'])->name('bg-music.upload');
    Route::post('/bg-music/update', [BgMusicStreamController::class, 'adminUpdate'])->name('bg-music.update');
    Route::post('/bg-music/delete', [BgMusicStreamController::class, 'adminDelete'])->name('bg-music.delete');

    // Sound layers downloaded by Flutter and mixed locally on the device.
    Route::get('/soundscape-layers', [SoundscapeLayerController::class, 'index'])->name('soundscape-layers.index');
    Route::post('/soundscape-layers/generate', [SoundscapeLayerController::class, 'generate'])->name('soundscape-layers.generate');
    Route::post('/soundscape-layers/upload', [SoundscapeLayerController::class, 'upload'])->name('soundscape-layers.upload');
    Route::post('/soundscape-layers/generate-common', [SoundscapeLayerController::class, 'generateCommon'])->name('soundscape-layers.generate-common');
    Route::post('/soundscape-layers/{track}', [SoundscapeLayerController::class, 'update'])->name('soundscape-layers.update');
    Route::post('/soundscape-layers/{track}/delete', [SoundscapeLayerController::class, 'destroy'])->name('soundscape-layers.delete');
    Route::get('/soundscape-layers/{track}/preview', [SoundscapeLayerController::class, 'preview'])->name('soundscape-layers.preview');

    // Dynamic soundscape presets (backend-driven configurations for Flutter synthesis).
    Route::resource('soundscape-presets', DynamicSoundscapePresetController::class)
        ->parameters(['soundscape-presets' => 'preset']);
    Route::post('/soundscape-presets/{preset}/toggle-active', [DynamicSoundscapePresetController::class, 'toggleActive'])->name('soundscape-presets.toggle-active');
    Route::post('/soundscape-presets/{preset}/toggle-featured', [DynamicSoundscapePresetController::class, 'toggleFeatured'])->name('soundscape-presets.toggle-featured');
    Route::post('/soundscape-presets/reorder', [DynamicSoundscapePresetController::class, 'reorder'])->name('soundscape-presets.reorder');

    // Store Management
    Route::get('/homepage-banners', [\App\Http\Controllers\Admin\HomepageBannerController::class, 'index'])->name('homepage-banners');
    Route::post('/homepage-banners', [\App\Http\Controllers\Admin\HomepageBannerController::class, 'store'])->name('homepage-banners.save');
    Route::delete('/homepage-banners/{id}', [\App\Http\Controllers\Admin\HomepageBannerController::class, 'destroy'])->name('homepage-banners.delete');

    Route::get('/campaign-analytics', CampaignAnalytics::class)->name('campaign-analytics');
    Route::get('/content-updates', ContentAnnouncementManager::class)->name('content-updates');
    Route::get('/orders', OrderManager::class)->name('orders');
    Route::get('/customers', CustomerManager::class)->name('customers');
    Route::get('/users', UserManager::class)->name('users');
    Route::get('/affiliates', AffiliateManager::class)->name('affiliates');

    // Subscription Management
    Route::get('/subscriptions', SubscriptionManager::class)->name('subscriptions');
    Route::get('/subscriptions/plans', SubscriptionPlanManager::class)->name('subscriptions.plans');
    Route::get('/subscriptions/promo-codes', PromoCodeManager::class)->name('subscriptions.promo-codes');
    Route::get('/students', StudentVerificationManager::class)->name('students');

    // Payment Settings
    Route::get('/settings/sms-gateway', function () {
        return view('admin.settings.sms-gateway', [
            'smsGatewaySecret' => config('services.sms_gateway.secret'),
            'smsGatewayWsUrl' => config('services.sms_gateway.ws_url'),
        ]);
    })->name('settings.sms-gateway');

    Route::get('/settings/payments', function () {
        return view('admin.settings.payments');
    })->name('settings.payments');

    Route::post('/settings/payments', function (Request $request) {
        $request->validate([
            'ccavenue_merchant_id' => 'nullable|string',
            'ccavenue_access_code' => 'nullable|string',
            'ccavenue_working_key' => 'nullable|string',
            'ccavenue_mode' => 'required|in:test,live',
            'razorpay_key_id' => 'nullable|string',
            'razorpay_key_secret' => 'nullable|string',
            'razorpay_webhook_secret' => 'nullable|string',
            'paypal_client_id' => 'nullable|string',
            'paypal_client_secret' => 'nullable|string',
            'paypal_mode' => 'required|in:sandbox,live',
            'paypal_webhook_id' => 'nullable|string',
        ]);

        $envPath = base_path('.env');
        $env = file_get_contents($envPath);

        $updates = [
            'CCAVENUE_MERCHANT_ID' => $request->ccavenue_merchant_id,
            'CCAVENUE_ACCESS_CODE' => $request->ccavenue_access_code,
            'CCAVENUE_WORKING_KEY' => $request->ccavenue_working_key,
            'CCAVENUE_MODE' => $request->ccavenue_mode,
            'RAZORPAY_KEY_ID' => $request->razorpay_key_id,
            'RAZORPAY_KEY_SECRET' => $request->razorpay_key_secret,
            'RAZORPAY_WEBHOOK_SECRET' => $request->razorpay_webhook_secret,
            'PAYPAL_CLIENT_ID' => $request->paypal_client_id,
            'PAYPAL_CLIENT_SECRET' => $request->paypal_client_secret,
            'PAYPAL_MODE' => $request->paypal_mode,
            'PAYPAL_WEBHOOK_ID' => $request->paypal_webhook_id,
        ];

        foreach ($updates as $key => $value) {
            $value = $value ?? '';
            if (preg_match("/^{$key}=.*/m", $env)) {
                $env = preg_replace("/^{$key}=.*/m", "{$key}={$value}", $env);
            } else {
                $env .= "\n{$key}={$value}";
            }
        }

        file_put_contents($envPath, $env);

        Artisan::call('config:clear');

        return redirect()->route('admin.settings.payments')
            ->with('success', 'Payment settings saved. Config cache cleared.');
    })->name('settings.payments.save');
});

// Authentication routes
Route::middleware('guest')->group(function () {
    Route::post('/login/otp/request', [OtpLoginController::class, 'requestOtp'])
        ->middleware('throttle:6,1')
        ->name('login.otp.request');
    Route::get('/login/otp/challenge', [OtpLoginController::class, 'showChallenge'])
        ->name('login.otp.challenge');
    Route::post('/login/otp/verify', [OtpLoginController::class, 'verifyOtp'])
        ->middleware('throttle:6,1')
        ->name('login.otp.verify');
    Route::post('/login/otp/resend', [OtpLoginController::class, 'resendOtp'])
        ->middleware('throttle:3,1')
        ->name('login.otp.resend');
});

Route::group(['middleware' => config('passkeys.middleware')], function () {
    $managementMiddleware = array_values(array_filter((array) config('passkeys.management_middleware', ['password.confirm'])));

    $passkeyMiddleware = function (string ...$middleware): array {
        $throttle = config('passkeys.throttle');

        return array_values(array_filter([...$middleware, $throttle]));
    };

    Route::get('/passkeys/login/options', PasskeyLoginOptionsController::class)
        ->middleware($passkeyMiddleware('guest:'.config('passkeys.guard')))
        ->name('passkey.login-options');

    Route::post('/passkeys/login', [PasskeyLoginController::class, 'store'])
        ->middleware($passkeyMiddleware('guest:'.config('passkeys.guard')))
        ->name('passkey.login');

    Route::middleware('auth:'.config('passkeys.guard'))->group(function () use ($managementMiddleware, $passkeyMiddleware) {
        Route::get('/passkeys/confirm/options', [PasskeyConfirmationController::class, 'index'])
            ->middleware($passkeyMiddleware())
            ->name('passkey.confirm-options');

        Route::post('/passkeys/confirm', [PasskeyConfirmationController::class, 'store'])
            ->middleware($passkeyMiddleware())
            ->name('passkey.confirm');

        Route::get('/user/passkeys/options', [PasskeyRegistrationController::class, 'index'])
            ->middleware($passkeyMiddleware(...$managementMiddleware))
            ->name('passkey.registration-options');

        Route::post('/user/passkeys', [PasskeyRegistrationController::class, 'store'])
            ->middleware($passkeyMiddleware(...$managementMiddleware))
            ->name('passkey.store');

        Route::delete('/user/passkeys/{passkey}', [PasskeyRegistrationController::class, 'destroy'])
            ->middleware($managementMiddleware)
            ->name('passkey.destroy');
    });
});

Auth::routes();

// Customer Account Panel
Route::middleware(['auth'])->prefix('my-account')->name('account.')->group(function () {
    Route::get('/', [AccountController::class, 'dashboard'])->name('dashboard');
    Route::get('/library', [AccountController::class, 'library'])->name('library');
    Route::get('/mental-fitness-audio', [AccountController::class, 'mentalFitnessAudio'])->name('mental-fitness-audio');
    Route::get('/daily-nudges', [AccountController::class, 'dailyNudges'])->name('daily-nudges');
    Route::get('/mental-fitness-music', [AccountController::class, 'mentalFitnessMusic'])->name('mental-fitness-music');
    Route::get('/attention-guide', [AccountController::class, 'attentionGuide'])->name('attention-guide');
    Route::get('/devices', [AccountController::class, 'devices'])->name('devices');
    Route::delete('/devices/{deviceUuid}', [AccountController::class, 'revokeDevice'])->name('devices.revoke');
    Route::get('/remote-player', [AccountController::class, 'remotePlayer'])->name('remote-player');
    Route::get('/remote-player/state', [AccountController::class, 'remotePlayerState'])->name('remote-player.state');
    Route::post('/remote-player/{deviceUuid}/command', [AccountController::class, 'sendRemotePlayerCommand'])->name('remote-player.command');
    Route::post('/daily-nudges', [AccountController::class, 'storeDailyNudge'])->name('daily-nudges.store');
    Route::put('/daily-nudges/{program}', [AccountController::class, 'updateDailyNudge'])->name('daily-nudges.update');
    Route::patch('/daily-nudges/{program}/toggle', [AccountController::class, 'toggleDailyNudge'])->name('daily-nudges.toggle');
    Route::delete('/daily-nudges/{program}', [AccountController::class, 'deleteDailyNudge'])->name('daily-nudges.delete');
    Route::post('/mental-fitness-audio/playlists', [AccountController::class, 'storeMentalFitnessPlaylist'])->name('mental-fitness-playlists.store');
    Route::put('/mental-fitness-audio/playlists/{playlist}', [AccountController::class, 'updateMentalFitnessPlaylist'])->name('mental-fitness-playlists.update');
    Route::delete('/mental-fitness-audio/playlists/{playlist}', [AccountController::class, 'deleteMentalFitnessPlaylist'])->name('mental-fitness-playlists.delete');
    Route::get('/library/audiobooks/{audiobook}/listen', [AccountController::class, 'listenAudiobook'])->name('library.audiobooks.listen');
    Route::get('/library/products/{product}/pdf', [AccountController::class, 'downloadProductPdf'])->name('library.products.pdf');
    Route::get('/library/products/{product}/read/{assetPath?}', [AccountController::class, 'readProductHtml'])
        ->where('assetPath', '.*')
        ->name('library.products.read');
    Route::get('/library/tts-products/{product}/pdf', [AccountController::class, 'downloadTtsProductPdf'])->name('library.tts-products.pdf');
    Route::get('/library/tts-products/{product}/read/{assetPath?}', [AccountController::class, 'readTtsProductHtml'])
        ->where('assetPath', '.*')
        ->name('library.tts-products.read');
    Route::get('/orders', [AccountController::class, 'orders'])->name('orders');
    Route::get('/profile', [AccountController::class, 'profile'])->name('profile');
    Route::get('/settings', [AccountController::class, 'settings'])->name('settings');
    Route::get('/equalizer', [AccountController::class, 'equalizer'])->name('equalizer');
    Route::get('/help', [AccountController::class, 'help'])->name('help');
    Route::get('/affiliate', [AccountController::class, 'affiliate'])->name('affiliate');
    Route::post('/profile', [AccountController::class, 'updateProfile'])->name('profile.update');
    Route::delete('/profile', [AccountController::class, 'deleteProfile'])->name('profile.delete');
    Route::post('/profile/student-verification', [AccountController::class, 'submitStudentVerification'])->name('profile.student-verification');
    Route::post('/affiliate', [AccountController::class, 'applyAffiliate'])->name('affiliate.apply');
    Route::post('/password', [AccountController::class, 'updatePassword'])->name('password.update');
});

// Payment Routes
Route::middleware(['auth'])->prefix('payment')->name('payment.')->group(function () {
    Route::post('/ccavenue/start', [PaymentController::class, 'ccavenueStart'])->name('ccavenue.start');
    Route::post('/razorpay/create-order', [PaymentController::class, 'razorpayCreateOrder'])->name('razorpay.create');
    Route::post('/razorpay/verify', [PaymentController::class, 'razorpayVerify'])->name('razorpay.verify');
    Route::get('/paypal/create-order', [PaymentController::class, 'paypalCreateOrder'])->name('paypal.create');
    Route::get('/paypal/success', [PaymentController::class, 'paypalSuccess'])->name('paypal.success');
    Route::get('/paypal/cancel', [PaymentController::class, 'paypalCancel'])->name('paypal.cancel');
});
Route::post('/payment/ccavenue/response', [PaymentController::class, 'ccavenueResponse'])->name('payment.ccavenue.response');
// Razorpay webhook (no auth, verified by signature)
Route::post('/webhooks/razorpay', [PaymentController::class, 'razorpayWebhook'])->name('webhooks.razorpay');

// Legal Pages
Route::get('/terms', function () {
    return view('legal.terms');
})->name('legal.terms');
Route::get('/privacy', function () {
    return view('legal.privacy');
})->name('legal.privacy');
Route::get('/refund-policy', function () {
    return view('legal.refund');
})->name('legal.refund');
Route::get('/delete-account', function () {
    return view('legal.delete-account');
})->name('legal.delete-account');
Route::post('/delete-account', function (Request $request) {
    $request->validate([
        'name' => 'required|string|max:100',
        'email' => 'required|email|max:150',
        'message' => 'nullable|string|max:2000',
        'website' => 'max:0',
        'math_answer' => ['required', 'numeric', function ($attribute, $value, $fail) {
            if ((int) $value !== (int) session('delete_account_math_ans')) {
                $fail('Incorrect answer. Please solve the math problem correctly.');
            }
            session()->forget('delete_account_math_ans');
        }],
    ], [
        'website.max' => 'Spam detected.',
        'math_answer.required' => 'Please answer the spam check question.',
    ]);

    Mail::raw(
        "Account deletion request\n\nName: {$request->name}\nEmail: {$request->email}\n\nAdditional details:\n".($request->message ?: 'None provided.'),
        function ($m) use ($request) {
            $m->to('privacy@mentalfitness.store')
                ->cc('support@mentalfitness.store')
                ->replyTo($request->email, $request->name)
                ->subject("Account Deletion Request: {$request->email}");
        }
    );

    return redirect()->route('legal.delete-account')->with('delete_account_success', true);
})->name('legal.delete-account.send');
Route::get('/contact', function () {
    session(['contact_form_started_at' => time()]);
    return view('pages.contact');
})->name('contact');
Route::post('/contact', function (Request $request) {
    $limiter = app(\Illuminate\Cache\RateLimiter::class);
    $limitKey = 'contact-form:' . sha1($request->ip());
    if ($limiter->tooManyAttempts($limitKey, 3)) {
        abort(429, 'Too many contact requests. Please try again later.');
    }
    $startedAt = (int) session('contact_form_started_at', 0);
    if (!$startedAt || time() - $startedAt < 4 || time() - $startedAt > 7200) {
        throw \Illuminate\Validation\ValidationException::withMessages([
            'message' => 'Please reload the contact page and try again.',
        ]);
    }
    $message = (string) $request->input('message', '');
    if (preg_match('~(?:telegra\.ph|telegram\.me|t\.me)/~i', $message) ||
        preg_match_all('~(?:https?://|www\.)\S+~i', $message) > 1) {
        throw \Illuminate\Validation\ValidationException::withMessages([
            'message' => 'Please remove promotional links from your message.',
        ]);
    }
    $request->validate([
        'name' => 'required|string|max:100',
        'email' => 'required|email|max:150',
        'subject' => 'required|in:Technical Support,Billing Enquiry,Product Question,Subscription,Other',
        'message' => 'required|string|min:15|max:2000',
        'website' => 'max:0',
        'math_answer' => ['required', 'numeric', function ($attribute, $value, $fail) {
            if ((int) $value !== (int) session('contact_math_ans')) {
                $fail('Incorrect answer. Please solve the math problem correctly.');
            }
            session()->forget('contact_math_ans');
        }],
    ], [
        'website.max' => 'Spam detected.',
        'math_answer.required' => 'Please answer the spam check question.',
    ]);
    $limiter->hit($limitKey, 3600);
    session()->forget(['contact_form_started_at', 'contact_math_ans']);
    Mail::raw(
        "Name: {$request->name}\nEmail: {$request->email}\nSubject: {$request->subject}\n\n{$request->message}",
        function ($m) use ($request) {
            $m->to('info@mentalfitness.store')
                ->replyTo($request->email, $request->name)
                ->subject("Contact Form: {$request->subject}");
        }
    );

    return redirect()->route('contact')->with('contact_success', true);
})->name('contact.send');
Route::get('/subscription', [SubscriptionController::class, 'index'])->name('subscription');
Route::middleware(['auth'])->group(function () {
    Route::get('/subscription/checkout', [SubscriptionController::class, 'showCheckout'])->name('subscription.checkout.show');
    Route::post('/subscription/checkout', [SubscriptionController::class, 'checkout'])->name('subscription.checkout');
    Route::post('/subscription/checkout/ccavenue/start', [SubscriptionController::class, 'startCcavenueCheckout'])->name('subscription.checkout.ccavenue.start');
    Route::post('/subscription/checkout/razorpay/create-order', [SubscriptionController::class, 'createRazorpayOrder'])->name('subscription.checkout.razorpay.create');
    Route::post('/subscription/checkout/razorpay/verify', [SubscriptionController::class, 'verifyRazorpayPayment'])->name('subscription.checkout.razorpay.verify');
    Route::get('/subscription/checkout/success', [SubscriptionController::class, 'success'])->name('subscription.success');
    Route::get('/subscription/checkout/cancel', [SubscriptionController::class, 'cancel'])->name('subscription.cancel');
});
Route::post('/subscription/checkout/ccavenue/response', [SubscriptionController::class, 'handleCcavenueResponse'])->name('subscription.checkout.ccavenue.response');

// About & Blog
Route::get('/about', function () {
    return view('pages.about');
})->name('about');
Route::get('/blog', function () {
    $posts = require resource_path('views/pages/blog/posts.php');

    return view('pages.blog.index', compact('posts'));
})->name('blog');
Route::get('/blog/{slug}', function ($slug) {
    $posts = require resource_path('views/pages/blog/posts.php');
    $post = collect($posts)->firstWhere('slug', $slug);
    if (! $post) {
        abort(404);
    }
    $related = collect($posts)->where('slug', '!=', $slug)->take(3)->values();

    return view('pages.blog.show', compact('slug', 'post', 'related'));
})->name('blog.show');

// Cart
Route::get('/cart', [CartController::class, 'index'])->name('cart');
Route::get('/cart/continue', [CartController::class, 'continueCheckout'])->name('cart.continue');
Route::post('/cart/add', [CartController::class, 'add'])->name('cart.add');
Route::post('/cart/add-multiple', [CartController::class, 'addMultiple'])->name('cart.add-multiple');
Route::post('/cart/remove', [CartController::class, 'remove'])->name('cart.remove');
Route::post('/cart/clear', [CartController::class, 'clear'])->name('cart.clear');
Route::middleware(['auth'])->group(function () {
    Route::post('/cart/checkout', [CartController::class, 'checkout'])->name('cart.checkout');
    Route::post('/cart/checkout/ccavenue/start', [CartController::class, 'startCcavenueCheckout'])->name('cart.checkout.ccavenue.start');
    Route::post('/cart/checkout/razorpay/create-order', [CartController::class, 'createRazorpayOrder'])->name('cart.checkout.razorpay.create');
    Route::post('/cart/checkout/razorpay/verify', [CartController::class, 'verifyRazorpayPayment'])->name('cart.checkout.razorpay.verify');
    Route::get('/cart/checkout/success', [CartController::class, 'checkoutSuccess'])->name('cart.checkout.success');
    Route::get('/cart/checkout/cancel', [CartController::class, 'checkoutCancel'])->name('cart.checkout.cancel');
});
Route::post('/cart/checkout/ccavenue/response', [CartController::class, 'handleCcavenueResponse'])->name('cart.checkout.ccavenue.response');

// Sitemap
Route::get('/sitemap.xml', SitemapController::class)->name('sitemap');
