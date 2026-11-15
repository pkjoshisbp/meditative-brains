<?php

namespace App\Http\Controllers;

use App\Helpers\CurrencyHelper;
use App\Models\Order;
use Illuminate\Http\Request;
use App\Models\Product;
use App\Services\AccessControlService;
use App\Services\AffiliateService;
use App\Services\CcAvenueService;
use App\Services\StudentPricingService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class CartController extends Controller
{
    public function __construct(
        private StudentPricingService $studentPricing,
        private AccessControlService $accessControlService,
        private AffiliateService $affiliateService,
        private CcAvenueService $ccAvenueService,
    )
    {
    }

    public function index()
    {
        $cartItems = $this->getCartItems();
        $currency = $this->checkoutCurrency();

        $total = $cartItems->sum(function ($item) use ($currency) {
            $unitPrice = $this->resolveItemPriceForCurrency($item, $currency);

            return $unitPrice * ($item->quantity ?? 1);
        });

        return view('cart', compact('cartItems', 'total'));
    }

    public function continueCheckout(Request $request)
    {
        // The customer has explicitly entered the checkout funnel, even if
        // authentication is required before initiating payment.
        try {
            app(\App\Services\MarketingTracker::class)->record('InitiateCheckout', [
                'checkout_step' => 'authentication',
            ], null, null, $request->user());
        } catch (\Throwable $e) {
            Log::warning('Checkout analytics failed', ['error' => $e->getMessage()]);
        }

        if (auth()->check()) return redirect()->route('cart');
        $request->session()->put('url.intended', route('cart'));
        return redirect()->route('login');
    }

    public function add(Request $request)
    {
        $request->validate(['product_id' => 'required|integer|exists:products,id']);

        $product = Product::findOrFail($request->product_id);
        abort_unless($product->canBePurchased(), 422, 'This product is not available for purchase yet.');
        $conflict = $this->findBundleOverlap([$product->id]);
        if ($conflict) {
            return back()->with('error', $conflict);
        }
        $pricing = $this->studentPricing->forRegularProduct($product, auth()->user());

        if (auth()->check()) {
            auth()->user()->cartItems()->updateOrCreate(
                ['product_id' => $product->id],
                ['quantity' => 1, 'price' => $pricing['final_usd']]
            );
            $count = auth()->user()->cartItems()->count();
        } else {
            $cart = session()->get('cart', []);
            $cart[$product->id] = [
                'name'     => $product->name,
                'price'    => $pricing['final_usd'],
                'quantity' => 1,
            ];
            session()->put('cart', $cart);
            $count = count($cart);
        }

        // Track successful additions regardless of whether the caller uses a form or JSON.
        try {
            app(\App\Services\MarketingTracker::class)->record('AddToCart', [
                'content_name' => $product->name,
                'content_ids' => [(string) $product->id],
                'content_type' => 'product',
            ], null, null, $request->user());
        } catch (\Throwable $e) {
            Log::warning('AddToCart analytics failed', ['error' => $e->getMessage()]);
        }

        if (! $request->expectsJson() && ! $request->ajax()) {
            return redirect()->route('cart')->with('message', '"'.$product->name.'" added to cart!');
        }

        return response()->json([
            'success' => true,
            'message' => "\"{$product->name}\" added to cart!",
            'cart_count' => $count,
            'student_pricing' => $pricing['student_applied'],
        ]);
    }

    public function addMultiple(Request $request)
    {
        $data = $request->validate(['product_ids' => 'required|array|min:1|max:80', 'product_ids.*' => 'required|integer|distinct|exists:products,id']);
        $products = Product::whereIn('id', $data['product_ids'])->get();
        foreach ($products as $product) {
            abort_unless($product->canBePurchased(), 422, 'A selected product is unavailable.');
        }
        $conflict = $this->findBundleOverlap($products->pluck('id')->all());
        if ($conflict) {
            return back()->with('error', $conflict);
        }
        foreach ($products as $product) {
            $pricing = $this->studentPricing->forRegularProduct($product, auth()->user());
            if (auth()->check()) {
                auth()->user()->cartItems()->updateOrCreate(
                    ['product_id' => $product->id],
                    ['quantity' => 1, 'price' => $pricing['final_usd']]
                );
            } else {
                $cart = session()->get('cart', []);
                $cart[$product->id] = ['name' => $product->name, 'price' => $pricing['final_usd'], 'quantity' => 1];
                session()->put('cart', $cart);
            }
            try {
                app(\App\Services\MarketingTracker::class)->record('AddToCart', [
                    'content_name' => $product->name, 'content_ids' => [(string)$product->id], 'content_type' => 'product',
                ], null, null, $request->user());
            } catch (\Throwable $e) {
                Log::warning('Quick buy tracking failed', ['error' => $e->getMessage()]);
            }
        }
        return redirect()->route('cart')->with('message', $products->count().' items added to cart.');
    }

    /**
     * Stop a bundle and any of its included products appearing together,
     * whether the clash is within a batch or against an existing cart.
     */
    private function findBundleOverlap(array $incomingIds): ?string
    {
        $existingIds = auth()->check()
            ? auth()->user()->cartItems()->pluck('product_id')->all()
            : array_keys(session()->get('cart', []));
        $allIds = array_values(array_unique(array_map('intval', array_merge($incomingIds, $existingIds))));
        if (count($allIds) < 2) return null;

        $bundles = Product::whereIn('id', $allIds)->where('is_bundle', true)
            ->with('bundleItems:id')->get();
        foreach ($bundles as $bundle) {
            $includedIds = $bundle->bundleItems->pluck('id')->map(fn($id) => (int)$id)->all();
            if (array_intersect($includedIds, $allIds)) {
                return 'This cart includes a collection bundle and an audiobook already included in that collection. Remove one of them before adding.';
            }
        }
        return null;
    }

    public function remove(Request $request)
    {
        $request->validate(['product_id' => 'required|integer']);

        if (auth()->check()) {
            auth()->user()->cartItems()->where('product_id', $request->product_id)->delete();
        } else {
            $cart = session()->get('cart', []);
            unset($cart[$request->product_id]);
            session()->put('cart', $cart);
        }

        return redirect()->route('cart')->with('message', 'Item removed from cart.');
    }

    public function clear()
    {
        if (auth()->check()) {
            auth()->user()->cartItems()->delete();
        } else {
            session()->forget('cart');
        }

        return redirect()->route('cart')->with('message', 'Cart cleared.');
    }

    public function checkout(Request $request)
    {
        $user = $request->user();
        if (! $user) {
            return redirect()->route('login');
        }

        $cartItems = $this->getCartItems();
        if ($cartItems->isEmpty()) {
            return redirect()->route('cart')->with('error', 'Your cart is empty.');
        }

        if ($this->usesRazorpayCheckout()) {
            return redirect()->route('cart')->with('error', 'Use the Razorpay checkout button for India / INR orders.');
        }

        $orderItems = $this->buildOrderItems($cartItems, 'USD');

        $total = round(collect($orderItems)->sum('total'), 2);
        $affiliateData = $this->affiliateService->attributionData($total, $user);

        try {
            $paypalOrder = $this->createPayPalOrder($orderItems, $total);
            $approvalUrl = collect($paypalOrder['links'] ?? [])->firstWhere('rel', 'approve')['href'] ?? null;

            if (! $approvalUrl) {
                throw new \RuntimeException('PayPal approval URL missing.');
            }

            Order::create([
                'user_id' => $user->id,
                'affiliate_profile_id' => $affiliateData['affiliate_profile_id'] ?? null,
                'affiliate_click_id' => $affiliateData['affiliate_click_id'] ?? null,
                'affiliate_referral_code' => $affiliateData['affiliate_referral_code'] ?? null,
                'affiliate_commission_rate' => $affiliateData['affiliate_commission_rate'] ?? null,
                'affiliate_commission_amount' => $affiliateData['affiliate_commission_amount'] ?? null,
                'subtotal' => $total,
                'tax_amount' => 0,
                'total_amount' => $total,
                'status' => 'pending',
                'payment_method' => 'paypal',
                'payment_status' => 'pending',
                'payment_transaction_id' => $paypalOrder['id'],
                'order_items' => $orderItems,
                'notes' => 'Cart checkout',
            ]);

            return redirect()->away($approvalUrl);
        } catch (\Throwable $e) {
            Log::error('Cart PayPal checkout failed', [
                'user_id' => $user->id,
                'error' => $e->getMessage(),
            ]);

            return redirect()->route('cart')->with('error', 'Unable to start checkout right now.');
        }
    }

    public function createRazorpayOrder(Request $request)
    {
        if (! $this->usesRazorpayCheckout()) {
            return response()->json(['message' => 'Razorpay checkout is available only for India / INR orders.'], 422);
        }

        $user = $request->user();
        if (! $user) {
            return response()->json(['message' => 'Authentication required.'], 401);
        }

        $cartItems = $this->getCartItems();
        if ($cartItems->isEmpty()) {
            return response()->json(['message' => 'Your cart is empty.'], 422);
        }

        $orderItems = $this->buildOrderItems($cartItems, 'INR');
        $total = round(collect($orderItems)->sum('total'), 2);
        $affiliateData = $this->affiliateService->attributionData($total, $user);

        try {
            $api = new \Razorpay\Api\Api(
                config('razorpay.key_id'),
                config('razorpay.key_secret')
            );

            $razorpayOrder = $api->order->create([
                'amount' => (int) round($total * 100),
                'currency' => 'INR',
                'receipt' => 'cart_' . $user->id . '_' . now()->timestamp,
                'payment_capture' => 1,
                'notes' => [
                    'user_id' => (string) $user->id,
                    'cart_items' => (string) count($orderItems),
                ],
            ]);

            $order = Order::create([
                'user_id' => $user->id,
                'affiliate_profile_id' => $affiliateData['affiliate_profile_id'] ?? null,
                'affiliate_click_id' => $affiliateData['affiliate_click_id'] ?? null,
                'affiliate_referral_code' => $affiliateData['affiliate_referral_code'] ?? null,
                'affiliate_commission_rate' => $affiliateData['affiliate_commission_rate'] ?? null,
                'affiliate_commission_amount' => $affiliateData['affiliate_commission_amount'] ?? null,
                'subtotal' => $total,
                'tax_amount' => 0,
                'total_amount' => $total,
                'status' => 'pending',
                'payment_method' => 'razorpay',
                'payment_status' => 'pending',
                'payment_transaction_id' => $razorpayOrder->id,
                'order_items' => $orderItems,
                'notes' => 'Cart checkout',
            ]);

            return response()->json([
                'order_id' => $razorpayOrder->id,
                'amount' => $razorpayOrder->amount,
                'currency' => $razorpayOrder->currency,
                'key_id' => config('razorpay.key_id'),
                'order_reference' => $order->id,
            ]);
        } catch (\Throwable $e) {
            Log::error('Cart Razorpay checkout failed', [
                'user_id' => $user->id,
                'error' => $e->getMessage(),
            ]);

            return response()->json(['message' => 'Unable to start Razorpay checkout right now.'], 500);
        }
    }

    public function startCcavenueCheckout(Request $request)
    {
        if (! $this->usesRazorpayCheckout()) {
            return redirect()->route('cart')->with('error', 'CCAvenue checkout is available only for India / INR orders.');
        }

        $user = $request->user();
        if (! $user) {
            return redirect()->route('login');
        }

        $cartItems = $this->getCartItems();
        if ($cartItems->isEmpty()) {
            return redirect()->route('cart')->with('error', 'Your cart is empty.');
        }

        $orderItems = $this->buildOrderItems($cartItems, 'INR');
        $total = round(collect($orderItems)->sum('total'), 2);
        $affiliateData = $this->affiliateService->attributionData($total, $user);
        $orderId = 'cart_' . $user->id . '_' . Str::upper(Str::random(10));

        $order = Order::create([
            'user_id' => $user->id,
            'affiliate_profile_id' => $affiliateData['affiliate_profile_id'] ?? null,
            'affiliate_click_id' => $affiliateData['affiliate_click_id'] ?? null,
            'affiliate_referral_code' => $affiliateData['affiliate_referral_code'] ?? null,
            'affiliate_commission_rate' => $affiliateData['affiliate_commission_rate'] ?? null,
            'affiliate_commission_amount' => $affiliateData['affiliate_commission_amount'] ?? null,
            'subtotal' => $total,
            'tax_amount' => 0,
            'total_amount' => $total,
            'status' => 'pending',
            'payment_method' => 'ccavenue',
            'payment_status' => 'pending',
            'payment_transaction_id' => $orderId,
            'order_items' => $orderItems,
            'notes' => 'Cart checkout via CCAvenue',
        ]);

        try {
            $checkout = $this->ccAvenueService->buildCheckoutPayload([
                'merchant_id' => $this->ccAvenueService->merchantId(),
                'order_id' => $orderId,
                'currency' => 'INR',
                'amount' => $this->ccAvenueService->formatAmount($total),
                'redirect_url' => route('cart.checkout.ccavenue.response'),
                'cancel_url' => route('cart.checkout.ccavenue.response'),
                'language' => 'EN',
                'billing_name' => $user->name,
                'billing_email' => $user->email,
                'billing_tel' => $user->mobile,
                'merchant_param1' => 'cart',
                'merchant_param2' => (string) $user->id,
                'merchant_param3' => (string) $order->id,
            ]);
        } catch (\Throwable $e) {
            Log::error('Cart CCAvenue checkout failed', [
                'user_id' => $user->id,
                'order_id' => $orderId,
                'error' => $e->getMessage(),
            ]);

            $order->delete();

            return redirect()->route('cart')->with('error', 'Unable to start checkout right now.');
        }

        return view('payments.ccavenue-redirect', [
            'gatewayUrl' => $checkout['gateway_url'],
            'encRequest' => $checkout['enc_request'],
            'accessCode' => $checkout['access_code'],
        ]);
    }

    public function handleCcavenueResponse(Request $request)
    {
        $response = $this->ccAvenueService->decryptResponse($request->input('encResp'));
        $orderId = (string) ($response['order_id'] ?? '');
        $userId = (int) ($response['merchant_param2'] ?? 0);

        if ($userId > 0) {
            Auth::loginUsingId($userId);
            $request->session()->regenerate();
        }

        $order = Order::where('payment_method', 'ccavenue')
            ->where('payment_transaction_id', $orderId)
            ->latest()
            ->first();

        if (! $order) {
            return redirect()->route('cart')->with('error', 'Unable to find the pending cart order.');
        }

        $status = strtoupper((string) ($response['order_status'] ?? 'FAILED'));

        if ($status !== 'SUCCESS') {
            $order->update([
                'payment_status' => strtolower($status),
                'billing_details' => array_merge($order->billing_details ?? [], [
                    'ccavenue' => $response,
                ]),
            ]);

            return redirect()->route('cart')->with('error', 'Payment was not completed.');
        }

        if ($order->status === 'completed') {
            return redirect()->route('account.library')->with('success', 'Your purchase is already available in your library.');
        }

        try {
            DB::transaction(function () use ($order, $response) {
                $order->update([
                    'status' => 'completed',
                    'payment_status' => 'completed',
                    'completed_at' => now(),
                    'billing_details' => array_merge($order->billing_details ?? [], [
                        'ccavenue' => $response,
                    ]),
                ]);

                $user = $order->user;

                foreach ($this->normaliseOrderItems($order->order_items) as $item) {
                    if (empty($item['product_id']) || ! $user) {
                        continue;
                    }

                    if (! $user->hasMusicProductAccess((int) $item['product_id'])) {
                        $this->accessControlService->grantMusicProductAccess(
                            $user,
                            (int) $item['product_id'],
                            'single_purchase',
                            null,
                            (string) $order->id
                        );
                    }
                }

                if ($user) {
                    $user->cartItems()->delete();
                }

                session()->forget('cart');
                $this->affiliateService->recordOrderConversion($order, 'INR');
            });
        } catch (\Throwable $e) {
            Log::error('Cart CCAvenue verification failed', [
                'order_id' => $orderId,
                'error' => $e->getMessage(),
            ]);

            return redirect()->route('cart')->with('error', 'Unable to complete your cart payment.');
        }

        return redirect()->route('account.library')->with('success', 'Payment successful. Your cart items are now available in your library.');
    }

    public function verifyRazorpayPayment(Request $request)
    {
        if (! $this->usesRazorpayCheckout()) {
            return response()->json(['success' => false, 'message' => 'Razorpay checkout is available only for India / INR orders.'], 422);
        }

        $request->validate([
            'razorpay_order_id' => 'required|string',
            'razorpay_payment_id' => 'required|string',
            'razorpay_signature' => 'required|string',
        ]);

        $expectedSignature = hash_hmac(
            'sha256',
            $request->string('razorpay_order_id')->toString() . '|' . $request->string('razorpay_payment_id')->toString(),
            (string) config('razorpay.key_secret')
        );

        if (! hash_equals($expectedSignature, $request->string('razorpay_signature')->toString())) {
            return response()->json(['success' => false, 'message' => 'Payment verification failed.'], 422);
        }

        $user = $request->user();
        if (! $user) {
            return response()->json(['success' => false, 'message' => 'Authentication required.'], 401);
        }

        $order = Order::where('user_id', $user->id)
            ->where('payment_method', 'razorpay')
            ->where('payment_transaction_id', $request->string('razorpay_order_id')->toString())
            ->latest()
            ->first();

        if (! $order) {
            return response()->json(['success' => false, 'message' => 'Unable to find the pending cart order.'], 404);
        }

        if ($order->status === 'completed') {
            return response()->json([
                'success' => true,
                'redirect' => route('account.library'),
            ]);
        }

        try {
            DB::transaction(function () use ($order, $request, $user) {
                $order->update([
                    'status' => 'completed',
                    'payment_status' => 'completed',
                    'completed_at' => now(),
                    'billing_details' => array_merge($order->billing_details ?? [], [
                        'razorpay_order_id' => $request->string('razorpay_order_id')->toString(),
                        'razorpay_payment_id' => $request->string('razorpay_payment_id')->toString(),
                    ]),
                ]);

                foreach ($this->normaliseOrderItems($order->order_items) as $item) {
                    if (empty($item['product_id'])) {
                        continue;
                    }

                    if (! $user->hasMusicProductAccess((int) $item['product_id'])) {
                        $this->accessControlService->grantMusicProductAccess(
                            $user,
                            (int) $item['product_id'],
                            'single_purchase',
                            null,
                            (string) $order->id
                        );
                    }
                }

                $user->cartItems()->delete();
                session()->forget('cart');
                $this->affiliateService->recordOrderConversion($order, 'INR');
            });

            return response()->json([
                'success' => true,
                'redirect' => route('account.library'),
                'message' => 'Payment successful. Your cart items are now available in your library.',
            ]);
        } catch (\Throwable $e) {
            Log::error('Cart Razorpay verification failed', [
                'user_id' => $user->id,
                'razorpay_order_id' => $request->string('razorpay_order_id')->toString(),
                'error' => $e->getMessage(),
            ]);

            return response()->json(['success' => false, 'message' => 'Unable to complete your cart payment.'], 500);
        }
    }

    public function checkoutSuccess(Request $request)
    {
        $token = (string) $request->query('token', '');
        $user = $request->user();

        if ($token === '' || ! $user) {
            return redirect()->route('cart')->with('error', 'Payment verification failed.');
        }

        $order = Order::where('user_id', $user->id)
            ->where('payment_method', 'paypal')
            ->where('payment_transaction_id', $token)
            ->latest()
            ->first();

        if (! $order) {
            return redirect()->route('cart')->with('error', 'Unable to find the pending cart order.');
        }

        if ($order->status === 'completed') {
            return redirect()->route('account.library')->with('success', 'Your purchase is already available in your library.');
        }

        try {
            $capture = $this->capturePayPalOrder($token);
            $captureStatus = strtoupper((string) ($capture['status'] ?? ''));

            if ($captureStatus !== 'COMPLETED') {
                throw new \RuntimeException('PayPal order capture did not complete.');
            }

            DB::transaction(function () use ($order, $user) {
                $order->update([
                    'status' => 'completed',
                    'payment_status' => 'completed',
                    'completed_at' => now(),
                ]);

                foreach ($this->normaliseOrderItems($order->order_items) as $item) {
                    if (empty($item['product_id'])) {
                        continue;
                    }

                    if (! $user->hasMusicProductAccess((int) $item['product_id'])) {
                        $this->accessControlService->grantMusicProductAccess(
                            $user,
                            (int) $item['product_id'],
                            'single_purchase',
                            null,
                            (string) $order->id
                        );
                    }
                }

                $user->cartItems()->delete();
                session()->forget('cart');
                $this->affiliateService->recordOrderConversion($order, 'USD');
            });

            return redirect()->route('account.library')->with('success', 'Payment successful. Your cart items are now available in your library.');
        } catch (\Throwable $e) {
            Log::error('Cart PayPal capture failed', [
                'user_id' => $user->id,
                'token' => $token,
                'error' => $e->getMessage(),
            ]);

            return redirect()->route('cart')->with('error', 'Payment verification failed.');
        }
    }

    public function checkoutCancel(Request $request)
    {
        $token = (string) $request->query('token', '');

        if ($token !== '' && $request->user()) {
            Order::where('user_id', $request->user()->id)
                ->where('payment_method', 'paypal')
                ->where('payment_transaction_id', $token)
                ->where('status', 'pending')
                ->update([
                    'status' => 'cancelled',
                    'payment_status' => 'cancelled',
                ]);
        }

        return redirect()->route('cart')->with('message', 'Checkout was cancelled.');
    }

    private function getCartItems(): Collection
    {
        if (auth()->check()) {
            return auth()->user()->cartItems()->with('product.category')->get()->map(function ($item) {
                return $this->hydrateCartItemPrices($item);
            })->filter(fn ($item) => $item->product && $item->product->canBePurchased())->values();
        }

        $sessionCart = session()->get('cart', []);

        return collect($sessionCart)->map(function ($item, $id) {
            $product = Product::with('category')->find($id);
            $pricing = $product ? $this->studentPricing->forRegularProduct($product, auth()->user()) : null;

            return $product && $product->canBePurchased() ? $this->hydrateCartItemPrices((object) [
                'product' => $product,
                'product_id' => $id,
                'quantity' => $item['quantity'] ?? 1,
                'price' => $pricing['final_usd'] ?? $item['price'] ?? $product->getCurrentPrice(),
            ]) : null;
        })->filter()->values();
    }

    private function createPayPalOrder(array $orderItems, float $total): array
    {
        $response = Http::withBasicAuth(
            config('paypal.client_id'),
            config('paypal.client_secret')
        )->asForm()->post($this->paypalBaseUrl() . '/v1/oauth2/token', [
            'grant_type' => 'client_credentials',
        ]);

        if (! $response->successful()) {
            throw new \RuntimeException('Unable to fetch PayPal access token.');
        }

        $accessToken = $response->json('access_token');

        $purchaseItems = collect($orderItems)->map(function ($item) {
            return [
                'name' => $item['product_name'],
                'quantity' => (string) $item['quantity'],
                'unit_amount' => [
                    'currency_code' => 'USD',
                    'value' => number_format((float) $item['price'], 2, '.', ''),
                ],
            ];
        })->all();

        $payload = [
            'intent' => 'CAPTURE',
            'purchase_units' => [[
                'reference_id' => 'cart_' . Auth::id(),
                'description' => 'Mental Fitness Store cart purchase',
                'amount' => [
                    'currency_code' => 'USD',
                    'value' => number_format($total, 2, '.', ''),
                    'breakdown' => [
                        'item_total' => [
                            'currency_code' => 'USD',
                            'value' => number_format($total, 2, '.', ''),
                        ],
                    ],
                ],
                'items' => $purchaseItems,
            ]],
            'application_context' => [
                'return_url' => route('cart.checkout.success'),
                'cancel_url' => route('cart.checkout.cancel'),
                'brand_name' => config('app.name'),
                'user_action' => 'PAY_NOW',
            ],
        ];

        $orderResponse = Http::withToken($accessToken)
            ->withHeaders(['Prefer' => 'return=representation'])
            ->post($this->paypalBaseUrl() . '/v2/checkout/orders', $payload);

        if (! $orderResponse->successful()) {
            throw new \RuntimeException('Unable to create PayPal order.');
        }

        return $orderResponse->json();
    }

    private function capturePayPalOrder(string $paypalOrderId): array
    {
        $response = Http::withBasicAuth(
            config('paypal.client_id'),
            config('paypal.client_secret')
        )->asForm()->post($this->paypalBaseUrl() . '/v1/oauth2/token', [
            'grant_type' => 'client_credentials',
        ]);

        if (! $response->successful()) {
            throw new \RuntimeException('Unable to fetch PayPal access token.');
        }

        $captureResponse = Http::withToken($response->json('access_token'))
            ->withHeaders(['Prefer' => 'return=representation'])
            ->post($this->paypalBaseUrl() . '/v2/checkout/orders/' . $paypalOrderId . '/capture');

        if (! $captureResponse->successful()) {
            throw new \RuntimeException('Unable to capture PayPal order.');
        }

        return $captureResponse->json();
    }

    private function paypalBaseUrl(): string
    {
        return config('paypal.api_url.' . config('paypal.mode', 'sandbox'));
    }

    private function normaliseOrderItems(mixed $orderItems): array
    {
        if (is_array($orderItems)) {
            return $orderItems;
        }

        if (is_string($orderItems) && $orderItems !== '') {
            $decoded = json_decode($orderItems, true);
            return is_array($decoded) ? $decoded : [];
        }

        return [];
    }

    private function usesRazorpayCheckout(): bool
    {
        return session('user_currency') === 'INR' || session('payment_gateway') === 'razorpay';
    }

    private function checkoutCurrency(): string
    {
        return $this->usesRazorpayCheckout() ? 'INR' : 'USD';
    }

    private function buildOrderItems(Collection $cartItems, string $currency): array
    {
        return $cartItems->map(function ($item) use ($currency) {
            abort_unless($item->product && $item->product->canBePurchased(), 422, 'An item is no longer available for purchase.');
            $snapshot = app(\App\Services\ProductBundleService::class)->snapshot($item->product);
            $quantity = max(1, (int) ($item->quantity ?? 1));
            $unitPrice = $this->resolveItemPriceForCurrency($item, $currency);

            return [
                'product_id' => $item->product_id,
                'product_name' => $item->product->name ?? 'Product',
                'quantity' => $quantity,
                'price' => $unitPrice,
                'total' => round($unitPrice * $quantity, 2),
            ] + $snapshot;
        })->values()->all();
    }

    private function resolveItemPriceForCurrency(mixed $item, string $currency): float
    {
        return $currency === 'INR'
            ? (float) ($item->price_inr ?? (($item->price ?? 0) * CurrencyHelper::USD_TO_INR))
            : (float) ($item->price_usd ?? $item->price ?? 0);
    }

    private function hydrateCartItemPrices(mixed $item): mixed
    {
        $product = $item->product ?? null;
        $pricing = $product
            ? $this->studentPricing->forRegularProduct($product, auth()->user())
            : null;

        $item->price_usd = $pricing['final_usd'] ?? (float) ($item->price ?? 0);
        $item->price_inr = $pricing['final_inr'] ?? ($item->price_usd * CurrencyHelper::USD_TO_INR);
        $item->price = $item->price_usd;

        return $item;
    }
}
