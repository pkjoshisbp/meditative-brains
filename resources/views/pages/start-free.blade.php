@extends('layouts.app-frontend')
@section('title', '30 Days Free Mental Fitness | Happiness, Confidence & Calm')
@section('description', 'Start living better today. Enjoy 30 days of Mental Fitness audiobooks in Hindi and English. No payment, no credit card, no automatic billing. PDF downloads excluded.')
@section('content')
@php
    $mffHindi = request()->query('lang') === 'hi';
@endphp
<style>
.mff{--ink:#143b2a;--muted:#53695c;--green:#145439;--orange:#e98611;color:var(--ink);background:#fbfcf8}
.mff .mff-wrap{width:min(1100px,calc(100% - 40px));margin:auto}
.mff .mff-wide{width:min(1440px,calc(100% - 48px));margin:auto}
.mff .mff-lang{display:flex;gap:5px;align-items:center;flex-wrap:wrap;margin-bottom:20px}
.mff .mff-lang a{border:1px solid #b8d4bf;border-radius:8px;padding:7px 15px;text-decoration:none;font-size:14px;font-weight:800;color:#145439;background:white}
.mff .mff-lang a[aria-current=page]{background:#145439;color:white}
.mff .mff-lang a:hover{border-color:#d67a0a}
.mff .mff-story{padding:84px 0;background:#fffdf7}
.mff .mff-story-head{max-width:950px;margin:0 auto 34px;text-align:center}
.mff .mff-story-head p{font-size:19px;line-height:1.75;color:#53695c}
.mff .mff-story-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:21px}
.mff .mff-story-card{border-radius:18px;background:#edf5e9;padding:32px;border:1px solid #dae8d5;min-width:0}
.mff .mff-story-card:nth-child(2){background:#fff5e7;border-color:#f2e3ca}
.mff .mff-story-card:nth-child(3){background:#eef4ef}
.mff .mff-story-card .mff-story-icon{font-size:30px;margin-bottom:18px}
.mff .mff-story-card h3{font-weight:800;font-size:25px;color:#143b2a}
.mff .mff-story-card p{font-size:16px;line-height:1.75;color:#53695c}
.mff .mff-example{background:#eaf3e9;padding:75px 0}
.mff .mff-example-wrap{display:grid;grid-template-columns:1fr 1fr;gap:45px;align-items:center}
.mff .mff-example h2{font-size:clamp(31px,4vw,48px)}
.mff .mff-example p{line-height:1.8;color:#53695c;font-size:18px}
.mff .mff-example-list{display:grid;gap:15px}
.mff .mff-example-list div{background:white;padding:21px 24px;border-left:5px solid #e98611;border-radius:10px;color:#294d39;font-size:17px}
.mff-modal-audio-panel{padding:70px 28px 55px;background:radial-gradient(circle at 50% 15%,#2d7753,#0e3323 70%);min-height:330px;display:flex;flex-direction:column;justify-content:center;gap:28px;text-align:center}
.mff-modal-audio-panel .mff-audio-art{font-size:64px;color:white}
.mff-modal-audio-panel h3{font-size:25px;font-weight:800;color:white}
.mff-modal-audio-panel audio{width:min(700px,100%);margin:0 auto;display:block}
@media(max-width:780px){.mff .mff-story{padding:52px 0}.mff .mff-story-grid,.mff .mff-example-wrap{grid-template-columns:1fr}.mff .mff-example{padding:55px 0}.mff .mff-wide{width:min(100% - 28px,1440px)}.mff .mff-story-card{padding:25px}.mff-modal-audio-panel{min-height:100dvh;justify-content:center}}

.mff .mff-hero{background:radial-gradient(circle at 76% 25%,#e8f0cd 0,transparent 41%),linear-gradient(135deg,#fffdf6,#eaf3e9);padding:75px 0 74px}
.mff .mff-hero-grid{display:grid;grid-template-columns:1.25fr .75fr;gap:35px;align-items:center}
.mff .mff-eyebrow{font-size:12px;letter-spacing:.16em;text-transform:uppercase;font-weight:800;color:#32745a}
.mff h1{font-size:clamp(40px,5.5vw,74px);line-height:1.04;letter-spacing:-.045em;margin:18px 0;color:var(--ink);font-weight:850}
.mff h1 em{font-style:normal;color:#d67a0a}
.mff .mff-lead{font-size:19px;line-height:1.7;max-width:650px;color:#435d50}
.mff .mff-audience{font-size:15px;color:#bd720b;font-weight:800}
.mff .mff-offer{background:#fff;border:1px solid #d7e8d8;border-radius:20px;padding:34px;text-align:center;box-shadow:0 20px 50px #1b492117!important}
.mff .mff-offer-num{font-weight:900;font-size:clamp(45px,5vw,74px);line-height:1;color:#135237}
.mff .mff-offer p{line-height:1.6}
.mff .mff-button{display:inline-flex;align-items:center;justify-content:center;background:var(--orange);color:#fff!important;padding:16px 24px;text-decoration:none!important;border-radius:10px!important;font-weight:800;min-height:54px;border:0;cursor:pointer}
.mff .mff-button:hover{background:#cb6f07;color:#fff!important}
.mff .mff-minor{color:#607365;font-size:13px;line-height:1.6}
.mff .mff-section{padding:75px 0}
.mff .mff-video-section{padding:62px 0;background:#f6f8ef}
.mff .mff-video-grid{display:grid;grid-template-columns:minmax(0,1.35fr) minmax(250px,.65fr);gap:36px;align-items:center}
.mff .mff-video-frame{border:1px solid #dce7dc;border-radius:16px;background:#fff;padding:12px;box-shadow:0 15px 35px #1b492117}
.mff .mff-video-player{display:block;width:100%;aspect-ratio:16/9;background:#143b2a;border-radius:9px;object-fit:contain}
.mff .mff-video-heading{max-width:570px}
.mff .mff-video-note{color:#53695c;font-size:14px;margin:10px 0 0}
.mff .mff-video-cta{margin-top:19px}
.mff .mff-video-play{width:100%;padding:12px 16px;margin-top:10px;background:#145439;color:white;border:0;border-radius:9px;font-weight:750;cursor:pointer}
.mff .mff-video-play:hover{background:#0f3c29}
.mff .mff-video-play[hidden]{display:none!important}
.mff h2{font-size:clamp(28px,4vw,43px);letter-spacing:-.03em;margin:0 0 15px;color:var(--ink);font-weight:800}
.mff .mff-sub{font-size:18px;color:var(--muted);max-width:700px;line-height:1.7}
.mff .mff-tiles{display:grid;grid-template-columns:repeat(3,1fr);gap:18px;margin-top:35px}
.mff .mff-tile{border:1px solid #e1eadf;border-radius:15px;padding:25px;min-height:160px;background:#fff}
.mff .mff-tile b{font-size:19px}.mff .mff-tile p{color:#5c7164;line-height:1.6}
.mff .mff-quote{background:var(--green);color:#fff;padding:76px 0;text-align:center}
.mff .mff-quote h2{max-width:830px;margin:0 auto 22px;color:#fff}.mff .mff-quote p{color:#d6e9d9;font-size:18px;line-height:1.6}
.mff .mff-steps{display:grid;grid-template-columns:repeat(3,1fr);gap:24px;margin:35px 0}
.mff .mff-step{background:#fff;border-radius:15px;padding:27px;border:1px solid #e0e9df}
.mff .mff-step strong{display:block;font-size:20px;margin:12px 0}.mff .mff-step .number{display:inline-grid;place-items:center;width:36px;height:36px;border-radius:50%;background:#dcefe2;font-weight:800}
.mff .mff-step p{color:#53695c}.mff .mff-faq{border-bottom:1px solid #dde6dc;padding:22px 0}
.mff .mff-faq summary{font-size:18px;font-weight:750;cursor:pointer}.mff .mff-faq p{color:var(--muted);line-height:1.6;margin-top:10px}
.mff .mff-final{background:#f0f7ed;padding:66px 0;text-align:center}.mff .mff-final h2{margin-bottom:12px}
@media(max-width:780px){.mff .mff-hero{padding:48px 0}.mff .mff-hero-grid,.mff .mff-video-grid{grid-template-columns:1fr}.mff .mff-offer{padding:24px}.mff .mff-tiles,.mff .mff-steps{grid-template-columns:1fr}.mff .mff-section{padding:52px 0}.mff .mff-video-section{padding:45px 0}.mff h1{font-size:clamp(37px,9vw,46px)}}

.mff .mff-hindi-thumbnail{display:flex;flex-direction:column;align-items:center;justify-content:center;gap:10px;aspect-ratio:16/9;background:linear-gradient(130deg,#164c32,#3b8255);color:white;font-size:22px}
.mff .mff-hindi-thumbnail>span{font-size:44px}.mff .mff-hindi-thumbnail small{font-size:14px;font-weight:600}
/* Responsive, accessible watch-in-popup player */
.mff .mff-video-thumbnail{display:block;position:relative;cursor:pointer;width:100%;padding:0;border:0;background:#143b2a;overflow:hidden;border-radius:11px!important}
.mff .mff-video-thumbnail img{display:block;width:100%;aspect-ratio:16/9;object-fit:cover}
.mff .mff-video-play-icon{position:absolute;top:50%;left:50%;transform:translate(-50%,-50%);width:78px;height:78px;border-radius:50%;background:#e98611;color:#fff;display:grid;place-items:center;font-size:29px;padding-left:5px;box-shadow:0 5px 25px #0006}
.mff .mff-video-thumbnail:hover .mff-video-play-icon{background:#c97008}
.mff-video-modal[hidden]{display:none!important}
.mff-video-modal{position:fixed;inset:0;z-index:2147483600;display:flex;align-items:center;justify-content:center;padding:20px;isolation:isolate}
.mff-video-backdrop{position:absolute;inset:0;background:rgba(4,21,15,.88);z-index:-1}
.mff-video-dialog{position:relative;width:min(1260px,calc(100vw - 40px));max-height:calc(100dvh - 40px);display:flex;flex-direction:column;background:#102e22;border-radius:14px;overflow:hidden;box-shadow:0 25px 80px #0008}
.mff-video-dialog-header{padding:10px 18px;color:#fff;display:flex;align-items:center;justify-content:space-between;font-weight:750;min-height:54px}
.mff-close-video{border:1px solid #ffffff55;border-radius:50%!important;background:#ffffff22;color:#fff;width:38px;height:38px;font-size:19px;cursor:pointer}
.mff-close-video:hover{background:#ffffff40}
.mff-modal-player{display:block;width:100%;height:auto;max-height:calc(100dvh - 95px);aspect-ratio:16/9;object-fit:contain;background:#071b12}
@media(max-width:780px){
 .mff-video-modal{padding:0}
 .mff-video-dialog{width:100vw;max-height:100dvh;height:100dvh;border-radius:0;justify-content:center;background:#081b13}
 .mff-video-dialog-header{position:absolute;top:env(safe-area-inset-top,0px);left:0;right:0;z-index:3;padding:12px 14px;background:linear-gradient(180deg,#061b13ed,#061b1300);min-height:56px}
 .mff-modal-player{height:100dvh;max-height:100dvh;width:100vw;object-fit:contain}
}
</style>
<main class="mff">
@php
  $mffDiscoveryVideo = 'mental-fitness-discovery-en-rehaan-20261116.mp4';
@endphp
<section class="mff-video-section" id="discover-mental-fitness"><div class="mff-wrap mff-video-grid">
  <div class="mff-video-frame">
    <button type="button" class="mff-video-thumbnail" id="mff-watch-video" aria-haspopup="dialog" aria-controls="mff-video-modal" aria-label="{{ $mffHindi ? 'हिन्दी वीडियो परिचय देखें' : 'Watch Discover Mental Fitness introduction' }}">
      <img src="{{ asset($mffHindi ? 'videos/mental-fitness-discovery-v1-poster.jpg' : 'videos/mental-fitness-rehaan-pexels-poster-fill-20261116.jpg') }}" loading="lazy" alt="{{ $mffHindi ? 'मेंटल फिटनेस हिन्दी वीडियो का परिचय' : 'Discover Mental Fitness video introduction thumbnail' }}">
      <span class="mff-video-play-icon" aria-hidden="true">▶</span>
    </button>
    <p class="mff-video-note">{{ $mffHindi ? '▶ हिन्दी वीडियो परिचय देखें — बड़ा प्लेयर खुलेगा। लॉगिन की ज़रूरत नहीं।' : '▶ Watch the free introduction with sound — opens in a larger viewer. No sign-in required.' }}</p>
  </div>
  <div class="mff-video-heading">
    <nav class="mff-lang" aria-label="Introduction language">
      <a href="{{ request()->fullUrlWithQuery(['lang' => 'en']) }}" data-mf-lang-select="en" aria-current="{{ $mffHindi ? 'false' : 'page' }}">English</a>
      <a href="{{ request()->fullUrlWithQuery(['lang' => 'hi']) }}" data-mf-lang-select="hi" aria-current="{{ $mffHindi ? 'page' : 'false' }}">हिन्दी</a>
    </nav>
    <div class="mff-eyebrow">{{ $mffHindi ? 'देखें और सुनें · निःशुल्क परिचय' : 'Watch and listen · Free introduction' }}</div>
    <h2>{{ $mffHindi ? 'मेंटल फिटनेस को जानें' : 'Discover Mental Fitness' }}</h2>
    <p class="mff-sub">{{ $mffHindi ? 'हमारा परिचय: रोज़मर्रा के अभ्यास से अधिक खुशी, शांति, आत्मविश्वास और सार्थक जीवन की दिशा में कदम।' : 'A short introduction to our vision: finding greater happiness, calmness, confidence and fulfillment through daily practice.' }}</p>
    <p class="mff-video-note">{{ $mffHindi ? 'पहले हमारी बात सुनें, फिर पूरे 30 दिनों तक ऑडियो लाइब्रेरी का निःशुल्क अनुभव लें।' : 'Prefer to explore first? Watch the introduction, then enjoy 30 days of our growing library at no cost.' }}</p>
    @auth <a class="mff-button mff-video-cta" href="{{ route('account.library') }}">Explore My Library</a>
    @else <a class="mff-button mff-video-cta" href="{{ route('register') }}?from=start-free{{ $mffHindi ? '&lang=hi' : '' }}" data-mf-trial-cta="video">{{ $mffHindi ? '30 दिन निःशुल्क शुरू करें' : 'Start My Free 30 Days' }}</a> @endauth
    <p class="mff-minor mt-2">{{ $mffHindi ? 'क्रेडिट कार्ड की ज़रूरत नहीं। कोई स्वतः भुगतान नहीं।' : 'No credit card. No automatic renewal.' }}</p>
  </div>
</div></section>
<section class="mff-hero"><div class="mff-wrap mff-hero-grid">
  <div><div class="mff-eyebrow">{{ $mffHindi ? 'मेंटल फिटनेस की विशेष पहल' : 'A special initiative from Mental Fitness' }}</div>
    <h1>{{ $mffHindi ? 'जीवन के बेहतर होने का इंतज़ार मत कीजिए।' : 'Don\'t wait for life to get better.' }}<br><em>{{ $mffHindi ? 'आज से बेहतर जीना शुरू कीजिए।' : 'Start living better today.' }}</em></h1>
    <p class="mff-lead">{{ $mffHindi ? 'खुशी को किसी अगली सफलता या सही समय तक टालने की ज़रूरत नहीं। शांति, आत्मविश्वास और संतोष के छोटे-छोटे अभ्यास आज से ही शुरू करें।' : 'Happiness isn\'t something we must postpone until the next achievement, milestone or perfect moment. Discover everyday practices for more peace, confidence, calmness and fulfillment—starting right now.' }}</p>
    <p class="mff-audience">{{ $mffHindi ? 'विद्यार्थियों, पेशेवरों, उद्यमियों, परिवारों और हर उस व्यक्ति के लिए जो एक बेहतर जीवन चाहता है।' : 'Made for students, professionals, entrepreneurs, families—and everyone seeking a richer life.' }}</p>
  </div>
  <aside class="mff-offer" id="join">
    <div class="mff-eyebrow">{{ $mffHindi ? 'आपके लिए हमारा निमंत्रण' : 'Our invitation to you' }}</div><div class="mff-offer-num">{{ $mffHindi ? '30 दिन' : '30 DAYS' }}</div>
    <h2 style="margin:5px 0;font-size:34px">{{ $mffHindi ? 'बिल्कुल निःशुल्क' : 'COMPLETELY FREE' }}</h2>
    <p>{{ $mffHindi ? 'हिन्दी और अंग्रेज़ी में ऑडियोबुक तथा ऑनलाइन पढ़ने की सुविधा का आनंद लें।' : 'Explore our growing audiobook library in English and Hindi, plus online reading access.' }}</p>
    @auth <a class="mff-button" href="{{ route('account.library') }}">Explore My Library</a>
    @else <a class="mff-button" href="{{ route('register') }}?from=start-free{{ $mffHindi ? '&lang=hi' : '' }}" data-mf-trial-cta="hero">{{ $mffHindi ? '30 दिन निःशुल्क शुरू करें' : 'Start My Free 30 Days' }}</a> @endauth
    <p class="mff-minor mt-3">{{ $mffHindi ? 'कोई भुगतान नहीं। कोई क्रेडिट कार्ड नहीं। स्वतः बिलिंग नहीं।' : 'No payment. No credit card. No automatic billing.' }}<br>{{ $mffHindi ? 'पीडीएफ डाउनलोड शामिल नहीं हैं।' : 'PDF downloads excluded.' }}</p>
  </aside>
</div></section>
<section class="mff-story"><div class="mff-wide">
  <div class="mff-story-head">
    <div class="mff-eyebrow">{{ $mffHindi ? 'मेंटल फिटनेस क्या है?' : 'A healthier relationship with everyday life' }}</div>
    <h2>{{ $mffHindi ? 'मेंटल फिटनेस सिर्फ़ अच्छा महसूस करना नहीं, बेहतर जीने का अभ्यास है।' : 'Mental Fitness is not about feeling happy every moment. It is about learning how to live better.' }}</h2>
    <p>{{ $mffHindi ? 'जैसे हम शरीर को स्वस्थ रखने के लिए रोज़ थोड़ा अभ्यास करते हैं, वैसे ही आत्मविश्वास, शांति, धैर्य और सकारात्मक सोच को भी धीरे-धीरे विकसित किया जा सकता है। हमारा उद्देश्य उपयोगी विचारों और छोटे अभ्यासों को आपके रोज़मर्रा के जीवन का हिस्सा बनाना है।' : 'We look after our physical fitness, yet often leave our thoughts, emotions and inner well-being to chance. Mental Fitness brings practical ideas and simple daily reflections together so that confidence, calmness, resilience and purpose can become habits—not distant wishes.' }}</p>
  </div>
  <div class="mff-story-grid">
    <article class="mff-story-card"><div class="mff-story-icon">🌱</div><h3>{{ $mffHindi ? 'मन का विकास' : 'Grow from within' }}</h3><p>{{ $mffHindi ? 'हमारी सोच और मान्यताएँ जीवन के अनुभव को प्रभावित करती हैं। बेहतर सोच का अभ्यास नई सम्भावनाओं के लिए जगह बनाता है।' : 'The way we speak to ourselves, interpret setbacks and approach tomorrow shapes everyday life. Explore ideas for more encouraging, flexible thinking.' }}</p></article>
    <article class="mff-story-card"><div class="mff-story-icon">☀️</div><h3>{{ $mffHindi ? 'आज में खुशी' : 'Find more joy in today' }}</h3><p>{{ $mffHindi ? 'खुशी को किसी बड़ी सफलता या सही समय तक टालना ज़रूरी नहीं। साधारण क्षणों में भी संतोष और कृतज्ञता विकसित की जा सकती है।' : 'Happiness need not wait for the next promotion, achievement or perfect day. Learn to appreciate small moments while still working toward meaningful goals.' }}</p></article>
    <article class="mff-story-card"><div class="mff-story-icon">🧭</div><h3>{{ $mffHindi ? 'चुनौतियों में संतुलन' : 'Meet challenges with balance' }}</h3><p>{{ $mffHindi ? 'गुस्सा, चिंता, अधीरता और टालमटोल जीवन का हिस्सा हो सकते हैं। इन्हें समझकर अधिक सोच-समझकर प्रतिक्रिया देना सीखा जा सकता है।' : 'Stress, impatience, anger and self-doubt are part of being human. Practice pausing, reflecting and responding with more steadiness.' }}</p></article>
  </div>
</div></section>
<section class="mff-example"><div class="mff-wide mff-example-wrap">
  <div><div class="mff-eyebrow">{{ $mffHindi ? 'जीवन के हर पड़ाव पर' : 'For ordinary days and meaningful change' }}</div>
    <h2>{{ $mffHindi ? 'जब जीवन व्यस्त हो, तब भी अपने मन के लिए समय निकालें।' : 'A few thoughtful minutes can make room for a different perspective.' }}</h2>
    <p>{{ $mffHindi ? 'चाहे आप पढ़ाई कर रहे हों, काम संभाल रहे हों, परिवार की ज़िम्मेदारियों में व्यस्त हों या जीवन में नई दिशा खोज रहे हों — मेंटल फिटनेस के ऑडियो को अपनी दिनचर्या में शामिल कर सकते हैं।' : 'Listen while walking, commuting or unwinding. Choose a topic that feels relevant today, reflect on it, and return to the practice whenever you need. There are no complicated routines to master.' }}</p>
    @guest <a class="mff-button" href="{{ route('register') }}?from=start-free{{ $mffHindi ? '&lang=hi' : '' }}" data-mf-trial-cta="story">{{ $mffHindi ? '30 दिन निःशुल्क शुरू करें' : 'Try the full library free for 30 days' }}</a> @endguest
  </div>
  <div class="mff-example-list">
    <div>✓ {{ $mffHindi ? 'सुबह की शुरुआत अधिक सकारात्मक सोच के साथ' : 'Start the morning with a more positive mindset' }}</div>
    <div>✓ {{ $mffHindi ? 'कठिन बातचीत से पहले थोड़ा ठहरना' : 'Pause before a difficult conversation' }}</div>
    <div>✓ {{ $mffHindi ? 'अपने लक्ष्यों की ओर आत्मविश्वास से बढ़ना' : 'Take the next step toward a goal with confidence' }}</div>
    <div>✓ {{ $mffHindi ? 'रात में पूरे दिन पर शांति से विचार करना' : 'Reflect calmly at the end of a busy day' }}</div>
    <div>✓ {{ $mffHindi ? 'ऑडियो और ऑनलाइन पढ़ने की सुविधा, बिना भुगतान' : 'Explore audio and online reading—without payment' }}</div>
  </div>
</div></section>
<section class="mff-section"><div class="mff-wrap mff-wide">
  <div class="mff-eyebrow">{{ $mffHindi ? 'हर दिन को अधिक सार्थक बनाएं' : 'For a more fulfilling everyday life' }}</div>
  <h2>{{ $mffHindi ? 'आपकी यात्रा जैसी भी हो, मन की सेहत ज़रूरी है।' : 'Whatever your path, your mental well-being matters.' }}</h2>
  <p class="mff-sub">{{ $mffHindi ? 'हम सभी अधिक संतोष और शांति के साथ जीना चाहते हैं। चलते हुए, आराम करते हुए या कुछ शांत पल निकालकर उपयोगी ऑडियो सुनें।' : 'We all want to enjoy life more deeply. Discover thoughtful audio content you can revisit while walking, resting, commuting or taking a quiet moment for yourself.' }}</p>
  <div class="mff-tiles">
    <div class="mff-tile"><b>☀️ Practicing Happiness</b><p>Develop a more positive and meaningful relationship with everyday life.</p></div>
    <div class="mff-tile"><b>🌿 Peace & Calmness</b><p>Approach difficult moments with greater balance and steadiness.</p></div>
    <div class="mff-tile"><b>✨ Confidence & Growth</b><p>Build self-belief and the courage to take meaningful steps.</p></div>
    <div class="mff-tile"><b>💛 Managing Anger</b><p>Understand emotions and practice more constructive responses.</p></div>
    <div class="mff-tile"><b>⏳ Practicing Patience</b><p>Develop resilience and bring more understanding to relationships.</p></div>
    <div class="mff-tile"><b>🚀 Breaking Procrastination</b><p>Move beyond postponing what matters and put intentions into action.</p></div>
  </div>
</div></section>
<section class="mff-quote"><div class="mff-wrap mff-wide">
  <h2>{{ $mffHindi ? 'जीवन अभी है। आइए इसे बेहतर ढंग से जीना, महसूस करना और संवारना सीखें।' : 'Life is happening now. Let\'s make it worth living, enjoying and celebrating.' }}</h2>
  <p>{{ $mffHindi ? 'हमारा उद्देश्य सरल है: हर व्यक्ति तक मन की शांति, आत्मविश्वास और बेहतर जीवन के उपयोगी साधन पहुँचाना।' : 'Our vision is simple: bring Mental Fitness to everyone who wants a happier, calmer, more confident and fulfilling life.' }}</p>
</div></section>
<section class="mff-section" id="how"><div class="mff-wrap mff-wide">
  <div class="mff-eyebrow">{{ $mffHindi ? 'आसान और बिना किसी बाध्यता के' : 'Simple and commitment-free' }}</div><h2>{{ $mffHindi ? 'आपके 30 निःशुल्क दिन कैसे काम करेंगे?' : 'How your free month works' }}</h2>
  <div class="mff-steps">
    <div class="mff-step"><span class="number">1</span><strong>{{ $mffHindi ? 'निःशुल्क खाता बनाएं' : 'Create your free account' }}</strong><p>Register on the Mental Fitness website. No card details are needed.</p></div>
    <div class="mff-step"><span class="number">2</span><strong>{{ $mffHindi ? '30 दिन का पूरा लाभ लें' : 'Enjoy 30 days of access' }}</strong><p>Listen in English or Hindi and explore online reading wherever supported.</p></div>
    <div class="mff-step"><span class="number">3</span><strong>{{ $mffHindi ? 'फिर अपना निर्णय लें' : 'Decide what\'s right for you' }}</strong><p>At any time, purchase a favorite title or subscribe. Otherwise, access simply expires.</p></div>
  </div>
</div></section>
<section class="mff-section" style="padding-top:0"><div class="mff-wrap mff-wide">
  <h2>{{ $mffHindi ? 'अक्सर पूछे जाने वाले सवाल' : 'Frequently asked questions' }}</h2>
  <details class="mff-faq"><summary>Is it really free?</summary><p>Yes. The first 30 days cost nothing, and you do not enter a payment card.</p></details>
  <details class="mff-faq"><summary>Will I be billed when the trial ends?</summary><p>No. There is no automatic payment. You can subscribe or buy a title only if you choose to.</p></details>
  <details class="mff-faq"><summary>Can I use my account in the mobile apps?</summary><p>Yes. With the trial active, sign in using the same account in supported Mental Fitness apps.</p></details>
  <details class="mff-faq"><summary>Are PDFs included?</summary><p>No. The promotion covers eligible audio listening and online reading, not downloadable PDF editions.</p></details>
</div></section>
<section class="mff-final"><div class="mff-wrap mff-wide">
  <h2>{{ $mffHindi ? 'एक नई शुरुआत आज से हो सकती है।' : 'Your next chapter can begin today.' }}</h2>
  <p class="mff-sub" style="margin:0 auto 25px">{{ $mffHindi ? '30 दिनों तक लाइब्रेरी का निःशुल्क आनंद लें — न भुगतान, न क्रेडिट कार्ड, न कोई बाध्यता।' : 'Explore the library for 30 days—no payment, no credit card and no obligation.' }}</p>
  @auth <a class="mff-button" href="{{ route('account.library') }}">Open My Library</a>
  @else <a class="mff-button" href="{{ route('register') }}?from=start-free{{ $mffHindi ? '&lang=hi' : '' }}" data-mf-trial-cta="bottom">{{ $mffHindi ? '30 दिन निःशुल्क अनुभव करें' : 'Explore Your Free Month' }}</a> @endauth
</div></section>
</main>
<div class="mff-video-modal" id="mff-video-modal" role="dialog" aria-modal="true" aria-label="Discover Mental Fitness video" aria-hidden="true" hidden>
  <div class="mff-video-backdrop" data-mff-close></div>
  <div class="mff-video-dialog" role="document">
    <div class="mff-video-dialog-header">
      <span>{{ $mffHindi ? 'मेंटल फिटनेस को जानें' : 'Discover Mental Fitness' }}</span>
      <button type="button" id="mff-close-video" class="mff-close-video" aria-label="Close video">✕</button>
    </div>
    <video id="mff-discovery-video" class="mff-modal-player" controls playsinline preload="none" poster="{{ asset($mffHindi ? 'videos/mental-fitness-discovery-v1-poster.jpg' : 'videos/mental-fitness-rehaan-pexels-poster-fill-20261116.jpg') }}">
      @if($mffHindi)
      <source src="{{ asset('videos/mental-fitness-discovery-hi-in-shardul.mp4') }}" type="video/mp4">
      @else
      <source media="(max-width: 780px)" src="{{ asset('videos/mental-fitness-rehaan-pexels-mobile-20261116.mp4') }}" type="video/mp4">
      <source src="{{ asset('videos/mental-fitness-rehaan-pexels-desktop-fill-20261116.mp4') }}" type="video/mp4">
      @endif
      {{ $mffHindi ? 'आपका ब्राउज़र वीडियो नहीं चला पा रहा है।' : 'Your browser does not support video playback.' }}
    </video>
  </div>
</div>
<script>
(function(){
  document.querySelectorAll('[data-mf-trial-cta]').forEach(function(link) {
    link.addEventListener('click',function(){
      window.mfTrack?.('FreeTrialCtaClick',{properties:{placement:this.dataset.mfTrialCta,campaign:'30_day_free_trial'}});
    });
  });
  const currentLanguage = @json($mffHindi ? 'hi' : 'en');
  // Persist the intended switch across the navigation, then record it on
  // the destination page. A fetch made immediately before navigation can be lost.
  const switchKey='mf_pending_intro_language_switch';
  window.addEventListener('load', function(){
    try {
      const pending=JSON.parse(sessionStorage.getItem(switchKey)||'null');
      if (pending && pending.language===currentLanguage &&
          Date.now()-pending.at < 120000 && typeof window.mfTrack==='function') {
        window.mfTrack('VideoLanguageSelect',{properties:{
          from_language:pending.from_language,
          language:pending.language,
          placement:'free_trial_landing'
        }});
      }
      sessionStorage.removeItem(switchKey);
    } catch(error) { try { sessionStorage.removeItem(switchKey); } catch(_) {} }
  }, {once:true});
  document.querySelectorAll('[data-mf-lang-select]').forEach(function(link){
    link.addEventListener('click',function(){
      const targetLanguage=this.dataset.mfLangSelect;
      if (targetLanguage===currentLanguage) return;
      try { sessionStorage.setItem(switchKey,JSON.stringify({
        from_language:currentLanguage,language:targetLanguage,at:Date.now()
      })); } catch(error) {}
    });
  });
  const modal=document.getElementById('mff-video-modal');
  const player=document.getElementById('mff-discovery-video');
  const openButton=document.getElementById('mff-watch-video');
  const closeButton=document.getElementById('mff-close-video');
  let previousFocus=null;
  let previousOverflow='';
  let started=false;
  const milestones=new Set();
  if(!modal||!player||!openButton||!closeButton)return;
  function openVideo(){
    previousFocus=document.activeElement;
    previousOverflow=document.body.style.overflow;
    modal.hidden=false;
    modal.setAttribute('aria-hidden','false');
    document.body.style.overflow='hidden';
    closeButton.focus();
    window.mfTrack?.('VideoPreviewOpen',{properties:{format:'mental_fitness_intro',placement:'free_trial_landing',language: @json($mffHindi ? 'hi' : 'en')}});
    player.play().catch(()=>{});
  }
  function closeVideo(){
    window.mfTrack?.('VideoPreviewClose',{properties:{format:'mental_fitness_intro',placement:'free_trial_landing',language: @json($mffHindi ? 'hi' : 'en'),seconds_played:Math.round(player.currentTime||0)}});
    player.pause();
    modal.setAttribute('aria-hidden','true');
    modal.hidden=true;
    document.body.style.overflow=previousOverflow;
    if(previousFocus&&typeof previousFocus.focus==='function')previousFocus.focus();
  }
  openButton.addEventListener('click',openVideo);
  closeButton.addEventListener('click',closeVideo);
  modal.querySelector('[data-mff-close]')?.addEventListener('click',closeVideo);
  document.addEventListener('keydown',function(event){
    if(modal.hidden)return;
    if(event.key==='Escape'){event.preventDefault();closeVideo();}
    if(event.key==='Tab'){
      event.preventDefault();
      closeButton.focus();
    }
  });
  player.addEventListener('playing',function(){
    if(!started){
      started=true;
      window.mfTrack?.('VideoPreviewPlay',{properties:{format:'mental_fitness_intro',placement:'free_trial_landing',language: @json($mffHindi ? 'hi' : 'en')}});
    }
  });
  player.addEventListener('timeupdate',function(){
    if(!started||!Number.isFinite(player.duration)||player.duration<=0)return;
    const progress=player.currentTime/player.duration;
    [['VideoPreviewQuarter',.25],['VideoPreviewHalf',.5],['VideoPreviewThreeQuarter',.75],['VideoPreviewComplete',.95]].forEach(function([event,threshold]){
      if(progress>=threshold&&!milestones.has(event)){
        milestones.add(event);
        window.mfTrack?.(event,{properties:{format:'mental_fitness_intro',placement:'free_trial_landing',language: @json($mffHindi ? 'hi' : 'en')}});
      }
    });
  });
})();
</script>
@endsection
