@php
 $priceData=$product->getStudentPriceData(auth()->user());
 $price=$priceData[$inr?'final_inr':'final_usd'];
 $regular=$priceData[$inr?'base_inr':'base_usd'];
 $ready=$product->canBePurchased();
@endphp
<div class="qb-row {{ $bundleRow?'is-bundle':'' }}">
 <label title="Select {{ $product->name }}">
  <input class="qb-checkbox" onchange="window.qbSelectionChanged?.(this)" data-qb-group="{{ $quickGroupId ?? $product->category_id }}" data-qb-bundle="{{ $bundleRow ? 1 : 0 }}" form="qb-batch" type="checkbox" name="product_ids[]" value="{{ $product->id }}" @disabled(!$ready) aria-label="Select {{ $product->name }}">
 </label>
 <div><a class="fw-bold text-decoration-none" href="{{ route('products.show',$product->slug) }}">{{ $bundleRow?'Complete collection bundle':($product->display_title ?: $product->name) }}</a>
  <p class="qb-desc">{{ \Illuminate\Support\Str::limit($product->short_description ?: $product->description ?: ($bundleRow?'All five audiobooks in this collection.':'Digital mental fitness audio.'),115) }}</p>
 </div>
 <div class="qb-price">{{ $fmt($price) }}@if($regular>$price)<del>{{ $fmt($regular) }}</del>@endif</div>
 <div class="qb-actions">
  <form method="POST" action="{{ route('cart.add') }}">@csrf<input type="hidden" name="product_id" value="{{ $product->id }}">
   <button class="qb-add" type="submit" @disabled(!$ready)>{{ $ready?'Add to Cart':'Coming soon' }}</button>
  </form>
  <a class="qb-details" href="{{ $bundleRow && isset($collection) ? route('audiobooks.collection', ['slug'=>$collection->slug]) . '#complete-bundle' : route('products.show',$product->slug) }}">View Details <i class="fas fa-arrow-right ms-1" aria-hidden="true"></i></a>
 </div>
</div>
