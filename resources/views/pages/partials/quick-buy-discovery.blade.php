@php
 $featuredCover = $featuredProduct?->productImageUrl() ?: asset('storage/products/covers/practicing-happiness-'.($inr?'en-in':'en-us').'.webp');
 $featuredPriceData = $featuredProduct?->getStudentPriceData(auth()->user());
 $featuredPrice = $featuredPriceData ? $featuredPriceData[$inr?'final_inr':'final_usd'] : null;
 $featuredDetailsUrl = route('practicing-happiness.landing',array_merge(request()->only(['utm_campaign','utm_source','utm_medium','utm_content']),['edition'=>str_contains($featuredProduct?->slug ?? '','en-us')?'en-us':'en-in','details'=>1]));
@endphp
<style>
.qb-discover-hero{display:grid;grid-template-columns:155px minmax(0,1fr);gap:22px;padding:20px;border:1px solid #cbdfd4;background:#eef7f0;align-items:center;border-radius:14px;margin:18px 0}
.qb-discover-hero img{max-width:100%;height:205px;object-fit:contain;display:block;margin:auto;border-radius:6px}
.qb-discover-eyebrow{text-transform:uppercase;font-size:.74rem;letter-spacing:.1em;font-weight:800;color:#277255}
.qb-discover-hero h2{font-size:clamp(1.3rem,2.6vw,1.8rem);font-weight:800;color:#143d30;margin:5px 0 8px}
.qb-discover-hero p{font-size:.93rem;color:#4c675b;line-height:1.52;margin:0 0 12px}
.qb-discover-actions{display:flex;align-items:center;flex-wrap:wrap;gap:8px}
.qb-discover-actions form{margin:0}
.qb-discover-actions button,.qb-discover-actions a{display:inline-flex;justify-content:center;align-items:center;padding:9px 12px;border-radius:6px;font-size:.84rem;font-weight:750;text-decoration:none}
.qb-discover-primary{background:#166246;color:#fff;border:1px solid #166246}
.qb-discover-actions .qb-discover-secondary{background:#fff;color:#20634b;border:1px solid #a9c7b6}
.qb-discover-price{font-size:1.27rem;color:#165d43;font-weight:850;vertical-align:middle;margin-right:8px}
.qb-discover-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px}
.qb-discover-card{display:flex;flex-direction:column;overflow:hidden;border:1px solid #d3e3d8;border-radius:12px;background:#fff}
.qb-discover-card img{width:100%;height:140px;object-fit:cover;display:block}
.qb-discover-card-content{padding:14px;display:flex;flex:1;flex-direction:column}
.qb-discover-card h3{font-size:1.08rem;font-weight:800;color:#214a3b;line-height:1.3;margin:0 0 5px}
.qb-discover-card p{font-size:.85rem;line-height:1.46;color:#60736a;margin:0 0 10px}
.qb-discover-card-cta{margin-top:auto;display:flex;flex-wrap:wrap;gap:6px;align-items:center}
.qb-discover-card-cta a,.qb-discover-card-cta button{font-size:.82rem;font-weight:750;background:#f4faf6;color:#185840;padding:8px 10px;border:1px solid #cfdfd4;border-radius:5px;text-decoration:none}
.qb-discover-audio{margin-top:10px;width:100%;display:none}
.qb-discover-status{font-size:.79rem;color:#647a6f;margin-top:6px;display:block}
.qb-discover-title{font-size:1.28rem;font-weight:800;color:#183d30;margin:26px 0 12px}
@media(max-width:767px){.qb-discover-hero{grid-template-columns:92px minmax(0,1fr);gap:12px;padding:12px}.qb-discover-hero img{height:125px}.qb-discover-hero h2{font-size:1.2rem}.qb-discover-hero p{font-size:.83rem}.qb-discover-actions{grid-column:1/-1}.qb-discover-actions a,.qb-discover-actions button{font-size:.78rem}.qb-discover-grid{grid-template-columns:1fr;gap:10px}.qb-discover-card{display:grid;grid-template-columns:96px minmax(0,1fr)}.qb-discover-card img{height:100%;min-height:135px}.qb-discover-card-content{padding:12px}.qb-discover-card h3{font-size:1.02rem}.qb-discover-card p{font-size:.79rem}}
</style>
@if($featuredProduct)
<article class="qb-discover-hero">
 <img src="{{ $featuredCover }}" alt="Practicing Happiness audiobook cover" loading="eager">
 <div>
  <span class="qb-discover-eyebrow">Featured · Practicing Happiness</span>
  <h2>Small changes in how you think can reshape your everyday experience.</h2>
  <p>For daily irritation, comparison and the habit of postponing happiness. Discover practical reflections you can revisit whenever you need them.</p>
  @if($featuredPrice !== null)<span class="qb-discover-price">{{ $fmt($featuredPrice) }}</span>@endif
  <div class="qb-discover-actions">
   <form method="POST" action="{{ route('cart.add') }}">@csrf
    <input type="hidden" name="product_id" value="{{ $featuredProduct->id }}">
    <button class="qb-discover-primary" type="submit" @disabled(!$featuredProduct->canBePurchased())><i class="fas fa-shopping-cart me-1"></i> Buy audiobook</button>
   </form>
   <button class="qb-discover-secondary" type="button" data-mf-preview-product="{{ $featuredProduct->id }}"><i class="fas fa-headphones me-1"></i> Listen to sample</button>
   <a class="qb-discover-secondary" href="{{ $featuredDetailsUrl }}">Know More</a>
  </div>
  <audio class="qb-discover-audio" controls preload="none" data-mf-featured-audio></audio>
  <span class="qb-discover-status" role="status" data-mf-featured-status hidden></span>
 </div>
</article>
@endif
@include('pages.partials.mental-fitness-chat-invite')
<h2 class="qb-discover-title">Or choose what matters most to you</h2>
<div class="qb-discover-grid">
@php
 $discoverTopics=[
  'confidence-personal-growth'=>['img'=>2,'text'=>'Doubting yourself, holding back or fearing failure? Explore courage, confidence and self-belief.'],
  'calm-emotional-balance'=>['img'=>3,'text'=>'Overthinking, frustration or anger? Explore calmer responses and emotional balance.'],
  'success-motivation'=>['img'=>4,'text'=>'Struggling with consistency, focus or procrastination? Explore practical motivation and action.'],
 ];
@endphp
@foreach($collections->whereIn('slug',array_keys($discoverTopics)) as $collection)
 @php
  $topic=$discoverTopics[$collection->slug];
  $localized=$collection->products->filter(fn($p)=>strcasecmp($p->edition_language??'',$edition)===0);
  $bundle=$localized->first(fn($p)=>$p->is_bundle);
  $firstBook=$localized->first(fn($p)=>!$p->is_bundle && $p->is_active);
  $priceData=$bundle?->getStudentPriceData(auth()->user());
  $collectionPrice=$priceData ? $priceData[$inr?'final_inr':'final_usd'] : null;
 @endphp
 <article class="qb-discover-card">
  <img src="{{ $collection->cover_image ? Storage::disk('public')->url($collection->cover_image) : asset('images/collection-covers/collection-'.$topic['img'].'.webp') }}" alt="{{ $collection->name }}" loading="lazy">
  <div class="qb-discover-card-content">
   <h3>{{ $collection->name }}</h3>
   <p>{{ $topic['text'] }}</p>
   @if($collectionPrice!==null)<span class="qb-discover-price" style="font-size:1.04rem">{{ $fmt($collectionPrice) }} <small style="font-size:.7rem;font-weight:500">complete collection</small></span>@endif
   <div class="qb-discover-card-cta">
    @if($firstBook)<button type="button" data-mf-preview-product="{{ $firstBook->id }}">Preview</button>@endif
    <a href="{{ route('audiobooks.collection',['slug'=>$collection->slug,'edition'=>$edition]) }}">Know More</a>
    @if($bundle&&$bundle->canBePurchased())
    <form action="{{ route('cart.add') }}" method="POST">@csrf<input type="hidden" name="product_id" value="{{ $bundle->id }}"><button type="submit">Buy Collection</button></form>
    @endif
   </div>
   <audio class="qb-discover-audio" controls preload="none"></audio>
   <span class="qb-discover-status" role="status" hidden></span>
  </div>
 </article>
@endforeach
</div>
@once
<script>
document.addEventListener('DOMContentLoaded',()=>{
 const previewUrl=@json(route('audio.preview-url'));
 const csrf=document.querySelector('meta[name="csrf-token"]')?.content;
 document.querySelectorAll('[data-mf-preview-product]').forEach(button=>{
  button.addEventListener('click',async()=>{
   const scope=button.closest('.qb-discover-card, .qb-discover-hero');
   const player=scope?.querySelector('audio');
   const status=scope?.querySelector('[role=status]');
   if(!player || !csrf)return;
   document.querySelectorAll('.qb-discover-audio').forEach(x=>{if(x!==player)x.pause()});
   window.mfTrack?.('PreviewAttempt',{properties:{content_name:'Quick Buy audiobook preview',content_ids:[button.dataset.mfPreviewProduct],placement:'quick_buy'}});
   button.disabled=true;if(status){status.hidden=false;status.textContent='Preparing the sample…';}
   try{
    const res=await fetch(previewUrl,{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':csrf},body:JSON.stringify({product_id:Number(button.dataset.mfPreviewProduct)})});
    if(!res.ok)throw new Error('http_'+res.status);
    const data=await res.json();if(!data.preview_url)throw new Error('missing_audio');
    player.src=data.preview_url;player.style.display='block';
    player.addEventListener('playing',()=>window.mfTrack?.('PreviewPlay',{properties:{content_name:'Quick Buy audiobook preview',content_ids:[button.dataset.mfPreviewProduct],placement:'quick_buy'}}),{once:true});
    await player.play();if(status){status.hidden=true;}
   }catch(e){
    window.mfTrack?.('PreviewPlaybackError',{properties:{placement:'quick_buy',error_code:String(e?.name||e?.message||'unknown').slice(0,60)}});
    if(status){status.hidden=false;status.textContent='Sample unavailable right now. You can still view the book details.';}
   }finally{button.disabled=false;}
  });
 });
});
</script>
@endonce
