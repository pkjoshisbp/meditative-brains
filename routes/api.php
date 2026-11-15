<?php

use App\Http\Controllers\Api\AppLogController;
use App\Http\Controllers\Api\AttentionGuideController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DailyNudgeCategoryController;
use App\Http\Controllers\Api\DailyNudgeProgramController;
use App\Http\Controllers\Api\DownloadController;
use App\Http\Controllers\Api\EntitlementController;
use App\Http\Controllers\Api\FlutterApiController;
use App\Http\Controllers\Api\LibraryController;
use App\Http\Controllers\Api\PlaybackRecoveryController;
use App\Http\Controllers\Api\MentalFitnessPlaylistController;
use App\Http\Controllers\Api\MusicLibraryController;
use App\Http\Controllers\Api\PaymentController;
use App\Http\Controllers\Api\RemotePlayerController;
use App\Http\Controllers\Api\ReferralController;
use App\Http\Controllers\Api\ContentAnnouncementController;
use App\Http\Controllers\Api\SoundscapeController;
use App\Http\Controllers\Api\SoundscapeProfileController;
use App\Http\Controllers\Api\TrialAnalyticsController;
use App\Http\Controllers\Api\TrialController;
use App\Http\Controllers\Api\TtsBackendController;
use App\Http\Controllers\Api\TtsGroupedCatalogController;
use App\Http\Controllers\Api\TtsTrackController;
use App\Http\Controllers\Api\UserCustomPresetController;
use App\Http\Controllers\Api\WhatsAppWebhookController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

// Basic auth endpoints (Sanctum token issuance)
Route::post('/login', [AuthController::class, 'login']);
Route::post('/register', [AuthController::class, 'register']);
Route::post('/otp/send', [AuthController::class, 'sendOtp']);
Route::post('/otp/verify', [AuthController::class, 'verifyOtp']);
Route::get('/webhooks/whatsapp', [WhatsAppWebhookController::class, 'verify'])
    ->name('webhooks.whatsapp.verify');
Route::post('/webhooks/whatsapp', [WhatsAppWebhookController::class, 'receive'])
    ->name('webhooks.whatsapp.receive');
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', [AuthController::class, 'user']);
    Route::put('/me', [AuthController::class, 'updateProfile']);
    Route::delete('/me', [AuthController::class, 'deleteAccount']);
    Route::post('/me/change-password', [AuthController::class, 'changePassword']);
    Route::get('/me/subscription-status', [AuthController::class, 'subscriptionStatus']);
    Route::get('/me/referral', [ReferralController::class, 'show']);
    Route::get('/content-updates', [ContentAnnouncementController::class, 'index']);
    // These must remain outside device.limit so a blocked user can remove an old device.
    Route::get('/devices', [EntitlementController::class, 'devices']);
    Route::post('/devices/register', [EntitlementController::class, 'registerDevice']);
    Route::post('/devices/heartbeat', [EntitlementController::class, 'heartbeat']);
    Route::delete('/devices/{uuid}', [EntitlementController::class, 'revokeDevice']);
});

Route::post('/logs', [AppLogController::class, 'store']);

// Music Library API Routes for Flutter
Route::prefix('music-library')->group(function () {
    // Public routes (no authentication required)
    Route::get('/', [MusicLibraryController::class, 'index']);
    Route::get('/preview/{productId}', [MusicLibraryController::class, 'preview']);

    // Protected routes (authentication required)
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/my-library', [MusicLibraryController::class, 'myLibrary']);
        Route::get('/check-access', [MusicLibraryController::class, 'checkAccess']);
        Route::get('/full-audio/{productId}', [MusicLibraryController::class, 'getFullAudio']);
    });
});

// TTS Categories API Routes for Flutter
Route::prefix('tts')->group(function () {
    // Public routes
    Route::get('/categories', [MusicLibraryController::class, 'ttsCategories']);
    Route::get('/voices', [TtsBackendController::class, 'getAvailableVoices']);
    Route::get('/category-pricing', [TtsBackendController::class, 'getCategoryPricing']);

    // Protected routes (authentication required)
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/tracks', [TtsTrackController::class, 'index']);
        Route::get('/category/{category}/messages', [TtsBackendController::class, 'getCategoryMessages']);
        Route::post('/generate-audio', [TtsBackendController::class, 'generateAudio']);
        Route::post('/search', [TtsBackendController::class, 'searchMessages']);
        Route::get('/user-stats', [TtsBackendController::class, 'getUserStats']);
        // Language + product access filtered endpoints for Flutter
        Route::get('/languages', [TtsBackendController::class, 'getAvailableLanguages']);
        Route::get('/language/{language}/products', [TtsBackendController::class, 'getProductsByLanguage']);
        Route::get('/products/{product}/detail', [TtsBackendController::class, 'getTtsProductDetail']);
        Route::get('/background-music', [TtsBackendController::class, 'listBackgroundMusic']);
        Route::get('/background-music/stream/{variant}/{file}', [TtsBackendController::class, 'streamBackgroundMusic'])->name('bg.music.stream');

        // TTS Product Management
        Route::get('/products/catalog', [TtsBackendController::class, 'getTtsProductsCatalog']);
        Route::post('/products/preview', [TtsBackendController::class, 'generatePreviewAudio']);
        Route::post('/products/bulk-preview', [TtsBackendController::class, 'generateBulkPreview']);
        Route::get('/products/user-purchases', [TtsBackendController::class, 'getUserTtsProducts']);

        // Audio Service Management
        Route::get('/audio-service/status', [TtsBackendController::class, 'getAudioServiceStatus']);
    });
});

// Payment API Routes for Flutter
Route::prefix('payment')->group(function () {
    // Public routes
    Route::get('/plans', [PaymentController::class, 'getSubscriptionPlans']);
    Route::post('/webhook', [PaymentController::class, 'webhook']); // PayPal webhook

    // Protected routes (authentication required)
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/create-product-payment', [PaymentController::class, 'createProductPayment']);
        Route::post('/create-subscription-payment', [PaymentController::class, 'createSubscriptionPayment']);
        Route::post('/handle-success', [PaymentController::class, 'handleSuccess']);
        Route::get('/history', [PaymentController::class, 'purchaseHistory']);
        Route::post('/cancel-subscription', [PaymentController::class, 'cancelSubscription']);
        Route::get('/status', [PaymentController::class, 'getPaymentStatus']);

        // TTS Product Payments
        Route::post('/create-tts-product-payment', [PaymentController::class, 'createTtsProductPayment']);
        Route::post('/handle-tts-product-success', [PaymentController::class, 'handleTtsProductSuccess']);
        Route::get('/tts-product-history', [PaymentController::class, 'getTtsProductHistory']);
    });
});

// Flutter App API Routes
Route::prefix('flutter')->name('api.flutter.')->group(function () {
    // Categories and Products
    Route::get('/categories', [FlutterApiController::class, 'getCategories'])->name('categories');
    Route::get('/categories/{categoryId}/products', [FlutterApiController::class, 'getProductsByCategory'])->name('products.by-category');
    Route::get('/products', [FlutterApiController::class, 'getAllProducts'])->name('products.all');
    Route::get('/products/search', [FlutterApiController::class, 'searchProducts'])->name('products.search');

    // Audio Streaming
    Route::get('/audio/{productId}/preview', [FlutterApiController::class, 'getAudioPreview'])->name('audio.preview');
    Route::get('/audio/{productId}/download', [FlutterApiController::class, 'getAudioDownload'])->name('audio.download');

    // TTS Generation
    Route::post('/tts/generate', [FlutterApiController::class, 'generateTTS'])->name('tts.generate');
});

// New unified catalog & entitlement endpoints
Route::middleware(['auth:sanctum', 'device.limit'])->group(function () {
    Route::get('/entitlements', [EntitlementController::class, 'summary']);
    Route::get('/library', [LibraryController::class, 'index'])->name('api.library.index');
    Route::get('/library/background-music', [LibraryController::class, 'backgroundMusic'])->name('api.library.background-music.index');
    Route::get('/library/audiobooks/{audiobook}', [LibraryController::class, 'audiobook'])->name('api.library.audiobooks.show');
    Route::post('/playback/recover', [PlaybackRecoveryController::class, 'recover'])->middleware('throttle:12,1');
    Route::get('/library/products/{product}/html-content', [LibraryController::class, 'productHtmlContent'])->name('api.library.products.html-content');
    Route::get('/library/products/{product}/html/{assetPath?}', [LibraryController::class, 'productHtmlAsset'])
        ->where('assetPath', '.*')
        ->name('api.library.products.html-asset');
    Route::get('/library/tts-products/{product}/html-content', [LibraryController::class, 'ttsHtmlContent'])->name('api.library.tts-products.html-content');
    Route::get('/library/tts-products/{product}/html/{assetPath?}', [LibraryController::class, 'ttsHtmlAsset'])
        ->where('assetPath', '.*')
        ->name('api.library.tts-products.html-asset');
    Route::post('/downloads/request', [EntitlementController::class, 'requestDownload']);
    Route::post('/downloads/complete', [EntitlementController::class, 'completeDownload']);
    Route::delete('/downloads/prune', [EntitlementController::class, 'pruneDownloads']);
});

Route::get('/tts-grouped', [TtsGroupedCatalogController::class, 'index']);

// Secure signed download route (auth + signature, 10 min expiry)
Route::middleware(['auth:sanctum', 'device.limit'])->get('/secure/download/{download}', [DownloadController::class, 'serve'])->name('secure.download');

// Trial status endpoint (after auth setup)
Route::middleware('auth:sanctum')->get('/trial/status', [TrialController::class, 'status']);
Route::middleware(['auth:sanctum', 'role:trial,admin'])->get('/trial/analytics', [TrialAnalyticsController::class, 'summary']);

// Attention Guide sync (authenticated; returns active server-defined guides)
Route::middleware('auth:sanctum')->get('/attention-guides', [AttentionGuideController::class, 'index']);

// Category-first Daily Nudges catalog and user-defined day programs.
Route::middleware(['auth:sanctum', 'device.limit'])->prefix('daily-nudges')->name('api.daily-nudges.')->group(function () {
    Route::get('/categories', [DailyNudgeCategoryController::class, 'index'])->name('categories.index');
    Route::get('/ready-programs', [MentalFitnessPlaylistController::class, 'readyMade'])->name('ready-programs.index');
    Route::get('/programs', [DailyNudgeProgramController::class, 'index'])->name('programs.index');
    Route::post('/programs', [DailyNudgeProgramController::class, 'store'])->name('programs.store');
    Route::get('/programs/{program}', [DailyNudgeProgramController::class, 'show'])->name('programs.show');
    Route::match(['put', 'patch'], '/programs/{program}', [DailyNudgeProgramController::class, 'update'])->name('programs.update');
    Route::delete('/programs/{program}', [DailyNudgeProgramController::class, 'destroy'])->name('programs.destroy');
});

// Synced Mental Fitness playlists keep playback settings independent from the
// device's default Mental Fitness configuration.
Route::middleware(['auth:sanctum', 'device.limit'])->prefix('mental-fitness/playlists')->name('api.mental-fitness.playlists.')->group(function () {
    Route::get('/', [MentalFitnessPlaylistController::class, 'index'])->name('index');
    Route::post('/', [MentalFitnessPlaylistController::class, 'store'])->name('store');
    Route::get('/{playlist}', [MentalFitnessPlaylistController::class, 'show'])->name('show');
    Route::match(['put', 'patch'], '/{playlist}', [MentalFitnessPlaylistController::class, 'update'])->name('update');
    Route::delete('/{playlist}', [MentalFitnessPlaylistController::class, 'destroy'])->name('destroy');
});

// Soundscape presets/profiles and downloadable layer assets for local Flutter mixing.
Route::middleware('auth:sanctum')->prefix('soundscapes')->name('api.soundscapes.')->group(function () {
    Route::get('/catalog', [SoundscapeController::class, 'catalog'])->name('catalog');
    Route::get('/profiles', [SoundscapeProfileController::class, 'index'])->name('profiles.index');
    Route::post('/profiles', [SoundscapeProfileController::class, 'store'])->name('profiles.store');
    Route::get('/profiles/{profile}', [SoundscapeProfileController::class, 'show'])->name('profiles.show');
    Route::match(['put', 'patch'], '/profiles/{profile}', [SoundscapeProfileController::class, 'update'])->name('profiles.update');
    Route::delete('/profiles/{profile}', [SoundscapeProfileController::class, 'destroy'])->name('profiles.destroy');
});

// User custom soundscape presets (for advanced editors).
Route::middleware('auth:sanctum')->prefix('custom-presets')->name('api.custom-presets.')->group(function () {
    Route::get('/', [UserCustomPresetController::class, 'index'])->name('index');
    Route::post('/', [UserCustomPresetController::class, 'store'])->name('store');
    Route::get('/{preset}', [UserCustomPresetController::class, 'show'])->name('show');
    Route::match(['put', 'patch'], '/{preset}', [UserCustomPresetController::class, 'update'])->name('update');
    Route::delete('/{preset}', [UserCustomPresetController::class, 'destroy'])->name('destroy');
    Route::post('/{preset}/make-default', [UserCustomPresetController::class, 'makeDefault'])->name('make-default');
    Route::post('/{preset}/record-usage', [UserCustomPresetController::class, 'recordUsage'])->name('record-usage');
});

// Remote Player relays commands only; audio continues playing on the target device.
Route::middleware(['auth:sanctum', 'throttle:120,1'])->prefix('remote-player')->name('api.remote-player.')->group(function () {
    Route::get('/devices', [RemotePlayerController::class, 'index'])->name('devices.index');
    Route::post('/devices', [RemotePlayerController::class, 'register'])->name('devices.register');
    Route::post('/devices/{deviceUuid}/heartbeat', [RemotePlayerController::class, 'heartbeat'])->name('devices.heartbeat');
    Route::put('/devices/{deviceUuid}/state', [RemotePlayerController::class, 'updateState'])->name('devices.state');
    Route::get('/devices/{deviceUuid}/commands', [RemotePlayerController::class, 'pendingCommands'])->name('commands.pending');
    Route::post('/devices/{deviceUuid}/commands', [RemotePlayerController::class, 'sendCommand'])->name('commands.send');
    Route::post('/commands/{command}/acknowledge', [RemotePlayerController::class, 'acknowledge'])->name('commands.acknowledge');
    Route::delete('/devices/{deviceUuid}', [RemotePlayerController::class, 'destroy'])->name('devices.destroy');
});

Route::middleware('signed')
    ->get('/soundscapes/layers/{track}/download', [SoundscapeController::class, 'download'])
    ->name('api.soundscapes.layers.download');
