@extends('layouts.app-frontend')
@section('title','Quick Buy | Mental Fitness Store')
@section('description','Choose audiobook collections, individual audiobooks and TTS audio products from one easy shopping list.')
@section('content')
@php
 $inr = session('user_currency') === 'INR';
 $edition = $inr ? 'en-IN' : 'en-US';
 $fmt = fn($amount) => ($inr ? '₹' : '$').number_format((float)$amount,$inr?0:2);
@endphp
<style>
.qb-page{padding:35px 0 80px;background:#f7faf8}.qb-page h1{font-weight:800}
.qb-tabs{display:flex;gap:9px;flex-wrap:wrap;margin:20px 0}
.qb-tabs button{padding:11px 22px;border:1px solid #c9ded3;background:#fff;color:#225846;font-weight:750}
.qb-tabs button[aria-selected=true]{background:#205d49;color:white}
.qb-panel[hidden]{display:none}.qb-group{background:white;border:1px solid #d7e5dc;margin:16px 0 24px}
.qb-heading{padding:17px 19px;background:#ebf5ee;border-bottom:1px solid #d7e5dc}
.qb-row{display:grid;grid-template-columns:34px minmax(0,1fr) minmax(90px,125px) 128px;gap:14px;padding:13px 18px;border-bottom:1px solid #edf1ed;align-items:center}
.qb-row:last-child{border:0}.qb-row.is-bundle{background:#f9fcf8}
.qb-row input[type=checkbox]{width:19px;height:19px;accent-color:#187d58;cursor:pointer}
.qb-desc{font-size:.85rem;color:#61716b;margin:3px 0 0}
.qb-price{font-weight:800;color:#155d3d;white-space:nowrap}
.qb-price del{font-size:.77rem;color:#87938d;font-weight:400;margin-left:4px}
.qb-add{border:1px solid #237a54;background:#fff;color:#206a49;font-size:.85rem;font-weight:750;padding:8px 10px;width:100%}
.qb-add:hover{background:#eaf7ef}
.qb-actions{display:flex;flex-direction:column;gap:5px;align-items:stretch}
.qb-details{font-size:.82rem;text-align:center;text-decoration:underline;text-underline-offset:3px;color:#205b49;padding:5px 2px}
.qb-details:hover{color:#104b36}
.qb-add:disabled{opacity:.5;cursor:not-allowed}
.qb-summary{position:sticky;bottom:0;background:#fff;border-top:1px solid #cbded0;box-shadow:0 -5px 18px #0001;z-index:10;padding:12px 0}
@media(max-width:640px){.qb-row{grid-template-columns:28px minmax(0,1fr);gap:9px 11px;padding:13px}.qb-row .qb-price{grid-column:2}.qb-row .qb-actions{grid-column:2;max-width:205px}.qb-heading{padding:14px}.qb-summary .container{gap:10px}}
</style>
<main class="qb-page"><div class="container">
 <h1 class="h2">Quick Buy</h1>
 @if(session('error'))<div class="alert alert-warning" role="alert">{{ session('error') }}</div>@endif
 <p class="text-muted">Choose a complete collection or individual titles. Tick multiple items and add them together, or use Add to Cart for just one.</p>
 <div class="qb-tabs" role="tablist" aria-label="Product categories">
  <button type="button" role="tab" aria-selected="true" aria-controls="qb-audio" id="qb-audio-tab" data-qb-tab="audio">Audiobooks &amp; Collections</button>
  <button type="button" role="tab" aria-selected="false" aria-controls="qb-tts" id="qb-tts-tab" data-qb-tab="tts">TTS &amp; Affirmations</button>
 </div>
 <form id="qb-batch" method="POST" action="{{ route('cart.add-multiple') }}">@csrf</form>
 <section class="qb-panel" id="qb-audio" role="tabpanel" aria-labelledby="qb-audio-tab">
 @forelse($collections as $collection)
  @php
   $localized = $collection->products->filter(fn($p)=>strcasecmp($p->edition_language ?? '',$edition)===0);
   $bundle = $localized->first(fn($p)=>$p->is_bundle);
   $books = $localized->filter(fn($p)=>!$p->is_bundle)->unique('catalogue_key');
  @endphp
  @if($bundle || $books->isNotEmpty())
  <article class="qb-group"><header class="qb-heading">
   <h2 class="h5 fw-bold mb-1">{{ $collection->name }}</h2>
   <p class="small text-muted mb-0">{{ \Illuminate\Support\Str::limit($collection->tagline ?: $collection->description ?: 'A collection of five focused audiobooks.',145) }}</p>
  </header>
  @if($bundle)@include('pages.partials.quick-buy-row',['product'=>$bundle,'bundleRow'=>true,'quickGroupId'=>$collection->id])@endif
  @foreach($books as $book)@include('pages.partials.quick-buy-row',['product'=>$book,'bundleRow'=>false,'quickGroupId'=>$collection->id])@endforeach
  </article>
  @endif
 @empty <p>No audiobook collections are currently available.</p>
 @endforelse
 <p class="text-muted small">Showing {{ $inr?'English (India)':'English (US)' }} narration by default. <a href="{{ route('audiobooks.index') }}">Browse collections and other narrations</a>.</p>
 </section>
 <section class="qb-panel" id="qb-tts" role="tabpanel" aria-labelledby="qb-tts-tab" hidden>
  <article class="qb-group"><header class="qb-heading"><h2 class="h5 mb-1">TTS &amp; Affirmations</h2><p class="small text-muted mb-0">Select the audio practices you would like in your library.</p></header>
   @forelse($tts as $product)@include('pages.partials.quick-buy-row',['product'=>$product,'bundleRow'=>false,'quickGroupId'=>'tts-'.$product->id])@empty<div class="p-3">No purchasable TTS products are currently listed.</div>@endforelse
  </article>
 </section>
</div></main>
<div class="qb-summary"><div class="container d-flex align-items-center justify-content-between flex-wrap">
 <span id="qb-count">0 products selected</span>
 <button type="submit" form="qb-batch" class="btn btn-success" id="qb-add-selected" disabled>Add selected to cart</button>
</div></div>
<script>
(function(){
 function init(){
  const tabs=document.querySelectorAll('[data-qb-tab]'),checks=document.querySelectorAll('.qb-checkbox'),btn=document.getElementById('qb-add-selected'),count=document.getElementById('qb-count');
  if(!btn||!count)return;
  tabs.forEach(t=>t.addEventListener('click',()=>{tabs.forEach(x=>x.setAttribute('aria-selected',String(x===t)));document.querySelectorAll('.qb-panel').forEach(p=>p.hidden=p.id!==('qb-'+t.dataset.qbTab));}));
  function update(){const n=[...document.querySelectorAll('.qb-checkbox')].filter(c=>c.checked).length;count.textContent=n+' product'+(n===1?'':'s')+' selected';btn.disabled=n===0;}
  window.qbSelectionChanged=function(selected){
   if(selected.checked && selected.dataset.qbGroup && selected.closest('#qb-audio')){
     document.querySelectorAll('.qb-checkbox').forEach(other=>{
       if(other!==selected && other.dataset.qbGroup===selected.dataset.qbGroup
          && other.dataset.qbBundle!==selected.dataset.qbBundle)other.checked=false;
     });
   }
   update();
  };
  update();
 }
 if(document.readyState==='loading') document.addEventListener('DOMContentLoaded',init);else init();
})();
</script>
@endsection
