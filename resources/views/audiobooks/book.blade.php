@extends('layouts.app-frontend')
@section('title',$product->display_title.' | Audiobook')
@section('description', $product->short_description ?: $product->description)
@section('canonical', route('audiobooks.book', ['key' => $product->catalogue_key, 'edition' => $edition]))
@section('structured_data')
<script type="application/ld+json">{!! app(\App\Services\StorefrontSeoSchema::class)->encode(app(\App\Services\StorefrontSeoSchema::class)->book($product, route('audiobooks.book', ['key' => $product->catalogue_key, 'edition' => $edition]))) !!}</script>
@endsection
@section('content')
@include('audiobooks.styles')
@php
 $inr = session('user_currency') === 'INR';
 $bookPrice = null;
 if ($product->canBePurchased()) {
   $priceData = app(\App\Services\StudentPricingService::class)->forRegularProduct($product,auth()->user());
   $bookPrice = ($inr ? '₹' : '$').number_format($priceData[$inr ? 'final_inr' : 'final_usd'],$inr ? 0 : 2);
 }
@endphp
<div class="container py-5 mf-collections" style="max-width:1140px">
 <a href="{{ route('audiobooks.collection',['slug'=>$product->category->slug,'edition'=>$edition]) }}" class="text-muted text-decoration-none">← {{ $product->category->name }}</a>
 <header class="mf-hero my-4"><div class="row align-items-center g-4"><div class="col-lg-8"><div class="eyebrow mb-3">{{ $product->editionLabel() }} · By Pawan Joshi</div><h1>{{ $product->display_title }}</h1><p class="lead mt-4">{{ $product->short_description }}</p>@if($bookPrice)<p class="fs-4 fw-bold text-white mt-3 mb-2">{{ $bookPrice }} · One-time purchase</p>@endif
<div class="d-flex flex-wrap align-items-center gap-3"><a href="#buy-audiobook" class="mf-action mt-2">Buy Now{{ $bookPrice ? ' · '.$bookPrice : '' }}</a><a href="#listen-preview" class="text-white fw-bold">Listen to a sample ↓</a></div></div><div class="col-lg-4"><div class="mf-cover h-100" style="min-height:245px"><img src="{{ $product->productImageUrl() ?: asset('images/audiobook-covers/art-'.((crc32($product->catalogue_key) % 6)+1).'.webp') }}" alt="" width="640" height="400"><span style="font-size:1.7rem">{{ $product->display_title }}</span></div></div></div></header>
@php
 $bookTitle = strtolower($product->display_title);
 $reflectionKey = str_contains($bookTitle, 'patience') ? 'patience' : (str_contains($bookTitle, 'anger') ? 'anger' : (str_contains($bookTitle, 'procrastinat') || str_contains($bookTitle, 'discipline') || str_contains($bookTitle, 'focus') || str_contains($bookTitle, 'motivat') || str_contains($bookTitle, 'success') ? 'success' : (str_contains($bookTitle, 'confidence') || str_contains($bookTitle, 'doubt') || str_contains($bookTitle, 'self-worth') || str_contains($bookTitle, 'courage') || str_contains($bookTitle, 'failure') ? 'confidence' : (str_contains($bookTitle, 'calm') || str_contains($bookTitle, 'peace') ? 'calm' : (str_contains($bookTitle, 'happiness') ? 'happiness' : null)))));
@endphp
@if($reflectionKey) @include('partials.reflective-journey', ['reflectionKey' => $reflectionKey, 'reflectionCompact' => true]) @endif
 <div class="row g-4 mf-section">
  <div class="col-lg-7"><div class="eyebrow">Made for real life</div><h2 class="h2 fw-bold mt-2">A small beginning can be surprisingly powerful.</h2><p class="lead">{{ $product->description }}</p><div class="mt-3"><span class="mf-pill">Practical examples</span><span class="mf-pill">Reflection and exercises</span><span class="mf-pill">{{ $product->editionLabel() }}</span></div></div>
  <div class="col-lg-5" id="buy-audiobook" style="scroll-margin-top:85px"><div class="mf-panel h-100"><h2 class="h4 fw-bold">Make this your next listen</h2><p>Choose this audiobook on its own, or explore the full collection.</p>@include('audiobooks.purchase',['product'=>$product])</div></div>
 </div>
 @if($product->canBePurchased() && ($preview=$product->resolvePreviewUrl()))
 <section class="mf-preview mf-section" id="listen-preview"><div class="eyebrow">Hear it for yourself</div><h2 class="h3 fw-bold mt-2">Take a moment. Press play.</h2><p class="text-muted">Listen to a short free sample before deciding whether this audiobook is right for you.</p><audio controls preload="metadata" src="{{ $preview }}"></audio></section>
 @endif
 <section class="mf-section"><div class="row g-4"><div class="col-lg-8"><div class="eyebrow">Look inside</div><h2 class="h2 fw-bold mt-2 mb-4">What you'll explore, chapter by chapter</h2><ol class="chapter-list">@foreach($product->linkedAudiobook?->chapters->sortBy('chapter_number') ?? [] as $chapter)<li>{{ $chapter->title }}</li>@endforeach</ol></div></div></section>
 <section class="mf-panel mf-dark mf-section text-center"><h2 class="h2 fw-bold">Looking for more than one starting point?</h2><p>Explore the complete five-audiobook collection and choose the topic that suits your day.</p><a class="mf-action" href="{{ route('audiobooks.collection',['slug'=>$product->category->slug,'edition'=>$edition]) }}">Explore the complete collection →</a></section>
<div class="text-center mb-4 mt-4"><p class="text-muted">Also available in {{ $edition === 'en-IN' ? 'English (US)' : 'English (India)' }} narration.</p><a class="btn btn-outline-secondary" href="{{ route('audiobooks.book',['key'=>$product->catalogue_key,'edition'=>$edition === 'en-IN' ? 'en-US' : 'en-IN']) }}">View alternative narration</a></div>
</div>
@endsection
