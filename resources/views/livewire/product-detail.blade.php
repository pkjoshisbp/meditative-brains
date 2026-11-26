@php
    $p = $product;
    $isIndia = session('user_currency') === 'INR';
    $pricing = $p->getStudentPriceData(auth()->user());
    $hasDiscount = $pricing['student_applied'] || $p->hasDiscount();
    $hasInrDiscount = $pricing['final_inr'] < $pricing['base_inr'];
    $priceInr = $pricing['base_inr'];
    $salePriceInr = $pricing['final_inr'];
    $formatLabel = match ($p->content_type) {
        'pdf_book' => 'PDF + HTML Ebook',
        'book_with_audio' => 'Ebook + Audiobook',
        default => 'Audio Product',
    };
    $editionCode = preg_match('/^practicing-happiness-(en-in|en-us|hi)-(audio|ebook|bundle)$/', $p->slug, $bookMatch)
        ? $bookMatch[1] : null;
    $bookFormat = $editionCode ? $bookMatch[2] : null;
    $metadataPath = storage_path('app/practicing-happiness-metadata.json');
    $allBookDetails = $editionCode && is_file($metadataPath)
        ? (json_decode(file_get_contents($metadataPath), true) ?: []) : [];
    $bookDetails = $editionCode ? ($allBookDetails[$editionCode] ?? []) : [];
    $chapterListing = $bookFormat === 'ebook'
        ? ($bookDetails['reading_chapters'] ?? [])
        : ($bookDetails['audio_chapters'] ?? []);
    $audioDuration = (int) ($bookDetails['audio_total_seconds'] ?? 0);
@endphp

<style>
.mf-product-intro{padding:6px 0 12px}
.mf-product-heading{font-size:clamp(1.55rem,2.5vw,2.3rem);font-weight:750;line-height:1.2;letter-spacing:-.02em}
.mf-product-type{display:inline-block;background:#e9f4ee;color:#17644f;border-radius:30px;padding:5px 12px;font-size:.79rem;font-weight:700}
.mf-product-main .card{border:1px solid #e3eae7;border-radius:18px;overflow:hidden;box-shadow:0 8px 27px #15362b0e!important}
.mf-product-main .mf-product-image{display:block;width:100%;height:auto;max-height:420px;aspect-ratio:1.35;object-fit:cover}
.mf-product-main .mf-product-buy-card .card-body{padding:26px}
.mf-product-main .mf-product-cart-btn{font-weight:750;border-radius:10px}
.mf-product-secondary{background:#f0f7f3;border:1px solid #dcece2;border-radius:14px;padding:18px 22px}
@media(max-width:767px){.mf-product-main .mf-product-image{aspect-ratio:1.4;max-height:320px}.mf-product-main .mf-product-buy-card .card-body{padding:20px}.mf-product-secondary{padding:16px}}
.mf-purchase-top{position:sticky;top:12px;z-index:8;display:flex;align-items:center;justify-content:space-between;gap:12px;padding:14px;background:#eaf5ee;border:1px solid #c5e4d1;border-radius:12px;box-shadow:0 4px 16px #174c3020}
.mf-purchase-price{display:flex;align-items:baseline;flex-wrap:wrap;gap:6px 11px}
.mf-price-now{font-size:1.9rem;font-weight:800;line-height:1;color:#17623d}
.mf-price-before{color:#838d88;text-decoration:line-through}
.mf-one-time{font-size:.73rem;color:#496658;white-space:nowrap}
.mf-top-add{white-space:nowrap;font-weight:750;padding:10px 17px}
.mf-old-price-block>div:first-child{display:none}
@media(max-width:767px){.mf-purchase-top{top:8px;padding:10px;gap:8px}.mf-price-now{font-size:1.4rem}.mf-top-add{padding:9px 12px}.mf-one-time{font-size:.67rem}}
.mf-floating-checkout{position:fixed;bottom:0;left:0;right:0;z-index:1035;background:#fff;box-shadow:0 -7px 25px #13281d24;border-top:1px solid #d3e7da}
.mf-floating-inner{display:flex;align-items:center;justify-content:flex-end;gap:20px;padding:10px 14px;max-width:1200px}
.mf-floating-product{margin-right:auto;min-width:0;max-width:55%}
.mf-floating-price{display:flex;align-items:baseline;gap:10px;white-space:nowrap}
.mf-floating-price strong{font-size:1.45rem;color:#176b43}
.mf-floating-price del{color:#83908a;font-size:.92rem}
.mf-floating-button{white-space:nowrap;min-width:148px}
.mf-product-main{padding-bottom:10px}
@media(max-width:767px){.mf-floating-inner{gap:10px;padding:9px 12px}.mf-floating-price strong{font-size:1.3rem}.mf-floating-button{min-width:130px}}
</style>
<div class="container py-4" style="max-width: 1200px; padding-bottom:100px!important;">
    @if (session()->has('message'))
        <div class="alert alert-success alert-dismissible fade show d-flex align-items-center gap-3" role="alert">
            <i class="fas fa-check-circle fa-lg"></i>
            <span class="flex-grow-1">{{ session('message') }}</span>
            <a href="{{ route('cart') }}" class="btn btn-sm btn-success">
                <i class="fas fa-shopping-cart me-1"></i>View Cart &rarr;
            </a>
            <button type="button" class="btn-close ms-2" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="mf-product-intro mb-3">
        <div class="small text-muted mb-2"><a href="{{ route('products') }}" class="text-decoration-none">Store</a> <i class="fas fa-chevron-right mx-1" style="font-size:.6rem"></i> {{ $p->category->name ?? 'Digital wellness' }}</div>
        <div class="d-flex flex-wrap gap-2 align-items-center mb-2">
            <span class="mf-product-type">{{ $formatLabel }}</span>
            @if($editionCode)<span class="mf-product-type">{{ $editionCode === 'hi' ? 'Hindi' : ($editionCode === 'en-in' ? 'English (India)' : 'English (US)') }}</span>@endif
            <span class="mf-product-type"><i class="fas fa-lock me-1"></i> {{ $isIndia ? 'Secure Indian checkout' : 'Secure international checkout' }}</span>
        </div>
        <h1 class="mf-product-heading">{{ $p->name }}</h1>
        <p class="text-muted mb-0">Explore the details, listen to a preview where available, and choose the format that suits you.</p>
    </div>
    @php
      $reflectTitle = strtolower($p->name);
      $reflectionKey = str_contains($reflectTitle, 'patience') ? 'patience' : (str_contains($reflectTitle, 'anger') ? 'anger' : (str_contains($reflectTitle, 'procrastinat') || str_contains($reflectTitle, 'discipline') || str_contains($reflectTitle, 'focus') || str_contains($reflectTitle, 'success') || str_contains($reflectTitle, 'motivation') ? 'success' : (str_contains($reflectTitle, 'confidence') || str_contains($reflectTitle, 'doubt') || str_contains($reflectTitle, 'self-worth') || str_contains($reflectTitle, 'failure') || str_contains($reflectTitle, 'courage') ? 'confidence' : (str_contains($reflectTitle, 'calm') || str_contains($reflectTitle, 'peace') ? 'calm' : (str_contains($reflectTitle, 'happiness') ? 'happiness' : null)))));
    @endphp
    @if($reflectionKey && $editionCode !== 'hi')
        @include('partials.reflective-journey', ['reflectionKey' => $reflectionKey, 'reflectionCompact' => true])
    @endif
    <div class="row g-4 align-items-start mf-product-main">
        <div class="col-lg-6 d-flex">
            <div class="card shadow-sm w-100 mf-product-visual-card">
                <div class="position-relative">
                    @if($p->productImageUrl('cover'))
                        <img src="{{ $p->productImageUrl('cover') }}" class="card-img-top mf-product-image" alt="{{ $p->name }}">
                    @else
                        @php
                            $cn = strtolower($p->category->name ?? $p->category ?? '');
                            if (str_contains($cn, 'confidence') || str_contains($cn, 'hypnosis')) {
                                $p_img = 'confidence.jpg';
                            } elseif (str_contains($cn, 'relax') || str_contains($cn, 'bliss') || str_contains($cn, 'sleep')) {
                                $p_img = 'relaxation.jpg';
                            } elseif (str_contains($cn, 'motivat') || str_contains($cn, 'inspir') || str_contains($cn, 'quot')) {
                                $p_img = 'motivation.jpg';
                            } elseif (str_contains($cn, 'happin') || str_contains($cn, 'positive') || str_contains($cn, 'attitude')) {
                                $p_img = 'happiness.jpg';
                            } elseif (str_contains($cn, 'goal') || str_contains($cn, 'achiev') || str_contains($cn, 'time') || str_contains($cn, 'manage')) {
                                $p_img = 'goals.jpg';
                            } elseif (str_contains($cn, 'resilien') || str_contains($cn, 'failure')) {
                                $p_img = 'resilience.jpg';
                            } elseif (str_contains($cn, 'smok') || str_contains($cn, 'quit')) {
                                $p_img = 'quit-smoking.jpg';
                            } elseif (str_contains($cn, 'meditat')) {
                                $p_img = 'meditation.jpg';
                            } else {
                                $p_img = 'wellness.jpg';
                            }
                        @endphp
                        <img src="{{ asset('images/categories/' . $p_img) }}" class="card-img-top mf-product-image" alt="{{ $p->name }}">
                    @endif
                </div>
                <div class="card-body">
                    <div class="mb-2 d-flex flex-wrap gap-2 align-items-center">
                        <span class="text-muted small">{{ $p->category->name ?? 'Product' }}</span>
                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle">{{ $formatLabel }}</span>
                    </div>
                    <h2 class="h5 mb-3">About this product</h2>
                    @if($p->short_description)
                        <p class="lead text-muted">{{ $p->short_description }}</p>
                    @endif

                    @if($p->description)
                        <div class="mb-4">{!! nl2br(e($p->description)) !!}</div>
                    @endif

                    @if($p->linkedAudiobook)
                        <div class="alert alert-info mb-0">
                            <strong>Linked audiobook:</strong> {{ $p->linkedAudiobook->adminSelectionLabel() }}
                        </div>
                    @endif

                    @if($p->relatedAudioProduct)
                        <div class="alert alert-light border mt-3 mb-0 d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
                            <div>
                                <strong>Audio edition available:</strong>
                                <div class="small text-muted">{{ $p->relatedAudioProduct->name }}</div>
                            </div>
                            <a href="{{ route('products.show', $p->relatedAudioProduct->slug) }}" class="btn btn-sm btn-outline-primary">
                                <i class="fas fa-headphones me-1"></i>View Audio
                            </a>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-lg-6 d-flex flex-column">
            <div class="card shadow-sm mb-4 mf-product-buy-card">
                <div class="card-body d-flex flex-column">
                    <div class="mf-purchase-top mb-3">
                      <div class="mf-purchase-price">
                        @if($isIndia)
                          <span class="mf-price-now">&#8377;{{ number_format($salePriceInr, 0) }}</span>
                          @if($salePriceInr < $priceInr)<span class="mf-price-before">&#8377;{{ number_format($priceInr, 0) }}</span>@endif
                        @else
                          <span class="mf-price-now">${{ number_format($pricing['final_usd'], 2) }}</span>
                          @if($pricing['final_usd'] < $pricing['base_usd'])<span class="mf-price-before">${{ number_format($pricing['base_usd'], 2) }}</span>@endif
                        @endif
                        <span class="mf-one-time">One-time purchase</span>
                      </div>
                      <form method="POST" action="{{ route('cart.add') }}" class="m-0">@csrf<input type="hidden" name="product_id" value="{{ $p->id }}"><button type="submit" class="btn btn-success mf-top-add"><i class="fas fa-cart-plus me-1"></i>Add to Cart</button></form>
                    </div>
                    <p class="small text-muted mt-1 mb-1"><i class="fas fa-shield-alt me-1"></i> @if($isIndia) Secure CCAvenue checkout · UPI QR, Visa, Mastercard, RuPay and net banking. @else Secure international checkout via PayPal. @endif</p>
                    @include("partials.payment-methods")
                    <div class="mb-3 mf-old-price-block">
                        @if($isIndia)
                            @if($hasInrDiscount)
                                <div class="h2 text-success mb-0">&#8377;{{ number_format($salePriceInr, 0) }}</div>
                                <div class="text-muted text-decoration-line-through">&#8377;{{ number_format($priceInr, 0) }}</div>
                            @else
                                <div class="h2 mb-0">&#8377;{{ number_format($priceInr, 0) }}</div>
                            @endif
                        @else
                            @if($hasDiscount)
                                <div class="h2 text-success mb-0">${{ number_format($pricing['final_usd'], 2) }}</div>
                                <div class="text-muted text-decoration-line-through">${{ number_format($pricing['base_usd'], 2) }}</div>
                            @else
                                <div class="h2 mb-0">${{ number_format($pricing['final_usd'], 2) }}</div>
                            @endif
                        @endif
                        @if($pricing['student_applied'])
                            <div class="small text-success mt-2">Student pricing applied to this product.</div>
                        @elseif($pricing['student_available'])
                            <div class="small text-info mt-2">
                                <i class="fas fa-user-graduate me-1"></i>Student pricing available after verification.
                            </div>
                        @endif
                    </div>

                    @if($pricing['student_available'] && !$pricing['student_applied'])
                        <div class="alert alert-info py-2 small mb-3">
                            Eligible students can unlock special pricing from
                            @auth
                                <a href="{{ route('account.profile') }}" class="alert-link">their account profile</a>.
                            @else
                                <a href="{{ route('login') }}" class="alert-link">their account after login</a>.
                            @endauth
                        </div>
                    @endif

                    @if(filled($p->purchase_panel_description))
                        <p class="mb-3" style="line-height: 1.6; white-space: pre-line;">{{ trim($p->purchase_panel_description) }}</p>
                    @endif

                    @if($p->hasAudioPreviewSource())
                        <p class="small text-muted mb-3">
                            <i class="fas fa-headphones me-1"></i>Listen to a {{ $p->preview_duration % 60 === 0 ? ($p->preview_duration / 60) . '-minute' : ($p->preview_duration % 60 === 30 ? intdiv($p->preview_duration, 60) . '½-minute' : $p->preview_duration . '-second') }} sample
                        </p>
                    @elseif($p->isPdfOnlyBook())
                        <p class="small text-muted mb-3">
                            <i class="fas fa-file-pdf text-danger"></i> PDF-only book. No audio preview available.
                        </p>
                    @endif

                    @if($editionCode)
                        <div class="border-top pt-3 mt-2 mb-3">
                            <h2 class="h6 fw-bold mb-3">{{ $editionCode === 'hi' ? 'आप क्या सीखेंगे' : "What you'll gain" }}</h2>
                            <ul class="list-unstyled small mb-0" style="line-height:1.6">
                                <li class="d-flex gap-2 mb-2"><i class="fas fa-check-circle text-success mt-1"></i><span>{{ $editionCode === 'hi' ? 'अनुपयोगी विचारों के पैटर्न पहचानिए' : 'Recognise unhelpful thought patterns' }}</span></li>
                                <li class="d-flex gap-2 mb-2"><i class="fas fa-check-circle text-success mt-1"></i><span>{{ $editionCode === 'hi' ? 'भावनात्मक मजबूती और आत्मविश्वास बढ़ाइए' : 'Build emotional resilience and confidence' }}</span></li>
                                <li class="d-flex gap-2 mb-2"><i class="fas fa-check-circle text-success mt-1"></i><span>{{ $editionCode === 'hi' ? 'रोज़मर्रा की उपयोगी आदतों का अभ्यास कीजिए' : 'Practise positive everyday habits' }}</span></li>
                                <li class="d-flex gap-2"><i class="fas fa-check-circle text-success mt-1"></i><span>{{ $editionCode === 'hi' ? 'अपनी गति से सीखिए और मनन कीजिए' : 'Learn and reflect at your own pace' }}</span></li>
                            </ul>
                        </div>
                    @endif

                    @if($p->content_type !== 'pdf_book' && $bookFormat !== 'ebook')
                        <div class="alert alert-light border small mb-3" role="note">
                            <strong><i class="fas fa-headphones me-1"></i> Audiobook access:</strong>
                            Listen using the Mental Fitness app or your customer web panel after purchase. Audio files are not supplied as direct MP3/downloadable files.
                            @if($p->pdf_file_url || $bookFormat === 'bundle')
                                <div class="mt-1"><i class="fas fa-file-pdf me-1"></i> Your purchased PDF ebook is available to download from your account.</div>
                            @endif
                        </div>
                    @endif

                    <div class="d-grid gap-2 mt-auto">
                        @if($p->hasAudioPreviewSource())
                            <button class="btn btn-outline-primary" onclick="playPreview({{ $p->id }})">
                                <i class="fas fa-play"></i> Preview
                            </button>
                        @endif

                    </div>

                    @if($p->pdf_file_url)
                        <div class="small text-muted mt-3">
                            <i class="fas fa-file-pdf text-danger"></i> PDF is available after purchase.
                        </div>
                    @endif
                </div>
            </div>

            @if($p->audio_features)
                <div class="card shadow-sm">
                    <div class="card-body">
                        <h2 class="h6 mb-3">Audio Features</h2>
                        <div class="d-flex flex-wrap gap-2">
                            @foreach($p->audio_features as $feature)
                                <span class="badge bg-secondary">{{ ucfirst(str_replace('_', ' ', $feature)) }}</span>
                            @endforeach
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>

    @if($editionCode)
    <div class="mf-product-secondary mt-4">
        <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
          <div><strong>{{ $bookFormat === 'bundle' ? 'Interested in the full Mental Fitness library?' : 'Explore more ways to learn' }}</strong>
            <div class="small text-muted mt-1">Membership is optional. This product can be purchased separately without subscribing.</div>
          </div>
          <div class="d-flex gap-2 flex-wrap">
            @if($bookFormat !== 'bundle' && $bundleProduct && $bundleProduct->is_active)
              <a class="btn btn-outline-success btn-sm" href="{{ route('products.show', $bundleProduct->slug) }}">View ebook + audio bundle</a>
            @endif
            <a class="btn btn-outline-secondary btn-sm" href="{{ route('subscription') }}">Explore membership</a>
          </div>
        </div>
    </div>
    @endif
    @if($editionCode && $bookDetails)
    <section class="mt-5">
      <div class="row g-4">
        <div class="col-lg-5">
          <div class="card border-0 shadow-sm h-100"><div class="card-body p-4">
            <h2 class="h4 fw-bold mb-3">What you'll explore</h2>
            <p class="text-muted">Practical ideas for noticing habitual thoughts, strengthening emotional resilience and building a daily mental fitness practice.</p>
            @foreach([
                'Recognise automatic mental patterns and reactions',
                'Practice positivity without denying difficult circumstances',
                'Work with conscious and subconscious habits',
                'Use repetition, attention and meditation deliberately',
                'Turn understanding into realistic everyday action',
            ] as $outcome)
              <p class="mb-3"><i class="fas fa-check-circle text-success me-2"></i>{{ $outcome }}</p>
            @endforeach
            <div class="border-top pt-3 mt-3">
              <strong>Format details</strong>
              <p class="text-muted small mb-2">{{ (int) ($bookDetails['reading_section_count'] ?? 0) }} ebook reading sections
                @if($editionCode !== 'en-us' && !empty($bookDetails['word_count']))
                  · Approximately {{ number_format($bookDetails['word_count']) }} words (HTML text)
                @endif
              </p>
              @if($bookFormat !== 'ebook' && $audioDuration)
                <p class="text-muted small mb-2">{{ count($bookDetails['audio_chapters'] ?? []) }} audio sections · {{ intdiv($audioDuration,3600) }} hr {{ intdiv($audioDuration%3600,60) }} min total narration</p>
              @endif
              @if($bookFormat !== 'ebook')
                <div class="alert alert-info small mb-0"><strong>Adapted for listening:</strong> The narration retains the core ideas but uses spoken transitions and audio pacing. It is not an exact word-for-word copy of the ebook.</div>
              @else
                <p class="text-muted small mb-0">The ebook purchase includes the PDF and an HTML reader.</p>
              @endif
            </div>
          </div></div>
        </div>
        <div class="col-lg-7">
          <div class="card border-0 shadow-sm h-100"><div class="card-body p-4">
            <h2 class="h4 fw-bold mb-3">Inside the book</h2>
            @if(count($chapterListing))
              <ol class="list-unstyled mb-0" style="columns:1">
                @foreach($chapterListing as $i => $chapter)
                  <li class="d-flex align-items-baseline gap-2 py-2 border-bottom">
                    <span class="fw-bold text-success" style="min-width:27px">{{ str_pad($i+1,2,'0',STR_PAD_LEFT) }}</span>
                    <span class="flex-grow-1">{{ is_array($chapter) ? $chapter['title'] : $chapter }}</span>
                    @if(is_array($chapter) && isset($chapter['seconds']))
                    <span class="small text-muted text-nowrap">{{ intdiv($chapter['seconds'],60) }}:{{ str_pad($chapter['seconds']%60,2,'0',STR_PAD_LEFT) }}</span>
                    @endif
                  </li>
                @endforeach
              </ol>
            @else
              <p class="text-muted">A detailed chapter listing will be added after edition verification.</p>
            @endif
          </div></div>
        </div>
      </div>
    </section>
    @endif

    @if(($p->relatedAudioProduct || $similarProducts->count() > 0))
        <section class="mt-5 mf-related-products">
            <h2 class="h4 mb-3">Related Products</h2>
            <div class="row g-4">
                @if($p->relatedAudioProduct)
                    <div class="col-md-6 col-lg-4">
                        <div class="card h-100 mf-related-card mf-related-card--audio">
                            <div class="card-body d-flex flex-column">
                                <span class="mf-related-label align-self-start mb-2">Audio Edition</span>
                                <h3 class="h6">{{ $p->relatedAudioProduct->name }}</h3>
                                <p class="small text-muted flex-grow-1">{{ Str::limit($p->relatedAudioProduct->short_description ?: $p->relatedAudioProduct->description, 90) }}</p>
                                <a href="{{ route('products.show', $p->relatedAudioProduct->slug) }}" class="btn mf-related-btn btn-sm align-self-start">View Product</a>
                            </div>
                        </div>
                    </div>
                @endif

                @foreach($similarProducts as $similar)
                    @php
                        $relatedSlug = $similar->slug ?? '';
                        $relatedLanguage = match (true) {
                            str_contains($relatedSlug, '-en-in-'), $relatedSlug === 'practicing-happiness-india-edition' => 'English (India)',
                            str_contains($relatedSlug, '-en-us-') => 'English (US)',
                            str_contains($relatedSlug, '-hi-') => 'Hindi',
                            default => null,
                        };
                        $relatedType = str_contains($relatedSlug, 'bundle') ? 'bundle' : (str_contains($relatedSlug, 'ebook') ? 'ebook' : 'audio');
                        $relatedTypeLabel = match ($relatedType) {
                            'bundle' => 'Complete Bundle',
                            'ebook' => 'Ebook',
                            default => 'Audiobook',
                        };
                        $relatedTitle = $relatedSlug === 'practicing-happiness-india-edition'
                            ? 'Practicing Happiness — English (India) Edition'
                            : $similar->name;
                    @endphp
                    <div class="col-md-6 col-lg-4">
                        <div class="card h-100 mf-related-card mf-related-card--{{ $relatedType }}">
                            <div class="card-body d-flex flex-column">
                                <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                                    <span class="mf-related-label">{{ $relatedTypeLabel }}</span>
                                    @if($relatedLanguage)<span class="mf-related-language">{{ $relatedLanguage }}</span>@endif
                                </div>
                                <h3 class="h6 fw-bold">{{ $relatedTitle }}</h3>
                                <p class="mf-related-description flex-grow-1">{{ Str::limit($similar->short_description ?: $similar->description, 90) }}</p>
                                <a href="{{ route('products.show', $similar->slug) }}" class="btn mf-related-btn btn-sm align-self-start">View Product <i class="fas fa-arrow-right ms-1" aria-hidden="true"></i></a>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    <section class="mt-5 mb-5" aria-label="Product reviews">
      <h2 class="h4 fw-bold">Customer reviews</h2>
      @if($p->total_reviews)
        <p><strong>{{ number_format($p->average_rating, 1) }}/5 ★</strong> from {{ $p->total_reviews }} approved {{ Str::plural('review',$p->total_reviews) }}</p>
      @endif
      @php
        $productReviews = \App\Models\ProductReview::with('user')->where('product_id',$p->id)->where('status','approved')->latest()->limit(8)->get();
      @endphp
      @forelse($productReviews as $review)
        <article class="border rounded p-3 mb-2"><strong>{{ str_repeat('★',$review->rating) }}{{ str_repeat('☆',5-$review->rating) }}</strong>
          @if($review->title)<h3 class="h6">{{ $review->title }}</h3>@endif
          <p class="mb-1">{{ $review->body }}</p><small class="text-muted">{{ $review->reviewer_name ?: $review->user?->name ?: 'Customer' }}</small>
        </article>
      @empty
        <p class="text-muted">No approved reviews yet. Be the first to share genuine feedback.</p>
      @endforelse
      @if(session('review_success'))<div class="alert alert-success">{{ session('review_success') }}</div>@endif
      @auth
        <form method="POST" action="{{ route('products.reviews.store',$p->id) }}" class="border rounded p-3">
          @csrf
          <h3 class="h6">Write a review (subject to approval)</h3>
          <select name="rating" class="form-select mb-2" aria-label="Star rating" required>
          <option value="">Select rating</option>@for($i=5;$i>=1;$i--)<option value="{{ $i }}">{{ $i }} stars</option>@endfor</select>
          <input class="form-control mb-2" name="title" placeholder="Review title (optional)" maxlength="140">
          <textarea class="form-control mb-2" name="body" required minlength="20" maxlength="2500" placeholder="Tell us about your experience"></textarea>
          @if($errors->any())<div class="text-danger">{{ $errors->first() }}</div>@endif
          <button type="submit" class="btn btn-primary">Submit review</button>
        </form>
      @else
        <p><a href="{{ route('login') }}">Sign in</a> to share a review.</p>
      @endauth
    </section>
    <div class="mf-floating-checkout" aria-label="Quick purchase">
      <div class="container mf-floating-inner">
        <div class="mf-floating-product d-none d-md-block">
          <div class="fw-bold text-truncate">{{ $p->name }}</div>
          <div class="small text-muted">One-time purchase</div>
        </div>
        <div class="mf-floating-price">
          @if($isIndia)
            <strong>&#8377;{{ number_format($salePriceInr, 0) }}</strong>
            @if($salePriceInr < $priceInr)<del>&#8377;{{ number_format($priceInr, 0) }}</del>@endif
          @else
            <strong>${{ number_format($pricing['final_usd'], 2) }}</strong>
            @if($pricing['final_usd'] < $pricing['base_usd'])<del>${{ number_format($pricing['base_usd'], 2) }}</del>@endif
          @endif
        </div>
        <form method="POST" action="{{ route('cart.add') }}" class="m-0">@csrf<input type="hidden" name="product_id" value="{{ $p->id }}"><button type="submit" class="btn btn-success fw-bold mf-floating-button"><i class="fas fa-cart-plus me-1"></i>Add to Cart</button></form>
      </div>
    </div>
    @if($p->hasAudioPreviewSource())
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
    @endif

    @if($p->hasAudioPreviewSource())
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
            body: JSON.stringify({ product_id: productId })
        })
        .then(response => response.json())
        .then(data => {
            if (data.preview_url) {
                document.getElementById('audioPlayerContainer').innerHTML = `
                    <audio controls autoplay style="width: 100%;">
                        <source src="${data.preview_url}" type="audio/mpeg">
                        Your browser does not support the audio element.
                    </audio>
                    <p class="mt-2 text-muted">Preview Duration: ${data.duration ?? 'Custom'} seconds</p>
                `;
            } else {
                document.getElementById('audioPlayerContainer').innerHTML = '<p class="text-danger">Preview not available</p>';
            }
        })
        .catch(() => {
            document.getElementById('audioPlayerContainer').innerHTML = '<p class="text-danger">Error loading preview</p>';
        });
    }
    </script>
    @endpush
    @endif
</div>
