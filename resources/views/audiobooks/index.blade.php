@extends('layouts.app-frontend')
@section('title','Audiobook Collections | Mental Fitness Lab')
@section('description', 'Explore Mental Fitness Lab audiobook collections covering happiness, confidence, personal growth, calmness, willpower and motivation.')
@section('structured_data')
<script type="application/ld+json">{!! app(\App\Services\StorefrontSeoSchema::class)->encode(app(\App\Services\StorefrontSeoSchema::class)->index($collections)) !!}</script>
@endsection
@section('content')
@include('audiobooks.styles')
<div class="container py-5 mf-collections">
 <div class="mf-image-slider" data-mf-slider aria-label="Discover Mental Fitness audiobooks">
  @foreach([1,2,3,4] as $number)
   <div class="mf-image-slide {{ $loop->first ? 'active':'' }}"><a href="#collections" aria-label="Explore audiobook collections"><img src="{{ asset('images/audiobook-sliders/slide-'.$number.'.webp') }}" alt="Mental Fitness audiobook discovery — featured slide {{ $number }}" width="1672" height="941" @if($loop->first) fetchpriority="high" @else loading="lazy" @endif></a></div>
  @endforeach
  <div class="mf-image-controls" aria-label="Choose banner">@foreach([1,2,3,4] as $number)<button type="button" class="{{ $loop->first?'active':'' }}" aria-label="View banner {{ $number }}" aria-pressed="{{ $loop->first?'true':'false' }}"></button>@endforeach</div>
 </div>
 <div class="text-center mb-4"><div class="eyebrow">Explore what matters to you</div><h2 class="display-6 fw-bold mt-2">Choose a direction. Start at your own pace.</h2><p class="text-muted">Four collections · Five focused audiobooks in each · English India and English US narration</p></div>
 <div class="row g-4" id="collections">
 @foreach($collections as $collection)
 <div class="col-md-6"><article class="mf-card">
  <div class="mf-cover">
   <img src="{{ asset('images/collection-covers/collection-'.($loop->index % 4 + 1).'.webp') }}" alt="" width="640" height="400" loading="lazy">
   <span>{{ $collection->name }}</span></div>
  <div class="eyebrow mb-2">Collection {{ $loop->iteration }} · {{ $collection->products->count() }} audiobooks</div>
  <h2 class="fw-bold">{{ $collection->name }}</h2><p>{{ $collection->tagline }}</p>
  <ul>@foreach($collection->products as $book)<li>{{ $book->display_title }}</li>@endforeach</ul>
  <div class="mt-auto pt-3"><a class="mf-outline" href="{{ route('audiobooks.collection',$collection->slug) }}">Explore these audiobooks →</a></div>
 </article></div>
 @endforeach
 </div>
 <section class="mf-panel mf-section text-center"><div class="eyebrow">No pressure. A useful beginning.</div><h2 class="h2 fw-bold mt-3">You don't need to change everything today.</h2><p class="mx-auto" style="max-width:680px">Listen to a preview, choose a single topic that connects with you, and return whenever you want to practise again.</p><a href="#collections" class="mf-outline">Find a starting point ↑</a></section>
</div>
@include('audiobooks.slider-script')
@endsection
