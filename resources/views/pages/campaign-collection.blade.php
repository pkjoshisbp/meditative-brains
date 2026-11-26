@extends('layouts.app-frontend')
@section('title', $campaign['title'].' Audiobooks | Mental Fitness Lab')
@section('description', $campaign['description'])
@section('content')
<style>
.mf-campaign{background:#f7faf8;color:#203b35}.mf-campaign .hero{padding:65px 0 55px;background:#163e3c;color:white}.mf-campaign .hero h1{font-size:clamp(2rem,4vw,3.65rem);font-weight:800;line-height:1.12}.mf-campaign .hero p{color:#e0ece6;font-size:1.1rem;line-height:1.7}.mf-campaign .eyebrow{text-transform:uppercase;letter-spacing:.12em;color:#b9e2c9;font-weight:700}.mf-campaign .panel{background:white;border:1px solid #d5e6dc;border-radius:18px;padding:26px;box-shadow:0 8px 28px #183e2c12}.mf-campaign .btn-primary-mf{display:inline-block;background:#17634d;color:white;text-decoration:none;font-weight:700;padding:14px 24px;border:0;border-radius:10px}.mf-campaign .btn-primary-mf:hover{background:#0d4536;color:white}.mf-campaign .book{padding:17px;border-bottom:1px solid #e4eee8;font-size:1.05rem}.mf-campaign .book:last-child{border-bottom:0}.mf-campaign section.content{padding:55px 0}.mf-campaign .meta{font-size:.9rem;color:#5a7068}.mf-campaign #preview-player{width:100%;margin-top:12px}
.mf-campaign .mf-preview-stage{position:relative;aspect-ratio:16/9;overflow:hidden;background:#173b32;border-radius:13px}
.mf-campaign .mf-preview-stage video{width:100%;height:100%;display:block;object-fit:cover}
.mf-campaign .mf-preview-overlay{position:absolute;inset:0;display:flex;flex-direction:column;gap:12px;align-items:center;justify-content:center;padding:16px;text-align:center;background:linear-gradient(0deg,#0b2d25b8,#0b2d2538);color:white;pointer-events:none}
.mf-campaign .mf-preview-overlay strong{font-size:1.25rem}
.mf-campaign .mf-preview-overlay button{pointer-events:auto;background:#fff;color:#174d3c}
.mf-campaign .mf-preview-stage.is-playing .mf-preview-overlay{justify-content:flex-end;background:linear-gradient(0deg,#0b2d25c9,transparent 65%)}
.mf-campaign .mf-preview-stage.is-playing .mf-preview-overlay strong{display:none}.mf-campaign .hero .panel{color:#203b35}.mf-campaign .hero .panel p{color:#52685e;font-size:.95rem}@media(max-width:767px){.mf-campaign .hero{padding:38px 0}.mf-campaign .panel{padding:18px}}
</style>
<div class="mf-campaign">
<section class="hero"><div class="container"><div class="row g-4 align-items-center">
<div class="col-lg-6"><div class="eyebrow mb-3">Mental Fitness Lab · Audiobook collection</div>
<h1>{{ $campaign['headline'] }}</h1><p class="mt-3">{{ $campaign['lead'] }}</p>
<p class="mb-4">Listen to the actual audiobook first. Explore the full collection only if it feels right for you.</p>
<a class="btn-primary-mf" href="#real-preview">Listen to a real audiobook preview</a></div>
<div class="col-lg-6"><div class="panel" id="real-preview"><h2 class="h4 fw-bold">{{ $campaign['previewTitle'] }} — audiobook excerpt</h2>
<p>This sample comes from the actual audiobook, not the voice-over used in our Facebook campaign. No sign-up required to listen.</p>
<div class="mf-preview-stage" id="mf-preview-stage">
  <video id="mf-preview-scenery" muted loop playsinline preload="none" poster="{{ asset('videos/practicing-happiness-scenic-sample-v2-poster.jpg') }}" aria-hidden="true" tabindex="-1">
    <source src="{{ asset('videos/practicing-happiness-scenic-sample-v2.mp4') }}" type="video/mp4">
  </video>
  <div class="mf-preview-overlay"><strong>{{ $campaign['previewTitle'] }} — real audiobook excerpt</strong><button class="btn-primary-mf" type="button" id="mf-play-preview">▶ Watch &amp; listen · 2½ min</button></div>
</div>
<audio id="preview-player" controls preload="none" hidden></audio><p class="meta mt-2" id="mf-preview-status">Real 2½-minute audiobook sample · {{ $edition === 'en-in' ? 'English (India)' : 'English (US)' }} edition</p>
</div></div></div></div></section>
<div class="container">@include('partials.reflective-journey', ['reflectionKey' => $theme === 'confidence-personal-growth' ? 'confidence' : 'success'])</div>
<section class="content"><div class="container"><div class="row g-4"><div class="col-lg-7">
<h2 class="fw-bold mb-3">Five practical audiobooks, one connected journey</h2><p class="mb-4">{{ $campaign['description'] }}</p>
<div class="panel">@foreach($campaign['books'] as $book)<div class="book"><i class="fas fa-headphones me-2 text-success"></i>{{ $book }}</div>@endforeach</div></div>
<div class="col-lg-5"><div class="panel"><h2 class="h4 fw-bold">Continue with the complete collection</h2><p class="meta">Five audiobooks · English (India) and English (US) editions. Check current price and contents before purchase.</p>
<a class="btn-primary-mf w-100 text-center" href="{{ route('products.show', $bundle->slug) }}">Explore the complete collection</a>
<a class="d-block text-center mt-3" href="{{ route('products.show', $previewProduct->slug) }}">Or explore {{ $campaign['previewTitle'] }} individually</a>
<hr><p class="meta">Choose your edition:</p>
<a href="{{ route('campaign.collection', ['theme'=>$theme, 'edition'=>'en-in']) }}" class="me-3">English (India)</a>
<a href="{{ route('campaign.collection', ['theme'=>$theme, 'edition'=>'en-us']) }}">English (US)</a>
</div></div></div></div></section></div>
<script>
document.addEventListener('DOMContentLoaded', () => {
const btn=document.getElementById('mf-play-preview'),status=document.getElementById('mf-preview-status');
const audio=document.getElementById('preview-player'),visual=document.getElementById('mf-preview-scenery');
const stage=document.getElementById('mf-preview-stage');
const progress=new Set(); let played=false; const duration=150;
const properties={format:'audiobook_scenic',language:'en',edition:@json($edition),content_name:@json($campaign['previewTitle']),product_id:{{ $previewProduct->id }}};
const track=(event,extras={})=>window.mfTrack?.(event,{properties:{...properties,...extras}});
btn.addEventListener('click',async function(){
 if(audio.src) {if(audio.paused&&audio.currentTime>=149)audio.currentTime=0;if(audio.paused)audio.play().catch(()=>{status.textContent='Playback could not resume';});else audio.pause();return;}
 btn.disabled=true;status.textContent='Loading the actual audiobook excerpt…';
 track('PreviewAttempt');
 try {
   const r=await fetch(@json(route('audio.preview-url')),{method:'POST',headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':@json(csrf_token())},body:JSON.stringify({product_id:{{ $previewProduct->id }}})});
   if(!r.ok)throw new Error('Preview is temporarily unavailable');
   const j=await r.json();if(!j.preview_url)throw new Error('No preview available');
   audio.src=j.preview_url;
   audio.hidden=false;
   await audio.play();
 }catch(e){status.textContent=e.message||'Unable to load the preview';}
 finally{btn.disabled=false;}
});
audio.addEventListener('playing',()=>{
 stage.classList.add('is-playing'); visual.muted=true;visual.play().catch(()=>{});
 btn.textContent='Ⅱ Pause preview'; status.textContent='Playing the genuine {{ $campaign['previewTitle'] }} audiobook excerpt';
 if(!played){played=true;track('VideoPreviewPlay');track('PreviewPlay');}
});
audio.addEventListener('pause',()=>{visual.pause();btn.textContent=audio.currentTime>=149?'↻ Replay preview':'▶ Continue preview';if(played && audio.currentTime>0 && audio.currentTime<147)track('VideoPreviewPause',{seconds_listened:Math.round(audio.currentTime)});});
audio.addEventListener('timeupdate',()=>{
 if(audio.currentTime>=duration&&!audio.paused){audio.pause();audio.currentTime=duration;}
 if(!played)return;
 const fraction=Math.min(audio.currentTime/duration,1);
 [['VideoPreviewQuarter',.25],['VideoPreviewHalf',.50],['VideoPreviewThreeQuarter',.75],['VideoPreviewComplete',.98]].forEach(([name,threshold])=>{
   if(fraction>=threshold&&!progress.has(name)){progress.add(name);track(name,{seconds_listened:Math.round(audio.currentTime)});}
 });
});
audio.addEventListener('ended',()=>{visual.pause();btn.textContent='↻ Replay preview';});
});
</script>
@endsection
