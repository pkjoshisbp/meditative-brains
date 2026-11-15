<div>
<!-- Responsive mental fitness hero slider -->
<section class="mf-hero" aria-label="Mental fitness highlights" data-mf-hero>
  <div class="mf-hero-track">
    @foreach ($heroBanners as $index => $slide)
      <article class="mf-hero-slide {{ $index === 0 ? 'is-active' : '' }}" aria-hidden="{{ $index === 0 ? 'false' : 'true' }}" data-mf-slide>
        <picture class="mf-hero-picture">
          <source media="(max-width: 767px)" srcset="{{ asset($slide['mobile']) }}">
          <img src="{{ asset($slide['desktop']) }}" alt="" width="1600" height="720" {{ $index === 0 ? 'fetchpriority=high' : 'loading=lazy' }}>
        </picture>
        @if(($slide['mode']??'overlay') !== 'complete')<div class="mf-hero-shade"></div>@endif
        <div class="container mf-hero-inner {{ ($slide['mode']??'overlay') === 'complete' ? 'mf-complete' : '' }}">
          @if(($slide['mode']??'overlay') === 'complete')
          <div class="mf-complete-links">
             <a href="{{ $slide['button1_url'] ?: route('products') }}" aria-label="{{ $slide['button1_text'] ?: 'Browse Store' }}"></a>
             <a href="{{ $slide['button2_url'] ?: route('about') }}" aria-label="{{ $slide['button2_text'] ?: 'Explore Practicing Happiness' }}"></a>
          </div>
          @else
          <div class="mf-hero-copy">
            <p class="mf-hero-eyebrow">MENTAL FITNESS · TRAIN YOUR MIND</p>
            <h1 class="mf-hero-title">{{ Str::before($slide['title'], $slide['accent']) }}<span>{{ $slide['accent'] }}</span></h1>
            <p class="mf-hero-intro">{{ $slide['intro'] }}</p>
            <p class="mf-hero-detail">{{ $slide['detail'] }}</p>
            <div class="mf-hero-actions">
              <a class="btn btn-light btn-lg" href="{{ $slide['button1_url'] ?: route('products') }}"><i class="fas fa-music me-2"></i> {{ $slide['button1_text'] ?: 'Browse Store' }}</a>
              <a class="btn btn-outline-light btn-lg" href="{{ $slide['button2_url'] ?: route('about') }}"><i class="fas fa-book-open me-2"></i> {{ $slide['button2_text'] ?: 'Explore Practicing Happiness' }}</a>
            </div>
          </div>
          @endif
        </div>
      </article>
    @endforeach
  </div>
  @if($heroBanners->count() > 1)
  <div class="mf-hero-controls" aria-label="Slideshow controls">
    <button type="button" class="mf-hero-arrow" data-mf-prev aria-label="Previous slide">‹</button>
    <div class="mf-hero-dots">
      @foreach($heroBanners as $i => $slide)
       <button type="button" class="{{ $i === 0 ? 'is-active' : '' }}" data-mf-dot="{{ $i }}" aria-label="Show {{ $slide['title'] }} slide" @if($i === 0) aria-current="true" @endif></button>
      @endforeach
    </div>
    <button type="button" class="mf-hero-arrow" data-mf-next aria-label="Next slide">›</button>
  </div>
  @endif
</section>
@include('livewire.partials.campaign-welcome')

<section class="container my-4" aria-label="Discover Mental Fitness">
  <div style="background:#f0f7f1;border:1px solid #d2e5d6;display:flex;gap:22px;align-items:center;padding:17px;flex-wrap:wrap">
    <a href="{{ route('mental-fitness.discover') }}" style="flex:0 1 350px;min-width:230px;max-width:100%;position:relative" aria-label="Watch the free Mental Fitness introduction">
      <img src="{{ asset('videos/mental-fitness-discovery-v1-poster.jpg') }}" alt="Peaceful mountain lake, Mental Fitness introductory video" width="640" height="360" loading="lazy" style="display:block;width:100%;height:auto;aspect-ratio:16/9;object-fit:cover">
      <span aria-hidden="true" style="position:absolute;left:50%;top:50%;transform:translate(-50%,-50%);background:#14583ee6;border-radius:50%;width:57px;height:57px;color:white;display:flex;align-items:center;justify-content:center;font-size:23px">▶</span>
    </a>
    <div style="flex:1 1 300px">
      <div style="font-size:.76rem;font-weight:800;letter-spacing:.09em;color:#307d62;text-transform:uppercase;margin-bottom:7px">Free video introduction</div>
      <h2 style="font-weight:800;font-size:clamp(1.3rem,2.4vw,1.8rem);line-height:1.2;color:#174b3a;margin-bottom:8px">Mental Fitness: A better way to think. A better way to live.</h2>
      <p style="color:#426356;font-size:.94rem;line-height:1.5;margin:0 0 12px">Explore confidence, calmness, purpose, patience and positive habits through our growing audiobook collection.</p>
      <a href="{{ route('mental-fitness.discover') }}" style="display:inline-block;background:#176247;color:#fff;font-weight:750;text-decoration:none;padding:11px 18px">Watch the 2-minute introduction</a>
    </div>
  </div>
</section>

<section class="py-3" style="background:#eef7f0;border-bottom:1px solid #d6eadd" aria-label="Practicing Happiness feature">
 <div class="container d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2">
  <div><strong style="color:#1c5546">Practicing Happiness — Ebook &amp; Audiobook</strong><div class="small text-muted">Explore practical positive thinking, emotional resilience and everyday happiness habits. Read or listen in English or Hindi with a free audiobook preview.</div></div>
  <a class="btn btn-success text-nowrap" href="{{ url('/practicing-happiness') }}">Explore Practicing Happiness <i class="fas fa-arrow-right ms-1"></i></a>
 </div>
</section>
<nav class="mf-home-pathways" aria-label="Choose how to begin">
  <div class="container">
    <div class="mf-home-pathways-grid">
      <a href="{{ route('audiobooks.index') }}" class="mf-home-pathway">
        <i class="fas fa-headphones" aria-hidden="true"></i><span><strong>Explore audiobook collections</strong><small>Focused titles or complete five-book bundles</small></span><i class="fas fa-arrow-right" aria-hidden="true"></i>
      </a>
      <a href="{{ route('subscription') }}" class="mf-home-pathway">
        <i class="fas fa-infinity" aria-hidden="true"></i><span><strong>Discover membership</strong><small>Explore the wider audio and wellness library</small></span><i class="fas fa-arrow-right" aria-hidden="true"></i>
      </a>
    </div>
  </div>
</nav>
<style>
.mf-home-pathways{padding:16px 0;background:#f6faf7;border-bottom:1px solid #dce8df}
.mf-home-pathways-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}
.mf-home-pathway{display:flex;align-items:center;gap:13px;padding:16px 18px;background:#fff;border:1px solid #d4e5d9;color:#194b3d;text-decoration:none;min-width:0}
.mf-home-pathway:hover{border-color:#268266;color:#155741}
.mf-home-pathway>i:first-child{font-size:1.3rem;color:#218366;width:28px;text-align:center;flex-shrink:0}
.mf-home-pathway>span{min-width:0;flex:1}
.mf-home-pathway strong,.mf-home-pathway small{display:block}
.mf-home-pathway small{margin-top:3px;color:#5c6d63;font-size:.81rem}
@media(max-width:767px){.mf-home-pathways-grid{grid-template-columns:1fr;gap:9px}.mf-home-pathway{padding:12px 15px}}
.mf-hero{position:relative;background:#064e3b;color:#fff;overflow:hidden}
.mf-hero-track{position:relative;height:clamp(445px,38vw,650px)}
.mf-hero-slide{position:absolute;inset:0;opacity:0;visibility:hidden;transition:opacity .7s ease,visibility .7s;pointer-events:none}
.mf-hero-slide.is-active{opacity:1;visibility:visible;pointer-events:auto}
.mf-hero-picture,.mf-hero-picture img,.mf-hero-shade{position:absolute;inset:0;width:100%;height:100%}
.mf-hero-picture img{object-fit:cover;object-position:center}
.mf-hero-shade{background:linear-gradient(90deg,rgba(1,50,42,.92),rgba(1,64,51,.78) 44%,rgba(0,63,55,.10) 100%)}
.mf-hero-inner{position:relative;height:100%;display:flex;align-items:center}
.mf-hero-copy{max-width:730px;padding:45px 0 75px;text-shadow:0 1px 10px rgba(0,0,0,.15)}
.mf-hero-eyebrow{font-size:.77rem;letter-spacing:.19em;font-weight:700;color:#a7f3d0;margin-bottom:18px}
.mf-hero-title{font-size:clamp(2.4rem,4.3vw,4.3rem);font-weight:800;line-height:1.13;letter-spacing:-.025em;margin-bottom:20px}
.mf-hero-title span{color:#2de4b2}
.mf-hero-intro{font-size:clamp(1.05rem,1.6vw,1.4rem);font-weight:650;line-height:1.5;margin-bottom:12px}
.mf-hero-detail{font-size:clamp(.92rem,1.2vw,1.09rem);line-height:1.55;color:#e2f4ef;margin-bottom:25px}
.mf-hero-actions{display:flex;gap:12px;flex-wrap:wrap}
.mf-hero-actions .btn{font-size:1rem;font-weight:600}
.mf-complete-links{position:absolute;inset:0;pointer-events:none}
.mf-complete-links a{position:absolute;top:70%;height:13%;width:19%;pointer-events:auto}
.mf-complete-links a:first-child{left:8%}
.mf-complete-links a:last-child{left:29%;width:28%}
.mf-hero-inner.mf-complete{pointer-events:none}
.mf-hero-inner.mf-complete a{pointer-events:auto}
.mf-hero-controls{position:absolute;bottom:16px;left:50%;transform:translateX(-50%);display:flex;align-items:center;gap:18px;z-index:3}
.mf-hero-arrow{background:rgba(0,0,0,.3);border:1px solid rgba(255,255,255,.6);color:#fff;border-radius:50%;width:34px;height:34px;font-size:1.5rem;line-height:1;cursor:pointer}
.mf-hero-dots{display:flex;gap:9px;align-items:center}
.mf-hero-dots button{width:10px;height:10px;border-radius:50%;border:1px solid #fff;background:transparent;padding:0;cursor:pointer}
.mf-hero-dots button.is-active{background:#fff;transform:scale(1.2)}
@media(max-width:767px){
.mf-complete-links a{top:80%;height:7%;width:78%!important;left:11%!important}
 .mf-complete-links a:last-child{top:89%}
 .mf-hero-track{height:clamp(580px,135vw,760px)}
 .mf-hero-picture img{object-position:center top}
 .mf-hero-shade{background:linear-gradient(180deg,rgba(0,50,43,.02) 0%,rgba(0,55,48,.15) 31%,rgba(0,52,45,.96) 67%,rgba(0,53,45,.98) 100%)}
 .mf-hero-inner{align-items:flex-end}
 .mf-hero-copy{padding:0 0 76px;max-width:100%}
 .mf-hero-eyebrow{font-size:.62rem;margin-bottom:9px}
 .mf-hero-title{font-size:clamp(1.95rem,8vw,2.85rem);margin-bottom:12px}
 .mf-hero-intro{font-size:1.03rem;line-height:1.4;margin-bottom:8px}
 .mf-hero-detail{font-size:.87rem;line-height:1.4;margin-bottom:16px}
 .mf-hero-actions{gap:8px}
 .mf-hero-actions .btn{width:100%;font-size:.9rem;padding:.55rem .75rem}
 .mf-hero-controls{bottom:17px}
}
@media(prefers-reduced-motion:reduce){.mf-hero-slide{transition:none}}
</style>
<script>
(function(){
 function initHero(){
  const root=document.querySelector('[data-mf-hero]');if(!root||root.dataset.mfReady||!root.querySelector('[data-mf-prev]'))return;
  root.dataset.mfReady='1';
  const slides=[...root.querySelectorAll('[data-mf-slide]')],dots=[...root.querySelectorAll('[data-mf-dot]')];
  let index=0,timer;
  function show(i){index=(i+slides.length)%slides.length;slides.forEach((s,n)=>{s.classList.toggle('is-active',n===index);s.setAttribute('aria-hidden',n===index?'false':'true')});dots.forEach((d,n)=>{d.classList.toggle('is-active',n===index);if(n===index)d.setAttribute('aria-current','true');else d.removeAttribute('aria-current')})}
  function stop(){clearInterval(timer)}
  function start(){stop();if(!window.matchMedia('(prefers-reduced-motion: reduce)').matches)timer=setInterval(()=>show(index+1),6500)}
  root.querySelector('[data-mf-prev]').addEventListener('click',()=>{show(index-1);start()});
  root.querySelector('[data-mf-next]').addEventListener('click',()=>{show(index+1);start()});
  dots.forEach((d,i)=>d.addEventListener('click',()=>{show(i);start()}));
  root.addEventListener('mouseenter',stop);root.addEventListener('mouseleave',start);
  root.addEventListener('focusin',stop);root.addEventListener('focusout',e=>{if(!root.contains(e.relatedTarget))start()});
  document.addEventListener('visibilitychange',()=>document.hidden?stop():start());
  start();
 }
 if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',initHero);else initHero();
 document.addEventListener('livewire:navigated',initHero);
})();
</script>

<!-- Categories Section -->
<section class="py-5 bg-light">
    <div class="container">
        <div class="text-center mb-5">
            <h2 class="display-5 fw-bold">Explore Our Categories</h2>
            <p class="lead text-muted">Choose from wellness audio, mind-training ebooks, audiobooks, and sound therapy tools</p>
        </div>
        <div class="row g-4">
            @foreach($categories as $category)
                @php
                    $categoryName = strtolower($category->name ?? '');
                    if (str_contains($categoryName, 'audio book')) {
                        $categoryImage = 'happiness.jpg';
                        $categoryIcon = 'fa-book-open';
                        $categoryTone = '#0f766e';
                    } elseif (str_contains($categoryName, 'tts') || str_contains($categoryName, 'affirm')) {
                        $categoryImage = 'motivation.jpg';
                        $categoryIcon = 'fa-microphone-alt';
                        $categoryTone = '#2563eb';
                    } elseif (str_contains($categoryName, 'sleep')) {
                        $categoryImage = 'relaxation.jpg';
                        $categoryIcon = 'fa-moon';
                        $categoryTone = '#0891b2';
                    } elseif (str_contains($categoryName, 'meditat')) {
                        $categoryImage = 'meditation.jpg';
                        $categoryIcon = 'fa-leaf';
                        $categoryTone = '#16a34a';
                    } elseif (str_contains($categoryName, 'binaural') || str_contains($categoryName, 'frequency') || str_contains($categoryName, 'solfeggio')) {
                        $categoryImage = 'wellness.jpg';
                        $categoryIcon = 'fa-wave-square';
                        $categoryTone = '#7c3aed';
                    } elseif (str_contains($categoryName, 'nature')) {
                        $categoryImage = 'resilience.jpg';
                        $categoryIcon = 'fa-tree';
                        $categoryTone = '#15803d';
                    } else {
                        $categoryImage = 'wellness.jpg';
                        $categoryIcon = 'fa-music';
                        $categoryTone = '#2563eb';
                    }

                    $categoryTitle = $category->name === 'TTS Affirmations' ? 'Mental Wellness Audio' : $category->name;
                    $categoryUrl = $category->name === 'TTS Affirmations'
                        ? (Route::has('audio.catalog') ? route('audio.catalog') : url('/mind-audio'))
                        : route('products', ['categoryId' => $category->id]);
                @endphp
                <div class="col-md-6 col-lg-4">
                    <div class="card h-100 border-0 shadow-sm category-card overflow-hidden">
                        <div class="position-relative">
                            <img src="{{ asset('images/categories/' . $categoryImage) }}" class="card-img-top" alt="{{ $categoryTitle }}" style="height: 170px; object-fit: cover;">
                            <div class="position-absolute top-0 start-0 w-100 h-100" style="background: linear-gradient(180deg, rgba(15,23,42,0.04), rgba(15,23,42,0.46));"></div>
                            <span class="position-absolute bottom-0 start-0 m-3 d-inline-flex align-items-center justify-content-center rounded-circle bg-white shadow-sm" style="width: 52px; height: 52px; color: {{ $categoryTone }};">
                                <i class="fas {{ $categoryIcon }} fa-lg"></i>
                            </span>
                        </div>
                        <div class="card-body p-4 d-flex flex-column">
                            <div class="d-flex justify-content-between align-items-start gap-3 mb-2">
                                <h5 class="card-title mb-0">{{ $categoryTitle }}</h5>
                                <span class="badge text-nowrap" style="background: rgba(22, 163, 74, 0.12); color: #15803d; border: 1px solid rgba(22, 163, 74, 0.18);">{{ $category->active_products_count }} tracks</span>
                            </div>
                            <p class="card-text text-muted flex-grow-1">{{ $category->description }}</p>
                            <a href="{{ $categoryUrl }}" class="btn btn-outline-primary align-self-start">
                                Explore {{ $categoryTitle }}
                            </a>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>

<!-- Featured Products Section -->
@if($featuredProducts->count() > 0)
<section class="py-5">
    <div class="container">
        <div class="text-center mb-5">
            <h2 class="display-5 fw-bold">Featured Tracks</h2>
            <p class="lead text-muted">Hand-picked audio, ebooks, and book bundles for daily mental fitness practice</p>
        </div>
        <div class="row g-4">
            @foreach($featuredProducts as $product)
                <div class="col-md-6 col-lg-3">
                    <div class="card h-100 product-card border-0 shadow-sm">
                        <div class="position-relative">
                            @if($product->productImageUrl('cover'))
                                <img src="{{ $product->productImageUrl('cover') }}" class="card-img-top" alt="{{ $product->name }}" style="height: 200px; object-fit: cover;">
                            @else
                                @php
                                    $catSlug = strtolower($product->category->name ?? $product->category ?? '');
                                    if (str_contains($catSlug, 'confidence') || str_contains($catSlug, 'hypnosis')) { $h_img = 'confidence.jpg'; }
                                    elseif (str_contains($catSlug, 'relax') || str_contains($catSlug, 'bliss') || str_contains($catSlug, 'sleep')) { $h_img = 'relaxation.jpg'; }
                                    elseif (str_contains($catSlug, 'motivat') || str_contains($catSlug, 'inspir') || str_contains($catSlug, 'quot')) { $h_img = 'motivation.jpg'; }
                                    elseif (str_contains($catSlug, 'happin') || str_contains($catSlug, 'positive') || str_contains($catSlug, 'attitude')) { $h_img = 'happiness.jpg'; }
                                    elseif (str_contains($catSlug, 'goal') || str_contains($catSlug, 'achiev') || str_contains($catSlug, 'time') || str_contains($catSlug, 'manage')) { $h_img = 'goals.jpg'; }
                                    elseif (str_contains($catSlug, 'resilien') || str_contains($catSlug, 'failure')) { $h_img = 'resilience.jpg'; }
                                    elseif (str_contains($catSlug, 'smok') || str_contains($catSlug, 'quit')) { $h_img = 'quit-smoking.jpg'; }
                                    elseif (str_contains($catSlug, 'meditat')) { $h_img = 'meditation.jpg'; }
                                    else { $h_img = 'wellness.jpg'; }
                                @endphp
                                <img src="{{ asset('images/categories/' . $h_img) }}" class="card-img-top" alt="{{ $product->name }}" style="height: 200px; object-fit: cover;">
                            @endif
                            
                            <span class="badge bg-warning position-absolute top-0 start-0 m-2">
                                <i class="fas fa-star me-1"></i>Featured
                            </span>

                            @if($product->hasDiscount())
                                <span class="badge bg-danger position-absolute top-0 end-0 m-2">
                                    -{{ $product->getDiscountPercentage() }}%
                                </span>
                            @endif
                        </div>

                        <div class="card-body d-flex flex-column">
                            <h6 class="card-title">{{ $product->name }}</h6>
                                    <p class="card-text text-muted small mb-2">
                                        {{ $product->category->name }}
                                        @if($product->isPdfOnlyBook())
                                            <span class="badge bg-danger ms-1">PDF</span>
                                        @elseif($product->isBookWithAudio())
                                            <span class="badge bg-info ms-1">Book + Audio</span>
                                        @endif
                                    </p>
                            
                            @if($product->short_description)
                                <p class="card-text small">{{ Str::limit($product->short_description, 60) }}</p>
                            @endif

                            <div class="mt-auto">
                                <div class="mb-2">
                                    @php
                                        $isIndia = session('user_currency') === 'INR';
                                        $pricing = $product->getStudentPriceData(auth()->user());
                                    @endphp
                                    @if($isIndia)
                                        @if($pricing['student_applied'] || ($pricing['final_inr'] < $pricing['base_inr']))
                                            <span class="h6 text-primary">&#8377;{{ number_format($pricing['final_inr'], 0) }}</span>
                                            <span class="text-muted text-decoration-line-through ms-1">&#8377;{{ number_format($pricing['base_inr'], 0) }}</span>
                                        @else
                                            <span class="h6 text-primary">&#8377;{{ number_format($pricing['final_inr'], 0) }}</span>
                                        @endif
                                    @else
                                        @if($pricing['student_applied'] || $product->hasDiscount())
                                            <span class="h6 text-primary">${{ number_format($pricing['final_usd'], 2) }}</span>
                                            <span class="text-muted text-decoration-line-through ms-1">${{ number_format($pricing['base_usd'], 2) }}</span>
                                        @else
                                            <span class="h6 text-primary">${{ number_format($pricing['final_usd'], 2) }}</span>
                                        @endif
                                    @endif
                                    @if($pricing['student_available'] && !$pricing['student_applied'])
                                        <div class="small text-info mt-1">Student pricing available</div>
                                    @elseif($pricing['student_applied'])
                                        <div class="small text-success mt-1">Student pricing applied</div>
                                    @endif
                                </div>

                                <div class="d-grid gap-2">
                                    @if($product->hasAudioPreviewSource())
                                        <button class="btn btn-outline-primary btn-sm" onclick="playPreview({{ $product->id }})">
                                            <i class="fas fa-play"></i> Preview
                                        </button>
                                    @endif
                                    <button class="btn btn-primary btn-sm" onclick="addToCart({{ $product->id }})">
                                        <i class="fas fa-cart-plus"></i> Add to Cart
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
        <div class="text-center mt-4">
            <a href="{{ route('products') }}" class="btn btn-primary btn-lg">View All Products</a>
        </div>
    </div>
</section>
@endif

<!-- New Releases: prefer local narration without duplicating titles -->
@php
 $homeIsIndia = session('user_currency') === 'INR';
 $preferredNarration = $homeIsIndia ? 'en-IN' : 'en-US';
 $editionProducts = $newProducts->filter(fn($p) => !empty($p->catalogue_key) && !$p->is_bundle);
 $editionKey = fn($p) => $p->catalogue_key ?: $p->slug;
 $preferredReleases = $editionProducts
     ->filter(fn($p) => strcasecmp($p->edition_language ?? '', $preferredNarration) === 0)
     ->unique($editionKey)->take(4)->values();
 $hindiReleases = $homeIsIndia ? $newProducts
     ->filter(fn($p) => in_array(strtolower($p->edition_language ?? ''), ['hi','hi-in','hindi'], true))
     ->unique($editionKey)->take(4)->values() : collect();
 $otherReleases = $editionProducts
     ->reject(fn($p) => strcasecmp($p->edition_language ?? '', $preferredNarration) === 0
         || ($homeIsIndia && in_array(strtolower($p->edition_language ?? ''), ['hi','hi-in','hindi'], true)))
     ->unique($editionKey)->take(8)->values();
 $displayReleases = $preferredReleases->isNotEmpty() ? $preferredReleases : $newProducts->unique($editionKey)->take(4)->values();
@endphp
@if($displayReleases->isNotEmpty())
<section class="py-5 mf-new-releases" id="new-releases" style="background:#f5f8f6">
 <div class="container">
  <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
   <div><div class="small fw-bold text-success text-uppercase mb-2" style="letter-spacing:.12em">Fresh listening</div>
    <h2 class="display-6 fw-bold mb-2">New Releases</h2>
    <p class="text-muted mb-0">Discover a new idea to practise, one audiobook at a time. {{ $homeIsIndia ? 'Featuring Indian English narration.' : 'Featuring US English narration.' }}</p></div>
   <a href="{{ route('audiobooks.index') }}" class="btn btn-outline-success">Explore collections <i class="fas fa-arrow-right ms-1"></i></a>
  </div>
  <div class="row g-3 g-lg-4">
   @foreach($displayReleases as $product)
    @php
     $isIndia = session('user_currency') === 'INR';
     $isAudioBook = (bool) ($product->catalogue_key ?? false);
     $fallbackArt = asset('images/audiobook-covers/art-'.(($loop->index % 6)+1).'.webp');
     $artUrl = $isAudioBook ? $fallbackArt : ($product->productImageUrl('cover') ?: asset('images/categories/wellness.jpg'));
     $priceData = $product->getStudentPriceData(auth()->user());
     $price = $priceData[$isIndia ? 'final_inr' : 'final_usd'];
     $regular = $priceData[$isIndia ? 'base_inr' : 'base_usd'];
     $symbol = $isIndia ? '₹' : '$';
     $decimals = $isIndia ? 0 : 2;
    @endphp
    <div class="col-sm-6 col-lg-3">
     <article class="mf-release-card h-100">
      <a class="mf-release-art" href="{{ route('products.show',$product->slug) }}" aria-label="View {{ $product->name }}">
       <img src="{{ $artUrl }}" alt="{{ $product->name }}" loading="lazy" width="640" height="400">
       <span class="mf-release-tag">New</span>
      </a>
      <div class="mf-release-body">
       <div class="small text-muted mb-2">{{ $product->category->name ?? 'Mental fitness audio' }}</div>
       <h3 class="h6 fw-bold mb-3"><a class="text-decoration-none text-dark" href="{{ route('products.show',$product->slug) }}">{{ $product->name }}</a></h3>
       <div class="mt-auto">
        <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
         <strong class="fs-5" style="color:#146443">{{ $symbol }}{{ number_format($price,$decimals) }}</strong>
         @if($regular > $price)<del class="small text-muted">{{ $symbol }}{{ number_format($regular,$decimals) }}</del>@endif
         <span class="small text-muted">One-time purchase</span>
        </div>
        <a class="btn btn-success w-100" href="{{ route('products.show',$product->slug) }}">View audiobook <i class="fas fa-arrow-right ms-1"></i></a>
       </div>
      </div>
     </article>
    </div>
   @endforeach
  </div>
  @if($hindiReleases->isNotEmpty())
  <div class="mt-5 pt-3 border-top">
   <h3 class="h4 fw-bold mb-2">हिन्दी में सुनें · Hindi Audiobooks</h3>
   <p class="text-muted">Prefer Hindi? Explore these editions separately.</p>
   <div class="row g-3">
    @foreach($hindiReleases as $hindiBook)
     <div class="col-sm-6 col-lg-3"><a class="mf-edition-link" href="{{ route('products.show',$hindiBook->slug) }}"><i class="fas fa-headphones me-2" aria-hidden="true"></i><span>{{ $hindiBook->display_title ?: $hindiBook->name }}</span><i class="fas fa-arrow-right ms-auto" aria-hidden="true"></i></a></div>
    @endforeach
   </div>
  </div>
  @endif
  @if($otherReleases->isNotEmpty())
  <details class="mf-alt-editions mt-4">
   <summary class="btn btn-outline-success">{{ $homeIsIndia ? 'Looking for English (US) narration?' : 'Looking for English (India) narration?' }} <i class="fas fa-chevron-down ms-1" aria-hidden="true"></i></summary>
   <div class="row g-3 mt-2">
    @foreach($otherReleases as $alternateBook)
     <div class="col-sm-6 col-lg-3"><a class="mf-edition-link" href="{{ route('products.show',$alternateBook->slug) }}"><span>{{ $alternateBook->display_title ?: $alternateBook->name }}</span><i class="fas fa-arrow-right ms-auto" aria-hidden="true"></i></a></div>
    @endforeach
   </div>
  </details>
  @endif
 </div>
</section>
<style>
.mf-new-releases .mf-edition-link{display:flex;align-items:center;gap:8px;height:100%;padding:14px;border:1px solid #d7e8dc;background:#fff;text-decoration:none;color:#225d47;font-weight:650}
.mf-new-releases .mf-edition-link:hover{background:#ecf7ef}
.mf-new-releases .mf-alt-editions summary{list-style:none;cursor:pointer;display:inline-block}
.mf-new-releases .mf-alt-editions summary::-webkit-details-marker{display:none}
.mf-new-releases .mf-release-card{display:flex;flex-direction:column;background:white;border:1px solid #dde8e1;overflow:hidden}
.mf-new-releases .mf-release-art{position:relative;display:block;aspect-ratio:4/3;background:#e7eee8;overflow:hidden}
.mf-new-releases .mf-release-art img{width:100%;height:100%;object-fit:contain;display:block}
.mf-new-releases .mf-release-tag{position:absolute;left:12px;top:12px;padding:5px 12px;background:#177b54;color:#fff;font-size:.76rem;font-weight:750}
.mf-new-releases .mf-release-body{display:flex;flex-direction:column;flex:1;padding:18px}
.mf-new-releases .mf-release-body h3{line-height:1.4}
@media(max-width:575px){.mf-new-releases .mf-release-art{aspect-ratio:4/3}.mf-new-releases .mf-release-body{padding:16px}}
</style>
@endif

<!-- Subscription discovery: canonical plan details are maintained on the membership page -->
<section id="subscription" class="py-5" style="background:#182f34;color:white">
 <div class="container d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-4">
  <div>
   <div class="small text-uppercase fw-bold mb-2" style="color:#bfe5d6;letter-spacing:.12em">More ways to practise</div>
   <h2 class="h2 fw-bold mb-2 text-white">Explore the full Mental Fitness library</h2>
   <p class="mb-0" style="color:#e0eeea;max-width:700px">Enjoy eligible audiobooks, guided audio, affirmations and music through membership. Or choose individual titles above with a one-time purchase.</p>
  </div>
  <a class="btn btn-light btn-lg flex-shrink-0" href="{{ route('subscription') }}">Explore membership plans <i class="fas fa-arrow-right ms-1"></i></a>
 </div>
</section>

<!-- About Section -->
<section id="about" class="py-5">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-6">
                <h2 class="display-5 fw-bold mb-4">About Mental Fitness Store</h2>
                <p class="lead">Mental Fitness Store is built around one simple idea from <strong>Practicing Happiness</strong>: happiness becomes stronger when you practice it every day.</p>
                <p>Our ebook, audiobook, affirmations, meditation audio, and sleep support tracks are created to help you train attention, build emotional resilience, and return to positive self-talk in practical daily moments.</p>
                <div class="row mt-4">
                    <div class="col-sm-6">
                        <div class="d-flex align-items-center mb-3">
                            <i class="fas fa-award fa-2x text-primary me-3"></i>
                            <div>
                                <h6 class="mb-0">Daily Practice</h6>
                                <small class="text-muted">Book-led mind training</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <div class="d-flex align-items-center mb-3">
                            <i class="fas fa-brain fa-2x text-success me-3"></i>
                            <div>
                                <h6 class="mb-0">Resilience Focused</h6>
                                <small class="text-muted">Positive self-talk tools</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-6 text-center">
                <div class="about-image">
                    <i class="fas fa-headphones fa-10x text-primary opacity-25"></i>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Audio Preview Modal -->
<div class="modal fade" id="previewModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Audio Preview</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body text-center">
                <div id="audioPlayerContainer">
                    <p>Loading preview...</p>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
function playPreview(productId) {
    const modal = new bootstrap.Modal(document.getElementById('previewModal'));
    modal.show();
    
    fetch('/audio/preview-url', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
        },
        body: JSON.stringify({
            product_id: productId
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.preview_url) {
            document.getElementById('audioPlayerContainer').innerHTML = `
                <audio controls autoplay style="width: 100%;">
                    <source src="${data.preview_url}" type="audio/mpeg">
                    Your browser does not support the audio element.
                </audio>
                <p class="mt-2 text-muted">Preview Duration: ${data.duration} seconds</p>
            `;
        } else {
            document.getElementById('audioPlayerContainer').innerHTML = `
                <p class="text-danger">Preview not available</p>
            `;
        }
    })
    .catch(error => {
        document.getElementById('audioPlayerContainer').innerHTML = `
            <p class="text-danger">Error loading preview</p>
        `;
    });
}

function addToCart(productId) {
    fetch('/cart/add', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
        },
        body: JSON.stringify({ product_id: productId })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showCartToast(data.message || 'Product added to cart!');
        } else {
            showCartToast(data.message || 'Please log in to add items to cart.', true);
        }
    })
    .catch(() => showCartToast('Please log in to add items to cart.', true));
}

function showCartToast(message, isError = false) {
    const existing = document.getElementById('cartToastBar');
    if (existing) existing.remove();
    const bar = document.createElement('div');
    bar.id = 'cartToastBar';
    bar.style.cssText = 'position:fixed;bottom:24px;right:24px;z-index:9999;min-width:280px;';
    bar.innerHTML = `<div class="alert ${isError ? 'alert-warning' : 'alert-success'} shadow d-flex align-items-center gap-3 mb-0">
        <i class="fas ${isError ? 'fa-exclamation-circle' : 'fa-check-circle'} fa-lg"></i>
        <div class="flex-grow-1">${message}</div>
        ${!isError ? '<a href="/cart" class="btn btn-sm btn-success">View Cart &rarr;</a>' : '<a href="/login" class="btn btn-sm btn-primary">Login</a>'}
    </div>`;
    document.body.appendChild(bar);
    setTimeout(() => { if (bar.parentNode) bar.remove(); }, 5000);
}
</script>
@endpush

<style>
.hero-section {
    min-height: 60vh;
}

.category-card:hover {
    transform: translateY(-5px);
    transition: transform 0.3s ease;
}

.product-card:hover {
    transform: translateY(-3px);
    transition: transform 0.2s ease;
}

.text-purple {
    color: #6f42c1 !important;
}

.toast-notification {
    position: fixed;
    top: 20px;
    right: 20px;
    background: #28a745;
    color: white;
    padding: 15px 20px;
    border-radius: 5px;
    z-index: 1050;
    animation: slideIn 0.3s ease;
}

@keyframes slideIn {
    from { transform: translateX(100%); }
    to { transform: translateX(0); }
}
</style>
</div>
