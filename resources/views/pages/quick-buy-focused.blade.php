@extends('layouts.app-frontend')
@section('title', 'Practicing Happiness — Get the Audiobook | Mental Fitness Lab')
@section('description', 'Listen and reflect with the full Practicing Happiness audiobook. View the current price, purchase securely, or explore more about the book.')
@section('content')
@php
    $inr = session('user_currency') === 'INR';
    $pricing = $product->getStudentPriceData(auth()->user());
    $currentPrice = (float) $pricing[$inr ? 'final_inr' : 'final_usd'];
    $regularPrice = (float) $pricing[$inr ? 'base_inr' : 'base_usd'];
    $symbol = $inr ? '₹' : '$';
    $precision = $inr ? 0 : 2;
    $edition = str_contains($product->slug,'en-us') ? 'en-us' : 'en-in';
    $utm = request()->only(['utm_source','utm_medium','utm_campaign','utm_content','utm_term','utm_id','fbclid']);
    $learnMoreUrl = route('practicing-happiness.landing', array_merge($utm, ['edition'=>$edition,'details'=>1]));
    $cover = $product->productImageUrl('cover') ?: asset('images/audiobook-covers/art-1.webp');
@endphp
<style>
.mf-focus-buy{background:#f7faf8;color:#213e34;padding:26px 0 60px;min-height:70vh}
.mf-focus-buy .mf-focus-panel{max-width:1030px;margin:auto;background:#fff;border:1px solid #d5e5da;border-radius:16px;overflow:hidden;box-shadow:0 12px 34px #1d403012}
.mf-focus-buy .mf-focus-inner{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1.12fr);gap:30px;padding:30px;align-items:center}
.mf-focus-buy .mf-focus-visual{max-width:365px;margin:auto;width:100%}
.mf-focus-buy .mf-focus-visual img{display:block;width:100%;max-height:380px;object-fit:contain;border-radius:8px}
.mf-focus-buy .mf-focus-kicker{font-size:.74rem;font-weight:800;letter-spacing:.12em;text-transform:uppercase;color:#22674f}
.mf-focus-buy h1{font-size:clamp(1.65rem,3.4vw,2.55rem);font-weight:850;line-height:1.13;margin:10px 0}
.mf-focus-buy .mf-focus-lead{font-size:1.05rem;line-height:1.65;color:#4c6259;margin:0 0 15px}
.mf-focus-buy .mf-focus-benefits{list-style:none;padding:0;margin:16px 0}
.mf-focus-buy .mf-focus-benefits li{display:flex;gap:10px;align-items:flex-start;margin:10px 0;font-size:.95rem;line-height:1.45}
.mf-focus-buy .mf-focus-benefits i{color:#178059;margin-top:4px}
.mf-focus-buy .mf-focus-price{display:flex;gap:10px;align-items:baseline;flex-wrap:wrap}
.mf-focus-buy .mf-focus-price strong{font-size:2.15rem;line-height:1.1;color:#115b3e}
.mf-focus-buy .mf-focus-price del{color:#7c8b82}
.mf-focus-buy .mf-focus-buybtn{width:100%;background:#176346;color:white;border:0;padding:15px 20px;font-weight:800;font-size:1.09rem;border-radius:7px}
.mf-focus-buy .mf-focus-buybtn:hover{background:#104b35}
.mf-focus-buy .mf-focus-more{display:flex;justify-content:center;gap:10px;margin-top:12px}
.mf-focus-buy .mf-focus-more a{color:#165f49;font-size:.97rem;font-weight:750;text-decoration:underline;text-underline-offset:4px}
.mf-focus-buy .mf-focus-trust{font-size:.8rem;color:#5d7569;line-height:1.5;margin-top:12px}
.mf-focus-buy .mf-focus-note{padding:16px 30px;background:#edf6ef;border-top:1px solid #d7e7dc;text-align:center;font-size:.94rem;line-height:1.6;color:#315947}
.mf-focus-buy .mf-focus-other{max-width:1030px;margin:22px auto 0;display:flex;gap:14px;flex-wrap:wrap;align-items:center;justify-content:center}
.mf-focus-buy .mf-focus-other a{color:#286550;text-decoration:underline;text-underline-offset:3px}
@media(max-width:767.98px){
 .mf-focus-buy{padding:15px 0 50px}
 .mf-focus-buy .mf-focus-inner{display:flex;flex-direction:column;gap:15px;padding:18px}
 .mf-focus-buy .mf-focus-visual{width:100%;max-width:190px}
 .mf-focus-buy .mf-focus-visual img{max-height:170px}
 .mf-focus-buy .mf-focus-kicker{font-size:.69rem}
 .mf-focus-buy h1{font-size:1.75rem;line-height:1.16}
 .mf-focus-buy .mf-focus-lead{font-size:.95rem;line-height:1.5;margin-bottom:9px}
 .mf-focus-buy .mf-focus-benefits{margin:10px 0}
 .mf-focus-buy .mf-focus-benefits li{font-size:.88rem;margin:7px 0}
 .mf-focus-buy .mf-focus-price strong{font-size:1.8rem}
 .mf-focus-buy .mf-focus-note{padding:13px 18px}
}
</style>
<main class="mf-focus-buy">
 <div class="container">
  @if(session('error'))<div class="alert alert-warning" role="alert">{{ session('error') }}</div>@endif
  <article class="mf-focus-panel">
   <div class="mf-focus-inner">
    <div class="mf-focus-visual">
      <img src="{{ $cover }}" alt="Practicing Happiness audiobook cover" fetchpriority="high">
    </div>
    <div>
     <div class="mf-focus-kicker">Mental Fitness Lab · English {{ $edition === 'en-us' ? '(US)' : '(India)' }} audiobook</div>
     <h1>You've heard the message. Ready to practice happiness?</h1>
     <p class="mf-focus-lead">Build a calmer response to everyday frustration, question unhelpful thought patterns, and explore happiness as a habit worth developing.</p>
     <ul class="mf-focus-benefits">
       <li><i class="fas fa-check-circle" aria-hidden="true"></i><span>Complete narrated <strong>Practicing Happiness</strong> audiobook</span></li>
       <li><i class="fas fa-check-circle" aria-hidden="true"></i><span>Listen in your Mental Fitness web library or mobile app</span></li>
       <li><i class="fas fa-check-circle" aria-hidden="true"></i><span>One-time purchase · No subscription required</span></li>
     </ul>
     <div class="mf-focus-price mb-3"><strong>{{ $symbol }}{{ number_format($currentPrice,$precision) }}</strong>
      @if($regularPrice>$currentPrice)<del>{{ $symbol }}{{ number_format($regularPrice,$precision) }}</del>@endif
     </div>
     @if($product->canBePurchased())
       <form action="{{ route('cart.add') }}" method="POST" class="mf-quick-purchase">
        @csrf
        <input type="hidden" name="product_id" value="{{ $product->id }}">
        <button class="mf-focus-buybtn" type="submit"><i class="fas fa-shopping-cart me-2"></i> Get the Complete Audiobook</button>
       </form>
     @else
       <button class="mf-focus-buybtn" type="button" disabled>Not available yet</button>
     @endif
     <div class="mf-focus-more"><a href="{{ $learnMoreUrl }}" id="mf-focus-more">Know more about Practicing Happiness <i class="fas fa-arrow-right ms-1" aria-hidden="true"></i></a></div>
     <p class="mf-focus-trust">Secure checkout. Playback access is provided in your account; downloadable MP3 files are not included.</p>
    </div>
   </div>
   <div class="mf-focus-note">Not sure yet? Explore the book's approach, chapter details, and genuine audiobook preview before deciding.</div>
  </article>
  @include('pages.partials.mental-fitness-chat-invite')
  <nav class="mf-focus-other" aria-label="Explore other collections">
    <span class="small text-muted">Explore another topic:</span>
    <a href="{{ route('audiobooks.collection', ['slug'=>'confidence-personal-growth','edition'=>'en-US']) }}">Confidence &amp; Personal Growth</a>
    <a href="{{ route('audiobooks.collection', ['slug'=>'success-motivation','edition'=>'en-US']) }}">Success &amp; Motivation</a>
  </nav>
 </div>
</main>
<script>
document.addEventListener('DOMContentLoaded',()=>{
  document.querySelector('.mf-quick-purchase')?.addEventListener('submit',()=>{
    window.mfTrack?.('BuyIntent',{properties:{content_name:'Practicing Happiness English US audiobook',content_type:'product',placement:'focused_quick_buy'}});
  });
  document.getElementById('mf-focus-more')?.addEventListener('click',()=>{
    window.mfTrack?.('OfferExplore',{properties:{content_name:'Practicing Happiness details',content_type:'product',placement:'focused_quick_buy'}});
  });
});
</script>
@endsection
