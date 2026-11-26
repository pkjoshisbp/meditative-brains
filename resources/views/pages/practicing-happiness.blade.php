@extends('layouts.app-frontend')
@section('title', 'Practicing Happiness Ebook & Audiobook | English & Hindi')
@section('description', 'Explore Practicing Happiness by Pawan Joshi, a self-improvement ebook and audiobook about positive thinking, emotional resilience and daily happiness practices. Preview English or Hindi editions.')
@section('keywords', 'Practicing Happiness audiobook, happiness self-help book, positive thinking audiobook, emotional resilience, mindfulness practices, Hindi happiness ebook, English audiobook India')
@section('content')
@php
    $editions = [
        'en-in' => ['label' => 'English (India)', 'subtitle' => 'An approachable Indian English edition', 'cover' => 'products/covers/practicing-happiness-en-in.webp'],
        'hi' => ['label' => 'हिन्दी', 'subtitle' => 'हिन्दी में खुशी का अभ्यास', 'cover' => 'products/covers/practicing-happiness-hi.webp'],
        'en-us' => ['label' => 'English (US)', 'subtitle' => 'An American English edition', 'cover' => 'products/covers/practicing-happiness-en-us.webp'],
    ];
    // The Brian paid campaign specifically promotes the US English audiobook.
    // Direct/organic visits keep their language/edition choice.
    $campaignFocused = request()->query('utm_campaign') === 'mf_brian_collection_20261120';
    $current = $campaignFocused ? 'en-us' : request()->query('edition', session('user_currency') === 'INR' ? 'en-in' : 'en-us');
    if (!array_key_exists($current, $editions)) $current = session('user_currency') === 'INR' ? 'en-in' : 'en-us';
    $isIndia = session('user_currency') === 'INR';
    $currencySymbol = $isIndia ? '₹' : '$';
    $currencyPrecision = $isIndia ? 0 : 2;
    $monthly = (float) ($isIndia ? $membership->inr_price : $membership->price);
    $intro = (float) ($isIndia ? $membership->intro_inr_price : $membership->price * max(1, (int) ($membership->intro_months ?: 2)));
    $yearly = (float) ($isIndia ? $membership->yearly_inr_price : $membership->yearly_price);
    $heroPrices = collect(['audio','ebook','bundle'])->map(function ($kind) use ($products,$current,$isIndia) {
        $p = $products->get("practicing-happiness-{$current}-{$kind}");
        if (!$p || !$p->is_active) return null;
        $prices = $p->getStudentPriceData(auth()->user());
        return (float) $prices[$isIndia ? 'final_inr' : 'final_usd'];
    })->filter(fn($price) => $price !== null);
    $startingPrice = $heroPrices->min();
    // Hero promotion refers specifically to the current audiobook, not the bundle.
    $heroAudioProduct = $products->get("practicing-happiness-{$current}-audio");
    $heroBuyUrl = ($heroAudioProduct && $heroAudioProduct->is_active)
        ? route('products.show', $heroAudioProduct->slug) : '#choose-edition';
    $heroAudioPrices = ($heroAudioProduct && $heroAudioProduct->is_active)
        ? $heroAudioProduct->getStudentPriceData(auth()->user()) : null;
    $heroAudioRegular = $heroAudioPrices ? (float) $heroAudioPrices[$isIndia ? 'base_inr' : 'base_usd'] : null;
    $heroAudioDeal = $heroAudioPrices ? (float) $heroAudioPrices[$isIndia ? 'final_inr' : 'final_usd'] : null;
    $bookMetadataPath = storage_path('app/practicing-happiness-metadata.json');
    $bookMetadata = is_file($bookMetadataPath)
        ? (json_decode(file_get_contents($bookMetadataPath), true) ?: [])
        : [];
    $benefits = [
        'Understand how habitual thought patterns influence your reactions',
        'Build small, repeatable practices that support a more positive outlook',
        'Explore emotional resilience when circumstances are difficult',
        'Use attention, meditation and repetition more deliberately',
        'Turn useful ideas into everyday actions rather than waiting for perfect conditions',
    ];
@endphp
<style>
.ph-page{font-family:inherit;color:#182739;background:#f8faf7}
.ph-page .ph-hero{background:radial-gradient(circle at 75% 25%,#3a6167 0,transparent 40%),linear-gradient(125deg,#112a32,#1e4750 70%,#17363d);color:#fff;padding:70px 0 65px}
.ph-page .eyebrow{letter-spacing:.15em;text-transform:uppercase;font-weight:800;font-size:.72rem;color:#b8dfcb}
.ph-page h1,.ph-page h2{letter-spacing:-.035em}
.ph-page .ph-hero h1{font-family:inherit;font-size:clamp(2.5rem,5vw,5rem);line-height:1.08}
.ph-page .ph-hero p{color:#e0ebe8;font-size:1.12rem;max-width:630px}
.ph-page .ph-cover{width:100%;max-width:355px;aspect-ratio:3/4;object-fit:contain;border-radius:12px;box-shadow:0 22px 60px #0005;background:#244049}
.ph-page .ph-pill{display:inline-flex;gap:.5rem;align-items:center;background:#ffffff1d;border:1px solid #ffffff38;border-radius:40px;padding:8px 15px;margin:4px 8px 4px 0;font-size:.91rem}
.ph-page .ph-tabs{display:flex;flex-wrap:wrap;gap:10px;justify-content:center;margin:0 auto 26px}
.ph-page .ph-tab{background:#fff;border:2px solid #d5e3df;color:#25505a;padding:12px 23px;border-radius:30px;font-weight:750;cursor:pointer}
.ph-page .ph-tab[aria-selected=true]{color:#fff;background:#245a5b;border-color:#245a5b}
.ph-page .ph-edition{display:none}
.ph-page .ph-edition.is-active{display:block}
.ph-page .ph-card{border:1px solid #dce6e2;background:#fff;border-radius:20px;padding:28px;height:100%;box-shadow:0 12px 35px #203a3410}
.ph-page .ph-card.featured{border:2px solid #c58c45;box-shadow:0 16px 42px #bc8e4224}
.ph-page .ph-price{font-size:2.4rem;font-weight:850;letter-spacing:-.045em}
.ph-page .ph-price-group{display:flex;align-items:center;flex-wrap:wrap;gap:8px 12px;min-height:56px}
.ph-page .ph-regular-price{font-size:1.15rem;color:#81918d}
.ph-page .ph-save-label{background:#e0f2e7;color:#12623e;border-radius:30px;padding:5px 10px;font-size:.8rem;font-weight:800}

.ph-page .ph-btn{border:0;border-radius:12px;background:#235a5c;color:white;padding:13px 20px;font-weight:750;display:inline-block;text-decoration:none;text-align:center}
.ph-page .ph-btn:hover{background:#153e43;color:#fff}
.ph-page .ph-btn.secondary{background:#edf5f1;color:#234c4a}
.ph-page .ph-btn[disabled]{background:#dee5e3;color:#60716c;cursor:not-allowed}
.ph-page .ph-note{color:#60716c;font-size:.88rem}
.ph-page .ph-feature{display:flex;align-items:start;gap:10px;margin:12px 0}
.ph-page .ph-feature i{color:#23816c;margin-top:4px}
.ph-page .ph-membership{border-radius:24px;background:#eaf2ed;padding:32px}
.ph-page .ph-preview{background:#f0f7f2;border-radius:14px;padding:18px}
.ph-page .ph-section{padding:60px 0}
.ph-page .ph-insight{border-left:3px solid #a98a52;padding-left:20px}
.ph-page .ph-about{border-radius:22px;background:#fff;border:1px solid #dce7e0;padding:30px;margin-top:28px}
.ph-page .ph-toc{columns:2;column-gap:36px;padding:0;list-style:none}
.ph-page .ph-toc li{break-inside:avoid;display:flex;gap:12px;padding:10px 0;border-bottom:1px solid #e5ece8;align-items:baseline}
.ph-page .ph-toc .ph-number{color:#5b8179;font-weight:800;font-variant-numeric:tabular-nums;min-width:25px}
.ph-page .ph-toc .ph-time{color:#60736f;white-space:nowrap;font-size:.86rem;margin-left:auto}
.ph-page .ph-metric{display:inline-block;border:1px solid #d5e3df;border-radius:30px;padding:8px 14px;margin:5px 5px 5px 0;color:#416259;background:#f6faf7}
@media(max-width:767px){.ph-page .ph-toc{columns:2;column-gap:13px;font-size:.75rem}.ph-page .ph-toc li{gap:4px;padding:6px 0}.ph-page .ph-toc .ph-number{min-width:18px}.ph-page .ph-toc .ph-time{font-size:.7rem}.ph-page .ph-about{padding:20px}}
@media(max-width:767px){.ph-page .ph-hero{padding:45px 0}.ph-page .ph-card{padding:21px}.ph-page .ph-section{padding:42px 0}.ph-page .ph-cover{max-width:240px;margin-top:25px}.ph-page .ph-membership{padding:22px}}
.ph-page .ph-hero{padding:34px 0 32px;background:linear-gradient(120deg,#12343c,#204f52)!important}
.ph-page .ph-hero h1{font-size:clamp(2rem,3.5vw,3.65rem);line-height:1.12;max-width:630px}
.ph-page .ph-hero p{font-size:1.04rem;line-height:1.6}
.ph-page .ph-hero-note{font-size:.85rem;color:#d5e8de}
.ph-page .ph-primary-cta{background:#f3d6a5;color:#223a3b}
.ph-page .ph-primary-cta:hover{background:#ffdfab;color:#182e30}
.ph-page .ph-outline-cta{background:transparent;border:1px solid #b2d2ce;color:#fff}
.ph-page .ph-outline-cta:hover{background:#ffffff24}
.ph-page .ph-carousel{position:relative;height:365px;border-radius:20px;overflow:hidden;background:#27464c;box-shadow:0 14px 34px #001b2545}
.ph-page .ph-slide{position:absolute;inset:0;opacity:0;visibility:hidden;transition:opacity .45s ease,visibility .45s}
.ph-page .ph-slide.is-active{opacity:1;visibility:visible}
.ph-page .ph-slide img{width:100%;height:100%;object-fit:cover}
.ph-page .ph-slide:after{content:'';position:absolute;inset:30% 0 0;background:linear-gradient(transparent,#04171be8)}
.ph-page .ph-slide-caption{position:absolute;left:22px;right:22px;bottom:52px;z-index:1;color:#fff;text-shadow:0 1px 4px #0008}
.ph-page .ph-slide-caption strong{display:block;font-size:clamp(1.25rem,2vw,1.7rem);line-height:1.2}
.ph-page .ph-slide-caption span{display:block;font-size:.95rem;margin-top:5px}
.ph-page .ph-carousel-controls{position:absolute;z-index:2;bottom:9px;left:0;right:0;display:flex;gap:10px;justify-content:center;align-items:center}
.ph-page .ph-carousel-controls button{cursor:pointer;background:#ffffff44;border:1px solid #ffffff66;color:#fff;width:29px;height:29px;border-radius:50%;font-size:.75rem}
.ph-page .ph-carousel-controls .ph-dot{width:9px;height:9px;background:#ffffff80;border:0;padding:0}
.ph-page .ph-carousel-controls .ph-dot.is-active{background:#f6d5a0;transform:scale(1.3)}
.ph-page .ph-reassurance{padding:12px 0;background:#ecf3ef;color:#29594f;font-size:.87rem;font-weight:650}
.ph-page .ph-reassurance i{margin-right:5px;color:#27876e}
.ph-page .ph-payment-note{text-align:center;background:#fff;color:#43645c;font-size:.86rem;padding:10px 15px;border-bottom:1px solid #e2ebe6}
.ph-page .ph-subscription-section{padding:26px 0}
.ph-page .ph-subscription-section .ph-membership{padding:18px}
.ph-page .ph-subscription-section .ph-card{padding:16px}
.ph-page .ph-subscription-section .ph-price{font-size:1.8rem}
@media(max-width:767px){.ph-page .ph-hero{padding:25px 0}.ph-page .ph-hero h1{font-size:clamp(2rem,7vw,2.7rem)}.ph-page .ph-carousel{height:260px}.ph-page .ph-reassurance{font-size:.78rem}.ph-page .ph-subscription-section{padding:24px 0}}
/* Image-first hero on mobile; text-first two-column experience on desktop. */
@media(max-width:991.98px){
 .ph-page .ph-hero{padding-top:14px}
 .ph-page .ph-hero .ph-hero-visual{margin-top:0}
 .ph-page .ph-hero .ph-hero-copy{margin-top:22px}
 .ph-page .ph-hero .ph-carousel{height:clamp(250px,65vw,380px)}
 .ph-page .ph-hero .ph-slide-caption{bottom:43px;left:16px;right:16px}
 .ph-page .ph-hero .ph-slide-caption strong{font-size:1.18rem}
 .ph-page .ph-hero .ph-slide-caption span{font-size:.85rem}
}
@media(max-width:575.98px){
 .ph-page .ph-hero .ph-carousel{height:clamp(245px,67vw,310px)}
 .ph-page .ph-hero .ph-hero-copy h1{font-size:clamp(2rem,8vw,2.75rem)}
 .ph-page .ph-hero .ph-hero-copy p{font-size:1rem}
 .ph-page .ph-hero .ph-hero-copy .ph-btn{flex:1 1 100%;text-align:center}
}
.ph-page #choose-edition{scroll-margin-top:85px}
/* Full-width bottom purchase footer: never a floating or hanging card. */
.ph-page{padding-bottom:82px}
.ph-page .ph-sticky-buy{
 position:fixed;bottom:0;left:0;right:0;width:100%;z-index:1100;
 display:flex;align-items:center;justify-content:center;gap:24px;
 background:#fff;border:0;border-top:1px solid #cbded3;
 box-shadow:0 -5px 22px rgba(23,55,40,.10);
 padding:10px 24px calc(10px + env(safe-area-inset-bottom, 0px));
}
.ph-page .ph-sticky-buy strong{font-size:.96rem;display:flex;gap:9px;align-items:baseline}
.ph-page .ph-sticky-buy del{color:#78877e;font-weight:500}
.ph-page .ph-sticky-buy .ph-sticky-deal{color:#125840;font-size:1.23rem}
.ph-page .ph-sticky-buy .ph-btn{padding:11px 22px;background:#175944;color:#fff;white-space:nowrap}
.ph-page .ph-card,.ph-page .ph-btn{border-radius:0!important}
/* The third-party chat launcher sits just above the fixed purchase footer. */
body:has(.ph-page) .ai-chat-widget{--ai-offset-y:84px!important}
@media(max-width:767px){
 .ph-page{padding-bottom:calc(88px + env(safe-area-inset-bottom, 0px))}
 .ph-page .ph-sticky-buy{justify-content:space-between;gap:10px;padding:10px 14px calc(10px + env(safe-area-inset-bottom, 0px))}
 .ph-page .ph-sticky-buy strong{font-size:.76rem;gap:5px;flex-wrap:wrap}
 .ph-page .ph-sticky-buy .ph-sticky-deal{font-size:1.12rem}
 .ph-page .ph-sticky-buy .ph-btn{padding:11px 14px;font-size:.86rem}
 body:has(.ph-page) .ai-chat-widget{--ai-offset-y:calc(88px + env(safe-area-inset-bottom, 0px))!important}
}
/* Editorial people-first redesign, keeping the existing audio player and actions. */
.ph-page .ph-hero{background:linear-gradient(125deg,#fffdf8,#f3f8f3 75%,#ebf3ed)!important;color:#17362f;padding:34px 0 38px}
.ph-page .ph-hero .eyebrow{color:#32705f}
.ph-page .ph-hero h1{color:#102d2b;max-width:600px;font-weight:800}
.ph-page .ph-hero h1 em{color:#1b6652;font-style:normal}
.ph-page .ph-hero p{color:#36534e;max-width:600px}
.ph-page .ph-hero-note{color:#486c60}
.ph-page .ph-hero .ph-primary-cta{background:#175944;color:#fff}
.ph-page .ph-hero .ph-primary-cta:hover{background:#103f33}
.ph-page .ph-hero .ph-outline-cta{border:1px solid #387263;color:#205347;background:#fff}
.ph-page .ph-hero .ph-outline-cta:hover{background:#e6f1ea;color:#173e35}
.ph-page .ph-hero .ph-preview{border:1px solid #d8e8df;box-shadow:0 8px 22px #123d2512;border-radius:16px}
.ph-page .ph-hero .ph-carousel{height:475px;border-radius:22px;box-shadow:0 22px 50px #164b302b}
.ph-page .ph-hero .ph-slide:after{background:linear-gradient(transparent 45%,rgba(2,25,25,.80))}
.ph-page .ph-hero .ph-slide-caption{bottom:65px;left:27px;right:27px}
.ph-page .ph-hero .ph-slide-caption strong{font-size:clamp(1.35rem,2.2vw,2rem)}
@media(max-width:991.98px){
 .ph-page .ph-hero{padding:12px 0 32px}
 .ph-page .ph-hero .ph-carousel{height:clamp(255px,62vw,400px)}
 .ph-page .ph-hero .ph-hero-copy{margin-top:22px}
 .ph-page .ph-hero .ph-slide-caption{bottom:42px;left:17px;right:17px}
 .ph-page .ph-hero .ph-slide-caption strong{font-size:1.25rem}
}
@media(max-width:575.98px){
 .ph-page .ph-hero .ph-carousel{height:clamp(245px,67vw,315px);border-radius:15px}
 .ph-page .ph-hero .ph-hero-copy h1{font-size:clamp(2rem,8vw,2.7rem)}
 .ph-page .ph-hero .ph-slide-caption strong{font-size:1.12rem}
}
.ph-page .ph-hero-offer{display:flex;align-items:baseline;gap:10px;flex-wrap:wrap;color:#185b45}
.ph-page .ph-hero-offer-label{font-weight:700;font-size:1rem}
.ph-page .ph-hero-old-price{font-size:1.1rem;color:#82918b;font-weight:600}
.ph-page .ph-hero-deal-price{font-size:clamp(1.9rem,3vw,2.35rem);font-weight:850;line-height:1.1;color:#125840}
.ph-page .ph-hero-save{font-size:.82rem;font-weight:750;color:#116b40;background:#dcefe4;padding:5px 9px;border-radius:5px}
.ph-page .ph-hero-audio-note{font-size:.83rem!important;color:#536e62!important}
.ph-page .ph-hero .ph-hero-limited{font-size:.86rem;color:#ffe4a3;font-weight:700;line-height:1.4}
.ph-page .ph-hero-buy-action .ph-buy-cta{padding:9px 15px;background:transparent;border:1px solid #8ca99e;color:#245346}
.ph-page .ph-hero-buy-action .ph-buy-cta:hover{background:#e8f2ec;color:#173c32}
@media(max-width:991.98px){
  .ph-page .ph-hero .ph-hero-copy{margin-top:0}
  .ph-page .ph-hero .ph-hero-visual{margin-top:12px}
  .ph-page .ph-hero{padding-top:34px}
  .ph-page .ph-hero h1{scroll-margin-top:90px}
  .ph-page #audio-sample{scroll-margin-top:90px}
}
@media(max-width:575.98px){
  .ph-page .ph-hero .ph-hero-copy h1{font-size:clamp(1.8rem,7vw,2.25rem)}
  .ph-page .ph-hero .ph-hero-copy>p.mt-3{font-size:.94rem;line-height:1.45}
  .ph-page .ph-hero .ph-hero-audio-actions .ph-btn{flex:1 1 100%;padding:12px 11px}
  .ph-page .ph-hero-offer{gap:6px 9px}
}
/* Personal reflection discovery */
.ph-page .ph-discovery{padding:42px 0;background:#eef5f0}
.ph-page .ph-discovery-panel{max-width:880px;margin:auto;background:#fff;border:1px solid #d5e7dc;border-radius:22px;padding:30px;box-shadow:0 12px 35px #153d2512}
.ph-page .ph-discovery-options{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px;margin:20px 0}
.ph-page .ph-discovery-options button{background:#f6faf6;color:#1a4538;border:1px solid #cee2d6;border-radius:12px;padding:15px;text-align:left;font-weight:650;cursor:pointer}
.ph-page .ph-discovery-options button[aria-pressed=true]{background:#e1f1e7;border-color:#267357;box-shadow:inset 0 0 0 1px #267357}
.ph-page .ph-discovery-result{background:#f3f8f3;border-radius:15px;padding:20px;margin-top:18px}
.ph-wizard-progress{height:7px;background:#e1eae3;border-radius:10px;overflow:hidden;margin:18px 0}.ph-wizard-progress>div{height:100%;width:25%;background:#248568;transition:width .2s}.ph-page .ph-discovery-panel [hidden]{display:none!important}
@media(max-width:575px){.ph-page .ph-discovery-panel{padding:19px}.ph-page .ph-discovery-options{grid-template-columns:1fr}}
@media(prefers-reduced-motion:reduce){.ph-page .ph-slide{transition:none}}

.ph-page .ph-gold-stars{color:#dda51e!important;font-size:1.16rem;letter-spacing:.09em;white-space:nowrap}
.ph-page .ph-review-highlight{background:#fff9e9;border-top:1px solid #f1e2bc;border-bottom:1px solid #ebdbaa;padding:17px 0}
.ph-page .ph-review-highlight-inner{display:flex;align-items:center;gap:22px;flex-wrap:wrap}
.ph-page .ph-review-highlight-label{font-weight:800;color:#243d34;flex:0 0 auto}
.ph-page .ph-review-highlight-label .ph-gold-stars{margin-left:8px}
.ph-page .ph-review-rotator{flex:1 1 310px;min-width:0}
.ph-page .ph-review-title{font-weight:750;color:#234c3d;font-size:1.04rem}
.ph-page .ph-review-meta{display:flex;align-items:center;gap:9px;flex-wrap:wrap;color:#52645a;font-size:.9rem}
.ph-page .ph-review-detail{font-weight:800;color:#115f4f;white-space:nowrap;text-underline-offset:4px}
.ph-page #reader-reviews .ph-about .ph-gold-stars{font-size:1.4rem}
@media(max-width:767px){.ph-page .ph-review-highlight-inner{gap:8px}.ph-page .ph-review-rotator{flex-basis:100%}.ph-page .ph-review-highlight-label{width:100%}}

.ph-page .ph-ryan-video-stage{position:relative;aspect-ratio:16/9;border-radius:12px;background:#173e36;overflow:hidden}
 /* Single-focus hero: the actual media preview is the main visual. */
 .ph-page .ph-hero .ph-hero-visual{display:none!important}
 .ph-page .ph-hero .ph-hero-copy{max-width:100%;flex:0 0 100%;margin:0}
 .ph-page .ph-hero .ph-hero-copy h1{max-width:100%;font-size:clamp(2rem,4vw,3.35rem);line-height:1.12}
 .ph-page .ph-hero .ph-hero-copy>p{max-width:100%}
 .ph-page .ph-hero-featured-preview{max-width:100%;margin-left:0;margin-right:0}
 .ph-page .ph-scenic-player-wrap{position:relative;overflow:hidden;border-radius:12px}
 .ph-page .ph-scenic-player-wrap .ph-watch-video{position:absolute;top:50%;left:50%;transform:translate(-50%,-50%);width:auto;max-width:90%;z-index:2;white-space:normal;border-radius:40px!important;box-shadow:0 7px 28px #071e18ad;background:#fff!important;color:#174d3c!important;font-weight:800}
 .ph-page .ph-ryan-play{border-radius:40px!important;padding:16px 23px!important;font-weight:800;box-shadow:0 7px 25px #061b1599}
 .ph-page .ph-hero-featured-preview .fw-bold{font-size:1.12rem}
 @media(max-width:575px){.ph-page .ph-scenic-player-wrap .ph-watch-video{font-size:.9rem!important;padding:11px 13px!important}.ph-page .ph-hero-featured-preview{padding:11px}.ph-page .ph-hero .ph-hero-copy h1{font-size:clamp(1.9rem,7.4vw,2.6rem)}}

.ph-page .ph-ryan-scenery{display:block;width:100%;height:100%;object-fit:cover}
.ph-page .ph-ryan-overlay{position:absolute;inset:0;background:linear-gradient(0deg,#09281dc9,#09281d19);display:flex;align-items:center;justify-content:center;flex-direction:column;gap:9px;padding:18px;text-align:center;color:#fff;pointer-events:none}
.ph-page .ph-ryan-overlay span{font-size:.7rem;letter-spacing:.09em;font-weight:700}
.ph-page .ph-ryan-overlay strong{font-size:clamp(1.1rem,2.1vw,1.5rem)}
.ph-page .ph-ryan-play{pointer-events:auto;background:#fff!important;color:#174d3c!important;flex:0 0 auto!important;align-self:center;max-width:100%;width:auto!important}
.ph-page .ph-ryan-video-stage.is-playing .ph-ryan-overlay{justify-content:flex-end;background:linear-gradient(0deg,#09281dc9,transparent 65%)}
.ph-page .ph-ryan-video-stage.is-playing .ph-ryan-overlay span,.ph-page .ph-ryan-video-stage.is-playing .ph-ryan-overlay strong{display:none}
/* Video-first preview: readable controls on mobile, audio-only fallback remains accessible. */
.ph-page .ph-scenic-preview-video{aspect-ratio:16/9;display:block;background:#15382e;object-fit:contain;border:1px solid #bbd5c9}
.ph-page .ph-hero-featured-preview .ph-watch-video{width:100%;background:#165d48!important;color:#fff!important;font-size:1.05rem;padding:13px}
.ph-page .ph-audio-only-toggle{border:0;background:transparent;padding:0;color:#155a47;text-decoration:underline;text-underline-offset:3px;font-weight:700}
.ph-page .ph-audio-only-area:not([hidden]){margin-top:10px}
.ph-page .ph-audio-only-area[hidden]{display:none!important}
/* Desktop: align the visual with the headline instead of centering it beside a tall left column. */
@media(min-width:992px){
  .ph-page .ph-hero .ph-hero-copy,
  .ph-page .ph-hero .ph-hero-visual{align-self:flex-start;margin-top:0}
  .ph-page .ph-hero .ph-hero-copy h1{font-size:clamp(2.05rem,3.1vw,3.05rem);line-height:1.12;max-width:100%;margin-bottom:12px}
  .ph-page .ph-hero .ph-carousel{height:clamp(380px,34vw,515px)}
  .ph-page .ph-hero .ph-hero-visual{padding-top:2px}
  .ph-page .ph-hero-featured-preview{margin-top:12px!important}
}
/* Audio-first mobile offer, with a short preview and genuine chapter metadata. */
.ph-page .ph-audio-facts{display:flex;flex-wrap:wrap;gap:7px;margin:10px 0 8px}
.ph-page .ph-audio-facts span{font-size:.81rem;font-weight:650;color:#2c594e;background:#e5f2ea;padding:6px 9px;border-radius:7px}
.ph-page .ph-hero-featured-preview{background:#eaf5ee!important;color:#183e34!important;padding:16px;border:1px solid #bed9cb!important}
.ph-page .ph-hero-featured-preview .ph-note{color:#4e6960}
.ph-page .ph-hero-featured-preview .ph-main-sample{width:100%;background:#165d48!important;color:#fff!important;padding:15px 12px;font-size:1.05rem}
.ph-page .ph-hero .ph-intro-link{color:#275b50;background:transparent;border:0;padding:7px 0;text-decoration:underline;text-underline-offset:3px;font-size:.84rem;cursor:pointer}
.ph-page .ph-hero-chapter-panel{padding:12px;background:#fff;border:1px solid #d9e7df}
.ph-page .ph-hero-chapters-wide{width:100%;clear:both}.ph-page .ph-hero-chapters-wide .ph-hero-chapter-panel{padding:16px 20px;margin-top:0!important}.ph-page .ph-hero-chapters-wide .ph-hero-chapter-grid li{font-size:.86rem;padding:8px 0}.ph-page .ph-hero-chapters-wide .ph-chapter-num,.ph-page .ph-hero-chapters-wide .ph-chapter-time{font-size:.78rem}
.ph-page .ph-hero-chapter-heading{font-size:.93rem;font-weight:800;color:#174b3b;margin-bottom:9px}
.ph-page .ph-hero-chapter-heading small{font-size:.77rem;color:#648073;font-weight:500}
.ph-page .ph-hero-chapter-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:5px 13px;margin:0;padding:0;list-style:none}
.ph-page .ph-hero-chapter-grid li{min-width:0;display:flex;align-items:baseline;gap:4px;border-bottom:1px solid #edf2ee;padding:5px 0;font-size:.74rem;line-height:1.3;color:#35544a}
.ph-page .ph-chapter-num{font-size:.69rem;color:#628878;font-weight:800;flex:none}
.ph-page .ph-chapter-name{min-width:0;flex:1;overflow-wrap:anywhere}
.ph-page .ph-chapter-time{font-size:.68rem;color:#72857a;flex:none}
@media(max-width:767px){
.ph-page .ph-hero-chapters-wide .ph-hero-chapter-panel{padding:12px}
.ph-page .ph-hero-chapters-wide .ph-hero-chapter-grid li{font-size:.75rem;gap:4px}
.ph-page .ph-hero-chapter-grid{grid-template-columns:repeat(2,minmax(0,1fr));gap:4px 10px}
.ph-page .ph-hero-chapter-grid li{font-size:.71rem}
.ph-page .ph-hero .ph-hero-copy h1{font-size:clamp(1.55rem,6.3vw,2.15rem);line-height:1.15}
.ph-page .ph-hero .ph-hero-copy>p.mt-2{font-size:.88rem;line-height:1.4}
.ph-page .ph-hero .ph-hero-visual{display:none}
}
/* A first-screen experience designed for the predominantly mobile audience. */
.ph-page .ph-mobile-headline,.ph-page .ph-mobile-intro{display:none}
@media(max-width:767.98px){
  .ph-page .ph-desktop-headline,.ph-page .ph-desktop-intro{display:none}
  .ph-page .ph-mobile-headline,.ph-page .ph-mobile-intro{display:inline}
  .ph-page .ph-hero{padding-top:88px!important}
  .ph-page .ph-hero .ph-hero-copy h1{font-size:clamp(1.6rem,6.1vw,2.15rem);line-height:1.16;margin-bottom:7px}
  .ph-page .ph-hero .ph-hero-copy>p.mt-2{font-size:.94rem;line-height:1.42;margin-bottom:7px!important}
  .ph-page .ph-hero-featured-preview{margin-top:8px!important;padding:10px!important}
  .ph-page .ph-hero-featured-preview>.fw-bold{font-size:1rem;line-height:1.35}
  .ph-page .ph-hero-featured-preview>.ph-note{font-size:.81rem;line-height:1.4;margin-bottom:8px!important}
  .ph-page .ph-audio-facts{margin-top:12px}
  .ph-page .ph-audio-facts span{font-size:.74rem;padding:5px 7px}
  .ph-page .ph-ryan-overlay{padding:9px;gap:5px}
  .ph-page .ph-ryan-overlay strong{font-size:1.06rem}
  .ph-page .ph-ryan-overlay .ph-ryan-play{flex:0 0 auto!important;width:auto!important;max-width:100%;font-size:.88rem;padding:11px 14px!important;border-radius:32px!important;white-space:normal;line-height:1.3}
}
</style>
<main class="ph-page">
<section class="ph-hero">
  <div class="container"><div class="row align-items-start gy-4">
    <div class="col-lg-12 order-1 ph-hero-copy">
      @php
        $heroAudio = $heroAudioProduct;
        $heroDetails = $bookMetadata[$current] ?? [];
        $heroChapters = $heroDetails['audio_chapters'] ?? [];
        $heroTotalSeconds = (int) ($heroDetails['audio_total_seconds'] ?? 0);
      @endphp
      <h1><span class="ph-desktop-headline">Stop Waiting for Life to Get Easier Before You <em>Feel Happy.</em></span><span class="ph-mobile-headline">Do Small Frustrations Steal Your <em>Happiness?</em></span></h1>
      <p class="mt-2 mb-2"><span class="ph-desktop-intro">Happiness doesn't have to wait for everything to go right. Discover practical ways to shift everyday thinking patterns and build a calmer, more positive mind.</span><span class="ph-mobile-intro">Discover how to question unhelpful thinking patterns and practice calmer responses. Hear the real audiobook before deciding.</span></p>
      @if($heroAudio && $heroAudio->is_active)
      <div class="ph-preview ph-hero-featured-preview mt-3" id="audio-sample">
        <div class="fw-bold mb-1"><i class="fas fa-play-circle me-1"></i>
          @if($current === 'en-in')
            Why does waiting for the right conditions keep happiness out of reach?
          @else
            Why does waiting for the right conditions keep happiness out of reach?
          @endif
        </div>
        <p class="ph-note mb-2">
          @if($current === 'en-in')
            Listen to a free 2½-minute excerpt from the real audiobook and discover a different way to think about happiness. No sign-up required.
          @else
            Hear a free 2½-minute excerpt from the actual audiobook, narrated by Ryan. No sign-up required.
          @endif
        </p>
        @if($current === 'en-in')
          <div class="ph-scenic-player-wrap"><video class="ph-scenic-preview-video w-100" controls playsinline preload="none" poster="{{ asset('videos/practicing-happiness-scenic-sample-v2-poster.jpg') }}" aria-label="Practicing Happiness audiobook scenic video sample" data-preview-format="video">
            <source src="{{ asset('videos/practicing-happiness-scenic-sample-v2.mp4') }}" type="video/mp4">
            Your browser does not support video. Try the audio-only sample below.
          </video>
          <button type="button" class="ph-btn ph-watch-video"><i class="fas fa-play-circle me-1"></i> Play Free 2½-Minute Sample</button></div>
          
        @else
          <div class="ph-ryan-video-stage" aria-label="Real Ryan audiobook preview with scenic video">
            <video class="ph-ryan-scenery" muted playsinline loop preload="none" poster="{{ asset('videos/practicing-happiness-scenic-sample-v2-poster.jpg') }}" aria-hidden="true" tabindex="-1">
              <source src="{{ asset('videos/practicing-happiness-scenic-sample-v2.mp4') }}" type="video/mp4">
            </video>
            <div class="ph-ryan-overlay"><span>GENUINE AUDIOBOOK PREVIEW · RYAN</span><strong>Experience Practicing Happiness</strong>
              <button type="button" class="ph-btn ph-ryan-play"><i class="fas fa-play-circle me-1"></i> Play Free 2½-Minute Sample</button>
            </div>
          </div>
          
        @endif
        <div class="ph-audio-only-area" hidden>
          <button type="button" class="ph-btn ph-play ph-main-sample" data-product="{{ $heroAudio->id }}"><i class="fas fa-headphones me-1"></i> Play audiobook sample (audio only)</button>
          <audio class="w-100 mt-2 ph-audio" controls preload="none" style="display:none"></audio>
          <div class="ph-note mt-2 ph-preview-status" aria-live="polite">Press play to hear the voice and pacing before deciding.</div>
        </div>
      </div>
      @endif
      @if($heroTotalSeconds > 0)
        <div class="ph-audio-facts" aria-label="Full audiobook details">
          <span><i class="fas fa-clock me-1"></i>{{ intdiv($heroTotalSeconds,3600) }} hr {{ intdiv($heroTotalSeconds%3600,60) }} min of listening</span>
          <span><i class="fas fa-list-ol me-1"></i>{{ count($heroChapters) }} audio sections</span>
          <span><i class="fas fa-mobile-alt me-1"></i>Listen in web player or app</span>
        </div>
      @endif
      @if($heroAudioDeal !== null)
      <div class="ph-hero-offer mt-3" aria-label="Audiobook price">
        <span class="ph-hero-offer-label">Complete audiobook</span>
        <strong class="ph-hero-deal-price">{{ $currencySymbol }}{{ number_format($heroAudioDeal,$currencyPrecision) }}</strong>
        @if($heroAudioRegular !== null && $heroAudioRegular > $heroAudioDeal)
          <del class="ph-hero-old-price">{{ $currencySymbol }}{{ number_format($heroAudioRegular,$currencyPrecision) }}</del>
          <span class="ph-hero-save">Save {{ $currencySymbol }}{{ number_format($heroAudioRegular-$heroAudioDeal,$currencyPrecision) }}</span>
        @endif
      </div>
      <p class="ph-hero-audio-note mt-1 mb-0">Limited-period offer · No subscription required.</p>
      @endif
      <div class="ph-hero-buy-action mt-2">
        <a href="{{ $campaignFocused ? $heroBuyUrl : '#choose-edition' }}" class="ph-btn ph-buy-cta">{{ $campaignFocused ? 'Buy this audiobook' : 'Explore editions & buy' }} <i class="fas fa-arrow-right ms-1"></i></a>
      </div>
      <div class="ph-hero-audio-actions mt-2">
        <button type="button" class="ph-intro-link" id="ph-hero-intro-audio"><i class="fas fa-comment-dots me-1"></i> Also hear a personal introduction (optional)</button>
      </div>
      <div class="ph-hero-note mt-3">{{ $campaignFocused ? "English (US) narration · Complete audiobook" : "English & Hindi · Ebook, audiobook or bundle" }}</div>
    </div>
    <div class="col-lg-6 order-2 ph-hero-visual">
      <div class="ph-carousel" aria-label="Practicing Happiness inspirations" role="region">
        <div class="ph-slide is-active" aria-hidden="false">
          <img src="{{ asset('images/hero/people/calm-woman.webp') }}" alt="An uplifting scene about happiness" fetchpriority="high">
          <div class="ph-slide-caption"><strong>Calmer Thoughts. Brighter Days.</strong><span>Happiness grows through everyday practice.</span></div>
        </div>
        <div class="ph-slide" aria-hidden="true">
          <img src="{{ asset('images/hero/people/family-connection.webp') }}" alt="A thoughtful scene about inner resilience" loading="lazy">
          <div class="ph-slide-caption"><strong>Stronger Relationships. Happier Lives.</strong><span>Build connection and resilience, one day at a time.</span></div>
        </div>
        <div class="ph-slide" aria-hidden="true">
          <img src="{{ asset('images/hero/people/reflective-man.webp') }}" alt="A scene suggesting positive change and growth" loading="lazy">
          <div class="ph-slide-caption"><strong>A More Meaningful Tomorrow.</strong><span>Small shifts in thought can open new possibilities.</span></div>
        </div>
        <div class="ph-carousel-controls" aria-label="Carousel controls">
          <button type="button" class="ph-prev" aria-label="Previous slide"><i class="fas fa-chevron-left"></i></button>
          <button type="button" class="ph-dot is-active" data-slide="0" aria-label="Show slide 1" aria-current="true"></button>
          <button type="button" class="ph-dot" data-slide="1" aria-label="Show slide 2"></button>
          <button type="button" class="ph-dot" data-slide="2" aria-label="Show slide 3"></button>
          <button type="button" class="ph-next" aria-label="Next slide"><i class="fas fa-chevron-right"></i></button>
        </div>
      </div>
    </div>
  </div>
  <div class="ph-hero-chapters-wide mt-4">
      @if(count($heroChapters))
      <div class="ph-hero-chapter-panel mt-3" aria-label="Complete audiobook chapter list">
        <div class="ph-hero-chapter-heading">Inside the complete audiobook <small>({{ count($heroChapters) }} sections)</small></div>
        <ol class="ph-hero-chapter-grid">
          @foreach($heroChapters as $i => $chapter)
            <li>
              <span class="ph-chapter-num">{{ str_pad($i+1,2,'0',STR_PAD_LEFT) }}</span>
              <span class="ph-chapter-name">{{ is_array($chapter) ? $chapter['title'] : $chapter }}</span>
              @if(is_array($chapter) && isset($chapter['seconds']))
                <span class="ph-chapter-time">{{ intdiv($chapter['seconds'],60) }}:{{ str_pad($chapter['seconds']%60,2,'0',STR_PAD_LEFT) }}</span>
              @endif
            </li>
          @endforeach
        </ol>
      </div>
      @endif
  </div>
  </div>
</section>
@php
    $campaignKey = strtolower((string) request()->query('utm_campaign', request()->query('campaign', 'happiness')));
    $welcomeCampaign = match (true) {
        str_contains($campaignKey, 'confidence') => 'confidence',
        str_contains($campaignKey, 'calm') || str_contains($campaignKey, 'peace') => 'calmness',
        str_contains($campaignKey, 'motivat') || str_contains($campaignKey, 'success') => 'motivation',
        str_contains($campaignKey, 'general') => 'general',
        default => 'happiness',
    };
@endphp
@include('livewire.partials.campaign-welcome')
<?php $featuredReviews = \App\Models\ProductReview::with('user')->where('status','approved')->whereIn('product_id',$products->filter()->pluck('id'))->latest()->limit(12)->get(); ?>
@if($featuredReviews->isNotEmpty())
<section class="ph-review-highlight" aria-label="Listener reviews">
 <div class="container ph-review-highlight-inner">
  <div class="ph-review-highlight-label">What listeners are saying</div>
  <div class="ph-review-rotator" aria-live="off">
   @foreach($featuredReviews as $review)
    <div class="ph-review-rotator-item {{ $loop->first ? 'is-active' : '' }}" data-review-index="{{ $loop->index }}" @if(!$loop->first) hidden @endif>
     <div class="ph-review-title">{{ $review->title ?: \Illuminate\Support\Str::limit($review->body, 95) }}</div>
     <div class="ph-review-meta"><span class="ph-gold-stars" aria-label="{{ $review->rating }} out of 5 stars">{{ str_repeat('★', $review->rating) }}{{ str_repeat('☆', 5-$review->rating) }}</span> <span>— {{ $review->reviewer_name ?: ($review->user ? $review->user->name : 'Listener') }}@if($review->reviewer_city), {{ $review->reviewer_city }}@endif</span></div>
    </div>
   @endforeach
  </div>
  <a class="ph-review-detail" href="#reader-reviews">View reviews →</a>
 </div>
</section>
@endif
<div class="ph-reassurance"><div class="container d-flex flex-wrap justify-content-center gap-3 gap-md-5">
  <span><i class="fas fa-check-circle"></i> No subscription required</span>
  <span><i class="fas fa-headphones"></i> Free audio preview</span>
  @unless($campaignFocused)<span><i class="fas fa-book"></i> Read or listen</span>@endunless
  <span><i class="fas fa-language"></i>{{ $campaignFocused ? "English (US) narration" : "English & Hindi" }}</span>
</div></div>
<div class="ph-payment-note"><div class="container"><i class="fas fa-shield-alt me-2"></i>@if($isIndia)Secure CCAvenue checkout · UPI QR, Visa, Mastercard, RuPay and net banking.@else Secure international checkout via PayPal.@endif<div class="d-flex justify-content-center mt-1">@include("partials.payment-methods")</div></div></div>
<section class="ph-section" id="choose-edition">
  <div class="container">
    <div class="text-center mb-4">
      <div class="eyebrow" style="color:#487b6d">Your purchase options</div>
      <h2 class="display-6 fw-bold mt-2">{{ $campaignFocused ? 'Get the complete English (US) audiobook.' : 'Choose how to enjoy Practicing Happiness.' }}</h2>
      <p class="text-muted">{{ $campaignFocused ? 'The same US-English edition featured in your preview. One-time purchase; no membership required.' : 'Choose audiobook, ebook or complete bundle. No membership required.' }}</p>
    </div>
    <p class="text-center ph-note mb-4">Audiobooks play in your account or app; downloadable MP3 files are not included. Internet access may be required.</p>
    @foreach(($campaignFocused ? [$current => $editions[$current]] : $editions) as $code => $edition)
      @php
        $audio = $products->get("practicing-happiness-{$code}-audio");
        $ebook = $products->get("practicing-happiness-{$code}-ebook");
        $bundle = $products->get("practicing-happiness-{$code}-bundle");
        $details = $bookMetadata[$code] ?? [];
        $chapters = !empty($details['audio_chapters']) ? $details['audio_chapters'] : ($details['reading_chapters'] ?? []);
        $audioTotal = (int) ($details['audio_total_seconds'] ?? 0);
      @endphp
      <div class="ph-edition {{ $current === $code ? 'is-active':'' }}" role="tabpanel" id="panel-{{ $code }}">
        <div class="row g-4 mb-4 align-items-center">
          <div class="col-md-2 text-center"><img src="{{ asset('storage/'.$edition['cover']) }}" alt="{{ $edition['label'] }} cover" style="max-width:135px;width:100%;border-radius:9px;box-shadow:0 10px 22px #153d3824"></div>
          <div class="col-md-10"><h3 class="h4 fw-bold mb-1">{{ $edition['label'] }}</h3><p class="text-muted mb-2">{{ $edition['subtitle'] }}</p>
            @if($audio && $audio->is_active)
            <div class="ph-preview" id="audio-sample-{{ $code }}">
              <div class="fw-semibold mb-2"><i class="fas fa-headphones me-2"></i>Listen to a free 2½-minute preview</div>
              <button type="button" class="ph-btn secondary ph-play" data-product="{{ $audio->id }}"><i class="fas fa-play me-1"></i> Play audio sample</button>
              <audio class="w-100 mt-2 ph-audio" controls preload="none" style="display:none"></audio>
              <div class="ph-note mt-2 ph-preview-status" aria-live="polite">Sample only. Full narration is available after purchase.</div>
            </div>
            @else
            <div class="ph-preview"><i class="fas fa-clock me-2"></i>Audio sample will be available when narration is complete.</div>
            @endif
          </div>
        </div>
        <div class="row g-4">
          @foreach(array_filter([['key'=>'audio','product'=>$audio,'icon'=>'headphones','title'=>'Audiobook','details'=>['Complete narrated edition','Listen anytime in your Mental Fitness web player or mobile app']],['key'=>'ebook','product'=>$ebook,'icon'=>'book-open','title'=>'Ebook','details'=>['Downloadable PDF edition','Responsive HTML reader included']],['key'=>'bundle','product'=>$bundle,'icon'=>'layer-group','title'=>'Complete Bundle','details'=>['Audiobook + PDF + HTML reader','One purchase, all three formats']]], fn ($offer) => !$campaignFocused || $offer['key'] === 'audio') as $offer)
            @php
              $product = $offer['product'];
              $ready = $product && $product->is_active;
              $pricing = $ready ? $product->getStudentPriceData(auth()->user()) : null;
              $usdDisplay = session('user_currency') !== 'INR';
              $regular = $pricing ? (float) $pricing[$usdDisplay ? 'base_usd' : 'base_inr'] : 0;
              $currentPrice = $pricing ? (float) $pricing[$usdDisplay ? 'final_usd' : 'final_inr'] : 0;
              $priceSymbol = $usdDisplay ? '$' : '₹';
              $priceDecimals = $usdDisplay ? 2 : 0;
              $savingPercent = ($regular > 0 && $currentPrice < $regular) ? round(($regular - $currentPrice) / $regular * 100) : 0;
            @endphp
            <div class="col-md-4"><div class="ph-card {{ $offer['key'] === 'bundle' ? 'featured':'' }} d-flex flex-column">
              @if($offer['key'] === 'bundle')<span class="badge align-self-start mb-3" style="background:#f4e4c4;color:#78511a">Best value</span>@endif
              <div class="mb-2"><i class="fas fa-{{ $offer['icon'] }} fa-xl" style="color:#43776c"></i></div>
              <h3 class="h4 fw-bold mt-3">{{ $offer['title'] }}</h3>
              @if($ready)
              <div class="ph-price-group mt-2">
                <strong class="ph-price">{{ $priceSymbol }}{{ number_format($currentPrice, $priceDecimals) }}</strong>
                @if($savingPercent > 0)
                  <del class="ph-regular-price">{{ $priceSymbol }}{{ number_format($regular, $priceDecimals) }}</del>
                  <span class="ph-save-label">Save {{ $savingPercent }}%</span>
                @endif
              </div>
              @else
                <div class="ph-note mt-2">Not yet available</div>
              @endif
              <p class="ph-note">One-time payment · No subscription needed</p>
              @foreach($offer['details'] as $detail)<div class="ph-feature"><i class="fas fa-check-circle"></i><span>{{ $detail }}</span></div>@endforeach
              <div class="mt-auto pt-4">
                @if($ready)<a class="ph-btn w-100" href="{{ route('products.show', $product->slug) }}">View &amp; buy <i class="fas fa-arrow-right ms-1"></i></a>
                @else<button class="ph-btn w-100" disabled>{{ $offer['key'] === 'bundle' ? 'Bundle coming soon' : ($offer['key'] === 'audio' ? 'Audiobook coming soon' : 'Coming soon') }}</button><div class="ph-note mt-2 text-center">{{ $offer['key'] === 'bundle' ? 'The ebook is available separately now' : 'Final assets being prepared' }}</div>@endif
              </div>
            </div></div>
          @endforeach
        </div>
        <div class="ph-about">
          <div class="row g-4">
            <div class="col-12">
              <div class="eyebrow mb-2" style="color:#487b6d">Inside this edition</div>
              <h3 class="h4 fw-bold">See exactly what you receive</h3>
              @if($audioTotal)
                <span class="ph-metric"><i class="fas fa-headphones me-1"></i>{{ count($details['audio_chapters'] ?? []) }} audio sections</span>
                <span class="ph-metric"><i class="fas fa-clock me-1"></i>{{ intdiv($audioTotal,3600) }} hr {{ intdiv($audioTotal%3600,60) }} min total audio</span>
              @endif
              <span class="ph-metric"><i class="fas fa-book me-1"></i>{{ (int) ($details['reading_section_count'] ?? count($chapters)) }} reading sections{{ $code === 'hi' ? ' (intro/foundation and chapters)' : '' }}</span>
              @if(!empty($details['word_count']) && $code !== 'en-us')
                <span class="ph-metric">Approx. {{ number_format($details['word_count']) }} words in HTML edition</span>
              @endif
              <div class="alert alert-light border mt-3 mb-0 small">
                <strong>About the audiobook:</strong> The narration is adapted for comfortable listening, with spoken transitions and pacing. It follows the book's ideas but is not an exact word-for-word recording of the PDF or HTML edition.
              </div>
            </div>
          </div>
          @if(count($chapters))
            <details class="mt-4">
              <summary class="fw-bold" style="cursor:pointer;color:#22595a">View chapter titles {{ $audioTotal ? 'and individual audio durations' : '' }} <i class="fas fa-chevron-down ms-1"></i></summary>
              <ol class="ph-toc mt-3">
                @foreach($chapters as $i => $chapter)
                  <li><span class="ph-number">{{ str_pad($i+1,2,'0',STR_PAD_LEFT) }}</span><span class="flex-grow-1">{{ is_array($chapter) ? $chapter['title'] : $chapter }}</span>
                    @if(is_array($chapter) && isset($chapter['seconds']))<span class="ph-time">{{ intdiv($chapter['seconds'],60) }}:{{ str_pad($chapter['seconds']%60,2,'0',STR_PAD_LEFT) }}</span>@endif
                  </li>
                @endforeach
              </ol>
            </details>
          @endif
        </div>
      </div>
    @endforeach
  </div>
</section>
@if($current !== 'hi')
<div class="container">@include('partials.reflective-journey', ['reflectionKey' => 'happiness'])</div>
@endif
<section class="container py-4" aria-label="What Practicing Happiness explores">
  <div class="ph-about" style="margin-top:0">
    <div class="eyebrow mb-2" style="color:#487b6d">What this book explores</div>
    <h2 class="h3 fw-bold">A practical guide to training your responses</h2>
    <p class="text-muted">Rather than promising constant happiness, the book explores ways to notice mental habits, respond more deliberately, and build a consistent practice. These principles are shared across all language editions.</p>
    <div class="row g-2">
      @foreach($benefits as $benefit)
        <div class="col-md-6"><div class="ph-feature"><i class="fas fa-check-circle"></i><span>{{ $benefit }}</span></div></div>
      @endforeach
    </div>
  </div>
</section>
<section class="container py-4" aria-label="Free ebook sample">
 <div class="ph-about" style="margin-top:0;background:#eef7f3">
  <div class="eyebrow mb-2" style="color:#487b6d">A glimpse inside the book</div>
  <h2 class="h3 fw-bold">Read a free passage</h2>
  <blockquote class="fs-5" style="border-left:4px solid #31917b;padding-left:18px;color:#234b47">Most of us grow up with a simple assumption: happiness comes after life improves. After money becomes easier. After health settles. After a relationship becomes secure. After the next goal is achieved. After the current problem finally disappears.</blockquote>
  <p class="ph-note">From the English edition of Practicing Happiness. The book explores how to challenge this familiar assumption with practical mental habits.</p>
  <a href="{{ $campaignFocused ? $heroBuyUrl : '#choose-edition' }}" class="ph-btn secondary" id="ph-sample-read">{{ $campaignFocused ? 'View & buy the audiobook' : 'Explore purchase options' }}</a>
 </div>
</section>
<section class="ph-section ph-subscription-section" style="background:white" aria-label="Optional membership">
  <div class="container">
    <div class="ph-membership d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
      <div>
        <div class="eyebrow mb-2" style="color:#487b6d">Beyond the book · Optional</div>
        <h2 class="h4 fw-bold mb-2">Enjoying Practicing Happiness? Explore the whole library.</h2>
        <p class="text-muted mb-1">Discover guided audio, affirmations, music and more with Mental Fitness Membership. Listen and practise whenever you need it.</p>
        <p class="ph-note mb-0">Buying this book is a one-time purchase. Membership is not required.</p>
      </div>
      <a class="ph-btn flex-shrink-0" href="{{ route('subscription') }}">Explore membership <i class="fas fa-arrow-right ms-1"></i></a>
    </div>
  </div>
</section>
<section class="ph-section" id="audiobook-collections" style="background:#f1f7f3">
 <div class="container">
  <div class="text-center mb-4">
   <div class="eyebrow" style="color:#487b6d">More ways to practise</div>
   <h2 class="display-6 fw-bold mt-2">Discover our audiobook collections</h2>
   <p class="text-muted">Explore focused audio titles for everyday challenges. Each collection brings together five audiobooks, available individually or as a bundle.</p>
  </div>
  <?php
   $featuredCollections = \App\Models\ProductCategory::active()->where('is_audiobook_collection',true)->with(['products'=>fn($q)=>$q->where('is_bundle',false)->where('edition_language','en-IN')->orderBy('sort_order')])->ordered()->get();
  ?>
  <div class="row g-4">
  @foreach($featuredCollections as $collection)
   <div class="col-md-6"><article class="ph-card">
    <div class="eyebrow mb-2" style="color:#487b6d">{{ $collection->products->count() }} audiobooks</div>
    <img src="{{ asset('images/collection-covers/collection-'.($loop->index % 4 + 1).'.webp') }}" alt="" loading="lazy" width="640" height="400" style="width:100%;aspect-ratio:4/3;object-fit:cover;margin-bottom:18px;display:block">
    <h3 class="h4 fw-bold">{{ $collection->name }}</h3>
    @if($collection->tagline)<p class="text-muted">{{ $collection->tagline }}</p>@endif
    <ul class="mb-4 ps-3">@foreach($collection->products as $book)<li class="mb-1">{{ $book->display_title }}</li>@endforeach</ul>
    <div class="mt-auto"><a class="ph-btn w-100" href="{{ route('audiobooks.collection',$collection->slug) }}">Explore collection and bundle <i class="fas fa-arrow-right ms-1"></i></a></div>
   </article></div>
  @endforeach
  </div>
  <div class="text-center mt-4"><a class="ph-btn secondary" href="{{ route('audiobooks.index') }}">See all audiobook collections</a></div>
 </div>
</section>
<section class="container py-4" id="reader-reviews">
 <h2 class="h3 fw-bold">Reader reviews</h2>
 @php($publicReviews = \App\Models\ProductReview::with('user')->where('status','approved')->whereIn('product_id',$products->filter()->pluck('id'))->latest()->limit(15)->get())
 @forelse($publicReviews as $review)
  <div class="ph-about mb-3" style="margin-top:12px">
   <strong class="ph-gold-stars" aria-label="{{ $review->rating }} out of 5 stars">{{ str_repeat('★', $review->rating) }}{{ str_repeat('☆', 5-$review->rating) }}</strong>
   @if($review->title)<h3 class="h5">{{ $review->title }}</h3>@endif
   <p>{{ $review->body }}</p>
   <div class="ph-note">Review by {{ ($review->reviewer_name ?: $review->user?->name) ? \Illuminate\Support\Str::limit($review->reviewer_name ?: $review->user?->name,35) : 'Reader' }}@if($review->reviewer_city) · {{ $review->reviewer_city }}@endif</div>
  </div>
 @empty
 <p class="text-muted">Be among the first readers to share genuine feedback.</p>
 @endforelse
 <div class="ph-about" style="margin-top:12px"><h3 class="h5">Share your experience</h3>
 @if(session('review_success'))<div class="alert alert-success">{{ session('review_success') }}</div>@endif
 @auth
 <form method="POST" action="{{ route('products.reviews.store', $products->get('practicing-happiness-en-in-bundle')?->id ?: $products->filter()->first()?->id) }}">
 @csrf
 <label for="review-rating">Your rating</label><select id="review-rating" name="rating" class="form-select mb-2" required><option value="">Select rating</option>@for($r=5;$r>=1;$r--)<option value="{{ $r }}">{{ $r }} stars</option>@endfor</select>
 <label for="review-title">Review title (optional)</label><input id="review-title" name="title" class="form-control mb-2" maxlength="140">
 <label for="review-body">Your review</label><textarea id="review-body" name="body" class="form-control mb-2" minlength="20" maxlength="2500" rows="4" required></textarea>
 @if($errors->any())<div class="text-danger">{{ $errors->first() }}</div>@endif
 <button class="ph-btn" type="submit">Submit for approval</button>
 </form>
 @else
 <p class="ph-note">Sign in to submit a review. Reviews appear publicly only after approval.</p>
 <a href="{{ route('login') }}" class="ph-btn secondary">Sign in to review</a>
 @endauth
 </div>
</section>
<section class="ph-section"><div class="container text-center" style="max-width:750px">
  <h2 class="fw-bold">Start with a chapter. Continue with a practice.</h2>
  <p class="text-muted lead mt-3">Read, listen, reflect and return to the ideas that resonate with you. Practicing Happiness is designed to be revisited, not rushed.</p>
  <a href="{{ $campaignFocused ? $heroBuyUrl : '#choose-edition' }}" class="ph-btn mt-2">{{ $campaignFocused ? 'Buy the US audiobook' : 'View purchase options' }}</a>
</div></section>
@if($heroAudioDeal !== null)
<div class="ph-sticky-buy" aria-label="Practicing Happiness audiobook offer">
  <strong>Audiobook <span class="ph-sticky-deal">{{ $currencySymbol }}{{ number_format($heroAudioDeal,$currencyPrecision) }}</span>
  @if($heroAudioRegular !== null && $heroAudioRegular > $heroAudioDeal)<del>{{ $currencySymbol }}{{ number_format($heroAudioRegular,$currencyPrecision) }}</del>@endif
  </strong>
  <a href="{{ $campaignFocused ? $heroBuyUrl : '#choose-edition' }}" class="ph-btn">{{ $campaignFocused ? 'Buy Audiobook' : 'View & Buy' }}</a>
</div>
@endif
@unless($campaignFocused)
<section class="container py-4" aria-label="Other editions"><div class="ph-about">
<h2 class="h4">Also available in other languages and editions</h2>

<div class="d-flex gap-2 flex-wrap">
@foreach($editions as $code => $edition)
@if($code !== $current)<a class="ph-btn secondary" href="{{ route('practicing-happiness.landing',['edition'=>$code]) }}#choose-edition">{{ $edition['label'] }}</a>@endif
@endforeach
</div></div></section>
@endunless
<script>
document.addEventListener('DOMContentLoaded',function(){
 const entries=[...document.querySelectorAll('.ph-review-rotator-item')];
 if(entries.length<2 || window.matchMedia('(prefers-reduced-motion: reduce)').matches)return;
 let index=0;
 const reviewStrip=document.querySelector('.ph-review-highlight');
 window.setInterval(function(){
   if(document.hidden || reviewStrip?.matches(':hover') || reviewStrip?.contains(document.activeElement))return;
   entries[index].hidden=true;
   entries[index].classList.remove('is-active');
   index=(index+1)%entries.length;
   entries[index].hidden=false;
   entries[index].classList.add('is-active');
 },7000);
});
</script>
</main>
<script>
document.addEventListener('DOMContentLoaded', () => {
  const sample = document.querySelector('[aria-label="Free ebook sample"]');
  if (sample && 'IntersectionObserver' in window) {
    const observer = new IntersectionObserver(entries => {
      if (entries.some(entry => entry.isIntersecting)) {
        window.mfTrack?.('SampleRead',{properties:{content_name:'Practicing Happiness English excerpt'}});
        observer.disconnect();
      }
    }, {threshold:0.5});
    observer.observe(sample);
  }
  const carousel = document.querySelector('.ph-carousel');
  if (carousel) {
    const slides = [...carousel.querySelectorAll('.ph-slide')];
    const dots = [...carousel.querySelectorAll('.ph-dot')];
    let active = 0;
    let timer;
    const show = (index) => {
      active = (index + slides.length) % slides.length;
      slides.forEach((slide, i) => {slide.classList.toggle('is-active', i === active); slide.setAttribute('aria-hidden', String(i !== active));});
      dots.forEach((dot, i) => {dot.classList.toggle('is-active', i === active); if(i === active) dot.setAttribute('aria-current','true'); else dot.removeAttribute('aria-current');});
    };
    const restart = () => {clearInterval(timer); if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) timer = setInterval(() => { if (!document.hidden) show(active + 1); }, 7000);};
    carousel.querySelector('.ph-prev').addEventListener('click', () => {show(active - 1);restart();});
    carousel.querySelector('.ph-next').addEventListener('click', () => {show(active + 1);restart();});
    dots.forEach((dot, i) => dot.addEventListener('click', () => {show(i);restart();}));
    carousel.addEventListener('mouseenter', () => clearInterval(timer));
    carousel.addEventListener('mouseleave', restart);
    carousel.addEventListener('focusin', () => clearInterval(timer));
    carousel.addEventListener('focusout', restart);
    restart();
  }
  const tabs = [...document.querySelectorAll('.ph-tab')];
  const panels = [...document.querySelectorAll('.ph-edition')];
  tabs.forEach(tab => tab.addEventListener('click', () => {
    window.mfTrack?.('SelectEdition', {properties:{content_name:'Practicing Happiness '+tab.dataset.edition}});
    tabs.forEach(t => t.setAttribute('aria-selected', String(t === tab)));
    panels.forEach(panel => panel.classList.toggle('is-active', panel.id === 'panel-' + tab.dataset.edition));
    document.querySelectorAll('.ph-audio').forEach(player => { player.pause(); player.style.display='none'; });
    const u = new URL(location.href); u.searchParams.set('edition', tab.dataset.edition); history.replaceState(null,'',u);
  }));
  // Focused campaign shortcuts target the exact audiobook, not an edition selector.
  document.querySelectorAll('.ph-hero-buy-action a, .ph-sticky-buy a').forEach(link => {
    if (link.getAttribute('href')?.startsWith('/products/')) {
      link.addEventListener('click', () => window.mfTrack?.('BuyIntent', {properties:{content_name:'Practicing Happiness English US audiobook',content_type:'product'}}));
    }
  });
  // Hero/sticky pricing shortcuts are early offer exploration, not confirmed buy intent.
  document.querySelectorAll('.ph-hero-buy-action a[href="#choose-edition"], .ph-sticky-buy a[href="#choose-edition"]').forEach(link => {
    link.addEventListener('click', () => window.mfTrack?.('OfferExplore', {properties:{content_name:'Practicing Happiness offer section', content_type:'product'}}));
  });
  document.querySelectorAll('.ph-card a[href]').forEach(link => link.addEventListener('click', () => {
    window.mfTrack?.('BuyIntent', {properties:{content_name:link.closest('.ph-card')?.querySelector('h3')?.textContent?.trim() || 'Practicing Happiness',content_type:'product'}});
  }));
  document.getElementById('ph-hero-intro-audio')?.addEventListener('click', () => {
    const intro = document.querySelector('[data-mf-welcome] [data-welcome-play]');
    if (!intro) return;
    intro.click();
    const hero = document.getElementById('ph-hero-intro-audio');
    const playing = document.querySelector('[data-mf-welcome] [data-welcome-audio]');
    if (hero && playing) {
      hero.innerHTML = playing.paused ? '<i class="fas fa-comment-dots me-1"></i> Also hear a personal introduction (optional)' : '<i class="fas fa-pause me-1"></i> Pause introduction';
    }
  });
  // A first-party visibility signal distinguishes visitors who saw the preview
  // from those who left before the player was on screen.
  const heroPreview = document.getElementById('audio-sample');
  if (heroPreview && 'IntersectionObserver' in window) {
    const previewObserver = new IntersectionObserver(entries => {
      if (!entries.some(entry => entry.isIntersecting && entry.intersectionRatio >= .35)) return;
      window.mfTrack?.('PreviewVisible', {properties:{format:@json($current === 'en-us' ? 'ryan_scenic' : 'scenic'),edition:@json($current),placement:'hero_video'}});
      previewObserver.disconnect();
    }, {threshold:[.35]});
    previewObserver.observe(heroPreview);
  }
  const previewDiagnostic = (event, format, code) => window.mfTrack?.(event, {
    properties:{format,edition:@json($current),placement:'hero_video',error_code:String(code||'unknown').slice(0,60)}
  });
  // First-listen video; track real playback and completion, never just a button tap.
  const scenicVideo = document.querySelector('.ph-scenic-preview-video');
  if (scenicVideo) {
    const watch = document.querySelector('.ph-watch-video');
    const audioOnly = document.querySelector('.ph-audio-only-toggle');
    let started = false;
    const reached = new Set();
    watch?.addEventListener('click', () => {
      window.mfTrack?.('PreviewAttempt', {properties:{format:'scenic',edition:'en-in',language:'en',content_name:'Practicing Happiness',placement:'hero_video'}});
      document.querySelectorAll('audio,video').forEach(other => {
        if (other !== scenicVideo && !other.paused) other.pause();
      });
      scenicVideo.play().catch(e => previewDiagnostic('PreviewPlaybackError','scenic',e?.name||'play_rejected'));
    });
    audioOnly?.addEventListener('click', () => {
      scenicVideo.pause();
      document.querySelector('.ph-audio-only-area')?.removeAttribute('hidden');
      audioOnly.closest('div')?.remove();
    });
    scenicVideo.addEventListener('error',()=>previewDiagnostic('PreviewPlaybackError','scenic','media_'+(scenicVideo.error?.code||'unknown')));
    scenicVideo.addEventListener('playing', () => {
      watch?.setAttribute('hidden','');
      if (!started) {
        started = true;
        window.mfTrack?.('VideoPreviewPlay', {properties:{format:'scenic',edition:'en-in',language:'en',content_name:'Practicing Happiness',content_type:'product'}});
      }
    });
    scenicVideo.addEventListener('timeupdate', () => {
      if (scenicVideo.currentTime >= 30 && !reached.has('Preview30Seconds')) {
        reached.add('Preview30Seconds');
        previewDiagnostic('Preview30Seconds','scenic','heard_30s');
      }
      if (!scenicVideo.duration || !isFinite(scenicVideo.duration)) return;
      const fraction = scenicVideo.currentTime/scenicVideo.duration;
      [['VideoPreviewQuarter',.25],['VideoPreviewHalf',.50],['VideoPreviewThreeQuarter',.75],['VideoPreviewComplete',.95]]
        .forEach(([name,level]) => {
          if (fraction>=level && !reached.has(name) && started) {
            reached.add(name);
            window.mfTrack?.(name, {properties:{format:'scenic',edition:'en-in',language:'en',content_name:'Practicing Happiness'}});
          }
        });
    });
    scenicVideo.addEventListener('ended', () => {
      watch?.removeAttribute('hidden');
      watch.innerHTML = '<i class="fas fa-redo me-1"></i> Replay the free sample';
    });
  }
  // The video presentation uses muted scenery, with the actual Ryan audio as the timeline.
  const ryanStage = document.querySelector('.ph-ryan-video-stage');
  if (ryanStage) {
    const scene = ryanStage.querySelector('video');
    const start = ryanStage.querySelector('.ph-ryan-play');
    const area = document.querySelector('.ph-hero-featured-preview .ph-audio-only-area');
    const audio = area?.querySelector('audio');
    const load = area?.querySelector('.ph-main-sample');
    const switchToAudio = document.querySelector('.ph-hero-featured-preview .ph-audio-only-toggle');
    const reached = new Set();
    let started = false, recorded30 = false;
    let loadTimeout = null;
    const fail = code => {
      clearTimeout(loadTimeout);
      previewDiagnostic('PreviewPlaybackError','ryan_scenic',code);
      const status=area?.querySelector('.ph-preview-status');
      if (status) status.textContent='The sample could not start. Please try again or use the audio-only control.';
      if (start) start.innerHTML='<i class="fas fa-redo me-1"></i> Try preview again';
    };
    audio?.addEventListener('error',()=>fail('media_'+(audio.error?.code||'unknown')));
    audio?.addEventListener('stalled',()=>{if(audio.paused || audio.currentTime>0)return;fail('stalled_before_start')});
    start?.addEventListener('click', () => {
      window.mfTrack?.('PreviewAttempt', {properties:{format:'ryan_scenic',edition:'en-us',language:'en',content_name:'Practicing Happiness',placement:'hero_video'}});
      if (audio?.src) {
        if (audio.paused && audio.currentTime >= 149) audio.currentTime = 0;
        if (audio.paused) audio.play().catch(e => fail(e?.name || 'play_rejected'));
        else audio.pause();
      } else {
        area?.removeAttribute('hidden');
        load?.click();
      }
    });
    switchToAudio?.addEventListener('click', () => {
      ryanStage.hidden = true;
      scene.pause();
      area?.removeAttribute('hidden');
      switchToAudio.closest('div')?.remove();
    });
    audio?.addEventListener('playing', () => {
      ryanStage.classList.add('is-playing');
      scene.muted = true;
      scene.play().catch(() => {});
      clearTimeout(loadTimeout);
      start.innerHTML = '<i class="fas fa-pause me-1"></i> Pause preview';
      if (!started && !ryanStage.hidden) {
        started = true;
        window.mfTrack?.('VideoPreviewPlay', {properties:{format:'ryan_scenic',language:'en',edition:'en-us',content_name:'Practicing Happiness'}});
      }
    });
    audio?.addEventListener('pause', () => {
      scene.pause();
      start.innerHTML = audio.currentTime >= 149 ? '<i class="fas fa-redo me-1"></i> Replay preview' : '<i class="fas fa-play me-1"></i> Continue preview';
      if (started && !ryanStage.hidden && audio.currentTime > 0 && audio.currentTime < 147) {
        window.mfTrack?.('VideoPreviewPause', {properties:{format:'ryan_scenic',language:'en',edition:'en-us',content_name:'Practicing Happiness',seconds_listened:Math.round(audio.currentTime)}});
      }
    });
    audio?.addEventListener('timeupdate', () => {
      if (!started || ryanStage.hidden) return;
      if (!recorded30 && audio.currentTime >= 30) {
        recorded30=true;
        previewDiagnostic('Preview30Seconds','ryan_scenic','heard_30s');
      }
      const fraction = Math.min(audio.currentTime/150,1);
      [['VideoPreviewQuarter',.25],['VideoPreviewHalf',.5],['VideoPreviewThreeQuarter',.75],['VideoPreviewComplete',.98]].forEach(([event,level]) => {
        if (fraction >= level && !reached.has(event)) {
          reached.add(event);
          window.mfTrack?.(event, {properties:{format:'ryan_scenic',language:'en',edition:'en-us',content_name:'Practicing Happiness',seconds_listened:Math.round(audio.currentTime)}});
        }
      });
    });
    audio?.addEventListener('ended', () => { scene.pause(); start.innerHTML = '<i class="fas fa-redo me-1"></i> Replay preview'; });
  }
  // The hero action must start playback rather than only jump to an anchor.
  document.querySelectorAll('.ph-play').forEach(button => button.addEventListener('click', async () => {
    const box = button.closest('.ph-preview'), player = box.querySelector('audio'), status = box.querySelector('.ph-preview-status');
    button.disabled = true; status.textContent = 'Preparing your preview…';
    window.mfTrack?.('PreviewAttempt', {properties:{content_name:'Practicing Happiness preview',content_ids:[button.dataset.product],content_type:'product'}});
    try {
      const res = await fetch(@json(route('audio.preview-url')), {
        method:'POST', headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]').content},
        body: JSON.stringify({product_id:Number(button.dataset.product)})
      });
      if (!res.ok) throw new Error('http_'+res.status);
      const data = await res.json();
      if (!data.preview_url) throw new Error('missing_url');
      player.src = data.preview_url; player.style.display = 'block';
      if (player.closest('.ph-hero-featured-preview')) {
        window.mfTrack?.('PreviewFetchSuccess', {properties:{format:@json($current === 'en-us' ? 'ryan_scenic' : 'audio_only'),edition:@json($current),placement:'hero_video'}});
      }
      player.ontimeupdate = () => { if (player.currentTime >= 150) player.pause(); };
      let playTracked = false;
      const recordActualPlay = () => {
        if (playTracked) return;
        playTracked = true;
        window.mfTrack?.('PreviewPlay', {properties:{content_name:'Practicing Happiness audiobook sample',content_ids:[button.dataset.product],content_type:'product'}});
      };
      player.addEventListener('playing', recordActualPlay, {once:true});
      document.querySelectorAll('audio,video').forEach(other => { if (other !== player && !other.paused) other.pause(); });
      await player.play();
      if (!player.paused) recordActualPlay();
      status.textContent = 'Listening to the free 2½-minute sample';
    } catch(e) {
      previewDiagnostic('PreviewPlaybackError', @json($current === 'en-us' ? 'ryan_scenic' : 'audio_only'), e?.message?.startsWith('http_') ? e.message : (e?.name || e?.message || 'unknown'));
      status.textContent = 'Unable to play the sample. Please try again.';
      if (box.closest('.ph-hero-featured-preview')) {
        const start=box.querySelector('.ph-ryan-play');
        if(start) start.innerHTML='<i class="fas fa-redo me-1"></i> Try preview again';
      }
    }
    finally { button.disabled = false; }
  }));
});
</script>
@endsection
