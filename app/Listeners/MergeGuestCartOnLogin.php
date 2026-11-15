<?php

namespace App\Listeners;

use App\Models\Product;
use App\Services\StudentPricingService;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Log;

class MergeGuestCartOnLogin
{
    public function handle(Login $event): void
    {
        if (!request()->hasSession()) return;

        $guestCart = request()->session()->get('cart', []);
        if (!is_array($guestCart) || empty($guestCart)) return;

        // Leave the guest cart intact if persistence fails, so the shopper can retry.
        try {
            $pricing = app(StudentPricingService::class);
            foreach ($guestCart as $productId => $item) {
                $product = Product::whereKey((int) $productId)->where('is_active', true)->first();
                if (!$product) continue;
                $price = $pricing->forRegularProduct($product, $event->user);
                $event->user->cartItems()->updateOrCreate(
                    ['product_id' => $product->id],
                    ['quantity' => 1, 'price' => $price['final_usd']]
                );
            }
            request()->session()->forget('cart');
        } catch (\Throwable $e) {
            Log::error('Guest cart merge after login failed', ['user_id' => $event->user->getAuthIdentifier(), 'error' => $e->getMessage()]);
        }
    }
}
