@extends('layouts.app-frontend')
@section('title', 'Mental Fitness Audiobooks | Confidence, Calmness & Personal Growth')
@section('description', 'Explore the Mental Fitness Lab audiobook collection for confidence, calmness, happiness and personal growth. Begin with an educational video and listen to real audiobook samples.')
@section('keywords', 'mental fitness audiobooks, positive thinking, confidence, calmness, emotional balance, practicing happiness')
@section('content')
@php
    $isIndia = session('user_currency') === 'INR';
    $discoveryVideo = 'mental-fitness-general-ryan-20261119.mp4';
@endphp
<style>
.mfd{background:#f5f8f5;color:#163e34;padding:35px 0 80px}
.mfd h1{font-size:clamp(2.2rem,4vw,3.5rem);line-height:1.1;font-weight:800;color:#143d32;letter-spacing:-.03em}
.mfd h2{font-size:clamp(1.45rem,2.2vw,2rem);font-weight:800;color:#143d32}
.mfd .mfd-lead{font-size:1.1rem;line-height:1.7;color:#395b50;max-width:820px}
.mfd .mfd-eyebrow{text-transform:uppercase;letter-spacing:.14em;color:#258068;font-size:.78rem;font-weight:800;margin-bottom:13px}
.mfd .mfd-hero{padding:30px 0 24px}
.mfd .mfd-player-shell{max-width:880px;margin:0 auto;background:#fff;border:1px solid #d5e4d9;box-shadow:0 12px 36px #133c2e14;padding:18px}
.mfd .mfd-player{display:block;width:100%;aspect-ratio:16/9;background:#0d382b;object-fit:contain}
.mfd .mfd-btn{display:inline-flex;align-items:center;justify-content:center;gap:9px;padding:14px 22px;background:#176349;color:#fff!important;font-size:1rem;font-weight:750;text-decoration:none!important;border:0;cursor:pointer}
.mfd .mfd-btn.alt{background:transparent;border:1px solid #176349;color:#176349!important}
.mfd .mfd-watch{width:100%;margin-top:13px}
.mfd .mfd-summary{color:#4e7063;line-height:1.7}
.mfd .mfd-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:17px;margin-top:25px}
.mfd .mfd-collection{background:#fff;border:1px solid #dce6df;padding:25px}
.mfd .mfd-collection h3{font-size:1.13rem;font-weight:800;margin-bottom:12px;color:#184939}
.mfd .mfd-collection ul{padding-left:21px;line-height:1.8;color:#37594e}
.mfd .mfd-collection li a{color:#275c4d;text-decoration:underline;text-underline-offset:3px}
.mfd .mfd-collection .mfd-link{color:#156048;font-weight:750}
.mfd .mfd-closing{background:#e5f0e8;padding:30px;margin-top:34px}
@media(max-width:767px){.mfd .mfd-player{aspect-ratio:9/16;max-height:70dvh}.mfd{padding:14px 0 75px}.mfd .mfd-hero{padding:20px 0}.mfd .mfd-player-shell{padding:8px}.mfd .mfd-grid{grid-template-columns:1fr;gap:12px}.mfd .mfd-collection{padding:18px}.mfd .mfd-btn{width:100%;margin-bottom:8px}.mfd .mfd-closing{padding:19px}}
</style>
<main class="mfd">
  <section class="container mfd-hero">
    <div class="mfd-eyebrow">Mental Fitness Lab · Guided audiobooks for real life</div>
    <h1>What if a better life starts<br>with a different approach?</h1>
    <p class="mfd-lead mt-3">Happiness often grows from confidence, calmness, purpose, emotional balance and healthier relationships. Just as we train our bodies, we can practise habits that support a healthier mind.</p>
    <div class="row align-items-center gy-3 mt-3">
      <div class="col-lg-8">
        <div class="mfd-player-shell">
          <h2 class="h5 mb-2">The Life We Keep Waiting For — watch and listen</h2>
          <p class="small text-muted mb-2">A 9-minute educational reflection, narrated by Ryan in US English — the voice of our US audiobook edition. No sign-up required.</p>
          <video class="mfd-player" id="mfd-discovery-video" controls playsinline preload="metadata" poster="{{ asset('videos/mental-fitness-general-ryan-20261119-poster.jpg') }}">
            <source media="(max-width: 767px)" src="{{ asset('videos/mental-fitness-general-ryan-mobile-20261119.mp4') }}" type="video/mp4">
            <source src="{{ asset('videos/'.$discoveryVideo) }}" type="video/mp4">
            Your browser does not support video playback.
          </video>
          <button class="mfd-btn mfd-watch" id="mfd-start-video" type="button"><i class="fas fa-play"></i> Watch the full educational video</button>
        </div>
      </div>
      <div class="col-lg-4">
        <h2>Begin with what matters to you</h2>
        <p class="mfd-summary">Build confidence. Find peace. Manage worry and anger. Strengthen patience and relationships. Our growing audiobook library offers small, practical steps you can revisit whenever you need them.</p>
        <a class="mfd-btn" href="#mfd-collections" data-mfd-cta="collections">Explore audiobook collections</a>
        <a class="mfd-btn alt mt-2" href="{{ route('practicing-happiness.landing') }}" data-mfd-cta="happiness">Start with Practicing Happiness</a>
      </div>
    </div>
  </section>

  <section class="container pt-4" id="mfd-collections">
    <div class="mfd-eyebrow">Explore your interests</div>
    <h2>Practical audiobooks for different parts of life</h2>
    <p class="mfd-summary">Choose a subject that speaks to you. New titles are added as the collection grows.</p>
    <div class="mfd-grid">
      @foreach($collections as $collection)
        <article class="mfd-collection">
          <h3>{{ $collection->name }}</h3>
          <ul>
            @foreach($collection->products->take(6) as $product)
              <li><a href="{{ route('audiobooks.book', ['key'=>$product->catalogue_key, 'edition'=>$edition]) }}">{{ $product->name }}</a></li>
            @endforeach
          </ul>
          <a class="mfd-link" href="{{ route('audiobooks.collection', ['slug'=>$collection->slug,'edition'=>$edition]) }}" data-mfd-cta="collection">Explore this collection</a>
        </article>
      @endforeach
    </div>
    <div class="mfd-closing">
      <h2>Small steps. Consistent practice.</h2>
      <p class="mfd-summary">Meaningful personal growth takes time. Listen while you walk, travel or relax, and take useful ideas into everyday life. Listen to an actual audiobook excerpt and see what connects with you.</p>
      <a class="mfd-btn" href="{{ route('audiobooks.index') }}" data-mfd-cta="all">Browse all audiobooks</a>
    </div>
  </section>
</main>
<script>
document.addEventListener('DOMContentLoaded', () => {
  const player = document.querySelector('#mfd-discovery-video');
  const btn = document.querySelector('#mfd-start-video');
  if (!player) return;
  let tracked = false;
  const fired = new Set();
  btn?.addEventListener('click', () => player.play().catch(() => {}));
  player.addEventListener('playing', () => {
    if (!tracked) { tracked = true; window.mfTrack?.('VideoPreviewPlay', {properties:{format:'mental_fitness_intro'}}); }
    if (btn) btn.hidden = true;
  });
  player.addEventListener('timeupdate', () => {
    if (!tracked || !Number.isFinite(player.duration) || !player.duration) return;
    const progress = player.currentTime / player.duration;
    [['VideoPreviewQuarter',.25],['VideoPreviewHalf',.5],['VideoPreviewThreeQuarter',.75],['VideoPreviewComplete',.95]]
      .forEach(([event, threshold]) => {
        if (progress >= threshold && !fired.has(event)) {
          fired.add(event);
          window.mfTrack?.(event,{properties:{format:'mental_fitness_intro'}});
        }
      });
  });
  player.addEventListener('ended', () => { if (btn) {btn.hidden=false;btn.textContent='Replay the introduction';} });
  document.querySelectorAll('[data-mfd-cta]').forEach(el => el.addEventListener('click', () => {
    window.mfTrack?.('OfferExplore', {properties:{format:'mental_fitness_intro'}});
  }));
});
</script>
@endsection
