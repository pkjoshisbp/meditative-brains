<?php

namespace App\Providers;

use App\Actions\GeneratePlatformRegistrationOptions;
use App\Actions\GeneratePreferredVerificationOptions;
use App\Models\Order;
use App\Models\TtsProductPurchase;
use App\Models\User;
use App\Services\MarketingTracker;
use Illuminate\Support\ServiceProvider;
use Laravel\Passkeys\Actions\GenerateRegistrationOptions;
use Laravel\Passkeys\Actions\GenerateVerificationOptions;
use Laravel\Passkeys\Passkeys;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        Passkeys::ignoreRoutes();

        $this->app->bind(GenerateRegistrationOptions::class, GeneratePlatformRegistrationOptions::class);
        $this->app->bind(GenerateVerificationOptions::class, GeneratePreferredVerificationOptions::class);
    }

    public function boot(): void
    {
        User::created(function (User $user) {
            app(MarketingTracker::class)->record(
                'CompleteRegistration', [], null, null, $user, 'user', $user->id
            );
        });

        Order::saved(function (Order $order) {
            $completed = $order->status === 'completed' || $order->payment_status === 'paid';
            if ($completed && ($order->wasRecentlyCreated || $order->wasChanged(['status', 'payment_status']))) {
                app(MarketingTracker::class)->record(
                    'Purchase',
                    ['content_name' => 'Store order', 'content_ids' => [$order->order_number], 'content_type' => 'product'],
                    (float) $order->total_amount,
                    'INR',
                    $order->user,
                    'order',
                    $order->id
                );
            }
        });

        TtsProductPurchase::saved(function (TtsProductPurchase $purchase) {
            if (! $purchase->order_id && $purchase->status === 'completed'
                && ($purchase->wasRecentlyCreated || $purchase->wasChanged('status'))) {
                app(MarketingTracker::class)->record(
                    'Purchase',
                    ['content_name' => optional($purchase->product)->name ?: 'Digital product', 'content_ids' => [$purchase->tts_audio_product_id], 'content_type' => 'product'],
                    (float) $purchase->amount,
                    $purchase->currency ?: 'INR',
                    $purchase->user,
                    'tts_purchase',
                    $purchase->id
                );
            }
        });
    }
}
