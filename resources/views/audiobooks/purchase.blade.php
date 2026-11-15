@php
 $ready=$product->canBePurchased();
 $owned=auth()->check() && ($product->is_bundle
    ? ($product->bundleItems->isNotEmpty() && $product->bundleItems->every(fn($b)=>auth()->user()->hasPurchased($b->id)))
    : auth()->user()->hasPurchased($product->id));
 $pricing=$ready ? app(\App\Services\StudentPricingService::class)->forRegularProduct($product,auth()->user()) : null;
 $inr=session('user_currency')==='INR';
 $price=$pricing ? ($inr?$pricing['final_inr']:$pricing['final_usd']) : null;
 $regular=$pricing ? ($inr?$pricing['base_inr']:$pricing['base_usd']) : null;
@endphp
@if($owned)
 <a class="btn btn-outline-success" href="{{ route('account.library') }}">In your library</a>
@elseif($ready)
 <div class="mb-2"><strong class="fs-4">{{ $inr?'₹':'$' }}{{ number_format($price,$inr ? 0 : 2) }}</strong>
 @if($regular>$price)<del class="text-muted ms-2">{{ $inr?'₹':'$' }}{{ number_format($regular,$inr ? 0 : 2) }}</del>@endif</div>
 @if($product->is_bundle)
  @php
   $sum=$product->bundleItems->sum(function($book)use($inr){$p=app(\App\Services\StudentPricingService::class)->forRegularProduct($book,auth()->user());return $inr?$p['final_inr']:$p['final_usd'];});
   $alreadyOwned=auth()->check()?$product->bundleItems->filter(fn($b)=>auth()->user()->hasPurchased($b->id))->count():0;
  @endphp
  @if($sum>$price)<p class="small">Save {{ $inr?'₹':'$' }}{{ number_format($sum-$price,$inr ? 0 : 2) }} compared with buying the included titles separately.</p>@endif
  @if($alreadyOwned)<p class="small">{{ $alreadyOwned }} included {{ Str::plural('book',$alreadyOwned) }} already in your library. The bundle has a fixed price.</p>@endif
 @endif
 <form action="{{ route('cart.add') }}" method="POST">@csrf<input type="hidden" name="product_id" value="{{ $product->id }}">
  <button class="btn btn-success" type="submit">{{ $product->is_bundle?'Get all 5 audiobooks':'Add audiobook to cart' }}</button>
 </form>
 <p class="small text-muted mt-2 mb-0">One-time purchase · No membership required · {{ $inr ? "Secure Indian checkout with UPI, cards or net banking where supported" : "Secure international checkout via PayPal" }}</p>
@else
 <span class="status">Coming soon · Audio in preparation</span>
 <p class="small text-muted mt-2 mb-0">Purchasing opens when this {{ $product->is_bundle?'collection':'audiobook' }} is ready.</p>
@endif