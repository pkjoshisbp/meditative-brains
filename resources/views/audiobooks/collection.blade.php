@extends('layouts.app-frontend')
@section('title',$collection->name.' | Audiobook Collection')
@section('description', $collection->meta_description ?: $collection->description ?: $collection->tagline)
@section('canonical', route('audiobooks.collection', ['slug' => $collection->slug, 'edition' => $edition]))
@section('structured_data')
<script type="application/ld+json">{!! app(\App\Services\StorefrontSeoSchema::class)->encode(app(\App\Services\StorefrontSeoSchema::class)->collection($collection, $books, $bundle, route('audiobooks.collection', ['slug' => $collection->slug, 'edition' => $edition]))) !!}</script>
@endsection
@section('content')
@include('audiobooks.styles')
<div class="container py-5 mf-collections">
@php
 $bundlePrice = null;
 if ($bundle && $bundle->canBePurchased()) {
   $bp = app(\App\Services\StudentPricingService::class)->forRegularProduct($bundle,auth()->user());
   $localInr = session('user_currency') === 'INR';
   $bundlePrice = ($localInr ? '₹' : '$').number_format($bp[$localInr ? 'final_inr' : 'final_usd'],$localInr ? 0 : 2);
 }
@endphp

<a href="{{ route('audiobooks.index') }}" class="text-muted text-decoration-none">← All audiobook collections</a>
@if($collection->slug === 'confidence-personal-growth')
 <div class="mf-image-slider mt-4" data-mf-slider aria-label="Confidence and Personal Growth highlights">
 @foreach([6,7] as $number)
 <div class="mf-image-slide {{ $loop->first?'active':'' }}"><a href="#collection-titles" aria-label="Explore Confidence and Personal Growth titles"><img src="{{ asset('images/audiobook-sliders/slide-'.$number.'.webp') }}" alt="Confidence and personal growth banner {{ $loop->iteration }}" width="1672" height="941" @if($loop->first) fetchpriority="high" @else loading="lazy" @endif></a></div>
 @endforeach
 <div class="mf-image-controls" aria-label="Choose banner">@foreach([6,7] as $number)<button type="button" class="{{ $loop->first?'active':'' }}" aria-label="View banner {{ $loop->iteration }}" aria-pressed="{{ $loop->first?'true':'false' }}"></button>@endforeach</div>
 </div>
@else
<header class="mf-hero my-4 mf-hero-with-image">
 @php
 $heroIndex = (abs(crc32($collection->slug)) % 4) + 1;
@endphp
 <div class="mf-hero-photo" aria-hidden="true"><img src="{{ asset('images/collection-covers/collection-'.$heroIndex.'.webp') }}" alt="" width="960" height="720" fetchpriority="high"></div>
 <div class="mf-slides" id="collection-slides">
 <div class="mf-slide active"><div class="eyebrow">A collection for your next step</div><h1 class="my-3">{{ $collection->name }}</h1><p>{{ $collection->tagline }}</p></div>
 <div class="mf-slide"><div class="eyebrow">Small steps. Meaningful practice.</div><h1 class="my-3">You can begin exactly where you are.</h1><p>{{ $collection->description }}</p></div>
 <div class="mf-slide"><div class="eyebrow">Five independent audiobooks</div><h1 class="my-3">One useful idea can change your next response.</h1><p>Listen to a sample, discover the chapters, or explore the full five-title collection.</p></div>
 </div>
 @if($bundlePrice)<p class="fw-bold fs-4 mb-2" style="color:#fff">Complete collection {{ $bundlePrice }}</p>@endif
 <div class="d-flex flex-wrap gap-3 align-items-center"><a class="mf-action" href="{{ $bundle ? '#complete-bundle' : '#collection-titles' }}">Get all five{{ $bundlePrice ? ' · '.$bundlePrice : '' }}</a><a class="text-white fw-bold" href="#collection-titles">Explore individual audiobooks →</a></div>
 <div class="mf-dots" aria-label="Collection highlights"><button class="active" aria-label="Slide 1" type="button"></button><button aria-label="Slide 2" type="button"></button><button aria-label="Slide 3" type="button"></button></div>
</header>
@endif

@php
 $reflectionKey = str_contains($collection->slug, 'confidence') ? 'confidence' : (str_contains($collection->slug, 'success') || str_contains($collection->slug, 'motivation') ? 'success' : (str_contains($collection->slug, 'happiness') ? 'happiness' : null));
@endphp
@if($reflectionKey) @include('partials.reflective-journey', ['reflectionKey' => $reflectionKey]) @endif
@if($bundle)<section class="mf-panel mf-dark mf-section" id="complete-bundle"><div class="row g-4 align-items-center"><div class="col-lg-7"><div class="eyebrow" style="color:#c1e5d5">The complete collection</div><h2 class="display-6 fw-bold mt-2">All five. One place to return to.</h2><p>Choose the full set when you want the freedom to explore different topics at your own pace.</p><ol>@foreach($bundle->bundleItems as $included)<li class="mb-1">{{ $included->display_title }}</li>@endforeach</ol></div><div class="col-lg-5"><div class="mf-preview text-dark"><h3 class="h5 fw-bold">Your complete audiobook bundle</h3>@include('audiobooks.purchase',['product'=>$bundle])</div></div></div></section>@endif
<section id="collection-titles" class="mf-section"><div class="eyebrow">Prefer just one? Choose an individual audiobook</div><h2 class="h2 fw-bold mb-4">Explore individual titles</h2><div class="row g-4">
@foreach($books as $book)
<div class="col-md-6 col-xl-4"><article class="mf-card">
 @php($coverImage = $book->getFirstMediaUrl('images') ?: null)
 <div class="mf-cover">
  <img src="{{ $coverImage ?: asset('images/collection-covers/collection-'.($loop->index % 4 + 1).'.webp') }}" alt="" loading="lazy" width="960" height="720">
  <span>{{ $book->display_title }}</span>
 </div>
 <div class="eyebrow">Audiobook {{ $loop->iteration }}</div><h2 class="h4 fw-bold mt-2">{{ $book->display_title }}</h2>
 <p>{{ $book->short_description }}</p><span class="mf-pill">Guided listening</span>
 <div class="mt-auto pt-3"><a class="mf-outline" href="{{ route('audiobooks.book',['key'=>$book->catalogue_key,'edition'=>$edition]) }}">Discover this audiobook →</a></div>
</article></div>
@endforeach
</div></section>

<div class="text-center mb-4"><p class="text-muted">Your purchased audiobooks are available in your customer library or the Mental Fitness app.</p></div>
<div class="text-center mb-4"><p class="text-muted mb-2">Also available in {{ $edition === 'en-IN' ? 'English (US)' : 'English (India)' }} narration.</p><a class="btn btn-outline-secondary" href="{{ route('audiobooks.collection',['slug'=>$collection->slug,'edition'=>$edition === 'en-IN' ? 'en-US' : 'en-IN']) }}">View alternative narration</a></div>
</div>
<script>
(()=>{const root=document.querySelector('#collection-slides');if(!root)return;const slides=[...root.querySelectorAll('.mf-slide')],dots=[...document.querySelectorAll('.mf-dots button')];let active=0;const show=n=>{active=n;slides.forEach((s,i)=>s.classList.toggle('active',i===n));dots.forEach((d,i)=>d.classList.toggle('active',i===n))};dots.forEach((d,i)=>d.addEventListener('click',()=>show(i)));if(!matchMedia('(prefers-reduced-motion: reduce)').matches)setInterval(()=>{if(!document.hidden)show((active+1)%slides.length)},6500)})();
</script>
@include('audiobooks.slider-script')
@endsection
