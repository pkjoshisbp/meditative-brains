@extends('layouts.app-frontend')

@section('title', 'Subscription Plans — Mental Fitness Store')

@section('content')
@php
 $isIndia = session('user_currency') === 'INR';
 $lowestPlan = $plans->sortBy(fn($item) => $isIndia ? $item['pricing']['final_inr'] : $item['pricing']['final_usd'])->first();
 $heroMembershipPrice = $lowestPlan ? ($isIndia ? '₹' : '$').number_format($isIndia ? $lowestPlan['pricing']['final_inr'] : $lowestPlan['pricing']['final_usd'], $isIndia ? 0 : 2) : null;
@endphp
<style>
.mf-sub-hero{background:#102338;color:#fff;overflow:hidden}
.mf-sub-hero .copy{padding:clamp(35px,5vw,75px) 0}
.mf-sub-hero h1{font-size:clamp(2rem,3.2vw,3.35rem);line-height:1.15;letter-spacing:-.03em}
.mf-sub-hero .intro{max-width:615px;color:#e5eef4;line-height:1.7;font-size:1.09rem}
.mf-sub-hero .visual{min-height:390px;background:url("{{ asset('images/hero/happiness-desktop.webp') }}") center 40%/cover no-repeat;position:relative}
.mf-sub-hero .visual:after{content:"";position:absolute;inset:0;background:linear-gradient(90deg,#102338,rgba(16,35,56,.12) 50%,transparent)}
.mf-sub-hero .kicker{color:#79e3c2;text-transform:uppercase;letter-spacing:.13em;font-weight:700;font-size:.8rem}
.mf-sub-body{background:#f6f8fa}
.mf-sub-body .billing-toggle{display:flex;justify-content:center;width:100%;max-width:790px;margin-inline:auto}
.mf-sub-body .billing-toggle .btn{flex:1 1 50%}
.mf-sub-body .billing-toggle .btn{min-width:130px;padding:.75rem 1.5rem;border-radius:0;font-weight:600}
.mf-sub-body .membership-card{max-width:790px;margin:0 auto;width:100%;border-radius:0;overflow:hidden}
.mf-sub-body .membership-card .card-body{padding:clamp(25px,3vw,45px)!important}
.mf-sub-body .membership-features{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px 25px}
.mf-sub-body .membership-features li{display:flex;align-items:flex-start;margin:0!important;line-height:1.5}
.mf-sub-body .membership-features i{flex-shrink:0;margin-top:5px}
.mf-sub-body .membership-cta{max-width:450px;margin:0 auto;padding:.8rem 1rem;border-radius:0;font-weight:700}
.mf-sub-body .benefit{border-left:3px solid #159c82;padding:5px 18px;height:100%}
.mf-sub-body .benefit h3{font-size:1.09rem;font-weight:700}
.mf-sub-body .benefit p{color:#596570;line-height:1.65;margin:0}
@media(max-width:767px){.mf-sub-hero .visual{min-height:210px}.mf-sub-hero .visual:after{background:linear-gradient(0deg,#102338,transparent 65%)}.mf-sub-hero .copy{padding:35px 0 22px}.mf-sub-body .membership-features{grid-template-columns:1fr}}
</style>
<section class="mf-sub-hero">
 <div class="container"><div class="row align-items-center">
  <div class="col-lg-7"><div class="copy">
   <div class="kicker mb-3">Your practice, your pace</div>
   <h1 class="fw-bold mb-3">One Membership.<br>Your Complete Mental Fitness Library.</h1>
   <p class="intro mb-4">Make positive thinking, relaxation, confidence and emotional well-being part of everyday life. Explore motivational audiobooks, guided practices, positive self-talk and calming music—all through one membership.</p>
   @if($heroMembershipPrice)<p class="fs-4 fw-bold text-white mb-2">Membership from {{ $heroMembershipPrice }}{{ $billingInterval === 'yearly' ? ' per year' : ' for the initial membership period' }}</p>@endif
   <a href="#membership-plans" class="btn btn-success btn-lg px-4" style="border-radius:0">Subscribe Now <i class="fas fa-arrow-down ms-2"></i></a>
  </div></div>
  <div class="col-lg-5 px-lg-0"><div class="visual" role="img" aria-label="Uplifting Mental Fitness lifestyle image"></div></div>
 </div></div>
</section>

<div class="mf-sub-body">
<div class="container pb-5">
    @if(session('message'))
        <div class="alert alert-info alert-dismissible fade show">
            {{ session('message') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show">
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div id="subscription-pricing-content">
    <div id="membership-plans" class="text-center pt-5 mb-4">
        <h2 class="fw-bold mb-2">Choose your membership</h2>
        <p class="text-muted mb-4">Enjoy the freedom to explore the library whenever you need it.</p>
        <div class="btn-group billing-toggle" role="group" aria-label="Choose monthly or yearly membership">
            <a href="{{ route('subscription', ['interval' => 'monthly']) }}" class="btn {{ $billingInterval === 'monthly' ? 'btn-primary' : 'btn-outline-primary' }}">Monthly</a>
            <a href="{{ route('subscription', ['interval' => 'yearly']) }}" class="btn {{ $billingInterval === 'yearly' ? 'btn-primary' : 'btn-outline-primary' }}">Yearly</a>
        </div>
        <p class="small text-muted mt-3 mb-0"><i class="fas fa-user-graduate me-1"></i>Student pricing is available on eligible plans after account verification.</p>
    </div>

    <div class="row g-4 justify-content-center mb-5">
        @forelse($plans as $entry)
            @php
                $plan = $entry['plan'];
                $displayAmount = $isIndia ? $entry['pricing']['final_inr'] : $entry['pricing']['final_usd'];
                $currencySymbol = $isIndia ? '₹' : '$';
                $periodLabel = $billingInterval === 'yearly' ? 'per year' : 'per month';
            @endphp
            <div class="{{ $plans->count() === 1 ? 'col-12' : 'col-md-6' }}">
                <div class="card h-100 shadow-sm membership-card {{ $plan->is_featured ? 'border-primary border-2' : 'border-0' }}">
                    @if($plan->is_featured)
                        <div class="card-header bg-primary text-white text-center py-2 fw-semibold">Most Popular</div>
                    @endif
                    <div class="card-body text-center p-4 d-flex flex-column">
                        <h5 class="text-muted text-uppercase fw-semibold small mb-2">{{ $plan->name }}</h5>
                        @if($plan->description)
                            <p class="small text-muted mb-3">{{ $plan->description }}</p>
                        @endif
                        <div class="display-6 fw-bold mb-1">
                            {{ $currencySymbol }}{{ $isIndia ? number_format($displayAmount, 0) : number_format($displayAmount, 2) }}
                        </div>
                        @if($billingInterval === 'monthly' && (($isIndia && ($entry['pricing']['intro_applied'] ?? false)) || (!$isIndia && ($entry['pricing']['usd_intro_applied'] ?? false))))
                            <p class="text-muted mb-1">Total for the first {{ $isIndia ? ($entry['pricing']['coverage_months'] ?? 2) : ($entry['pricing']['coverage_months_usd'] ?? 2) }} months — not per month</p>
                            @if($isIndia)
                                @php
                                    $regularIntroCost = ($entry['pricing']['renewal_inr'] ?? 290) * ($entry['pricing']['coverage_months'] ?? 2);
                                    $introSavings = $regularIntroCost - $displayAmount;
                                @endphp
                                @if($introSavings > 0)
                                    <p class="small mb-1"><span class="text-muted text-decoration-line-through">Normally ₹{{ number_format($regularIntroCost, 0) }}</span> <span class="text-success fw-semibold ms-1">Save ₹{{ number_format($introSavings, 0) }}</span></p>
                                @endif
                            @endif
                            <p class="small text-muted mb-2">
                                Thereafter {{ $currencySymbol }}{{ $isIndia ? number_format($entry['pricing']['renewal_inr'] ?? 290, 0) : number_format($entry['pricing']['renewal_usd'] ?? 9.99, 2) }}/month
                            </p>
                        @else
                            <p class="text-muted mb-2">{{ $periodLabel }}</p>
                        @endif

                        <ul class="list-unstyled text-start mb-4 flex-grow-1 membership-features">
                            @foreach($plan->features ?? [] as $feature)
                                <li class="mb-2"><i class="fas fa-check text-success me-2"></i>{{ $feature }}</li>
                            @endforeach
                            @if(empty($plan->features))
                                <li class="mb-2"><i class="fas fa-check text-success me-2"></i>Premium access included</li>
                            @endif
                        </ul>

                        @auth
                            <a href="{{ route('subscription.checkout.show', ['plan' => $plan->id, 'interval' => $billingInterval]) }}"
                               class="btn {{ $plan->is_featured ? 'btn-primary' : 'btn-outline-primary' }} w-100 membership-cta">
                                {{ $billingInterval === 'yearly' ? 'Get Yearly' : 'Subscribe Now' }}
                            </a>
                        @else
                            <a href="{{ route('login') }}" class="btn {{ $plan->is_featured ? 'btn-primary' : 'btn-outline-primary' }} w-100 membership-cta">
                                Login to Subscribe
                            </a>
                        @endauth
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12">
                <div class="alert alert-light border text-center mb-0">No active subscription plans are available right now.</div>
            </div>
        @endforelse
    </div>

    </div><!-- /subscription-pricing-content -->

    <section class="py-4 mb-5" aria-labelledby="why-subscribe">
      <div class="text-center mx-auto mb-5" style="max-width:730px">
        <h2 id="why-subscribe" class="fw-bold mb-3">Why become a member?</h2>
        <p class="lead text-muted">Your needs change from day to day. Your mental fitness library should be ready for all of them.</p>
      </div>
      <div class="row g-4">
        <div class="col-md-6 col-lg-3"><div class="benefit"><h3>Explore without limits</h3><p>Enjoy eligible audiobooks, music and audio practices without buying each title separately.</p></div></div>
        <div class="col-md-6 col-lg-3"><div class="benefit"><h3>Find what fits today</h3><p>Confidence, calm, motivation or a positive mindset—choose the audio that suits your moment.</p></div></div>
        <div class="col-md-6 col-lg-3"><div class="benefit"><h3>Create a positive atmosphere</h3><p>Surround yourself with uplifting messages, positive self-talk, relaxation audio and calming music.</p></div></div>
        <div class="col-md-6 col-lg-3"><div class="benefit"><h3>Make practice a habit</h3><p>Revisit what helps you. Like other skills, positive mental habits can strengthen with regular practice over time.</p></div></div>
      </div>
      <p class="small text-muted text-center mt-4 mb-0">Membership includes the subscription library and new eligible content as it becomes available.</p>
    </section>

    <div class="row justify-content-center">
        <div class="col-lg-8">
            <h2 class="h4 text-center mb-4">Frequently Asked Questions</h2>
            <div class="accordion" id="subFaq">
                <div class="accordion-item mb-2 border-0 shadow-sm rounded">
                    <h2 class="accordion-header">
                        <button class="accordion-button collapsed rounded" type="button" data-bs-toggle="collapse" data-bs-target="#sf1">
                            Can I cancel anytime?
                        </button>
                    </h2>
                    <div id="sf1" class="accordion-collapse collapse" data-bs-parent="#subFaq">
                        <div class="accordion-body">Yes. You can cancel your subscription at any time from your account settings. Your access continues until the end of the current billing period.</div>
                    </div>
                </div>
                <div class="accordion-item mb-2 border-0 shadow-sm rounded">
                    <h2 class="accordion-header">
                        <button class="accordion-button collapsed rounded" type="button" data-bs-toggle="collapse" data-bs-target="#sf2">
                            What payment methods are accepted?
                        </button>
                    </h2>
                    <div id="sf2" class="accordion-collapse collapse" data-bs-parent="#subFaq">
                        <div class="accordion-body">
                            @if($isIndia)
                                Indian payments use CCAvenue — UPI, cards, net banking and wallets where supported.
                            @else
                                International payments are processed through PayPal, with supported card options shown at checkout.
                            @endif
                        </div>
                    </div>
                </div>
                <div class="accordion-item border-0 shadow-sm rounded">
                    <h2 class="accordion-header">
                        <button class="accordion-button collapsed rounded" type="button" data-bs-toggle="collapse" data-bs-target="#sf3">
                            Are there refunds for subscriptions?
                        </button>
                    </h2>
                    <div id="sf3" class="accordion-collapse collapse" data-bs-parent="#subFaq">
                        <div class="accordion-body">All subscription payments are non-refundable. Please review our <a href="{{ route('legal.refund') }}">Refund Policy</a> for full details.</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

</div>
</div>

@push('scripts')
<script>
(() => {
    const container = document.getElementById('subscription-pricing-content');
    if (!container) return;

    let controller = null;
    let requestVersion = 0;

    async function updateInterval(url, pushHistory = true) {
        if (controller) controller.abort();
        controller = new AbortController();
        const version = ++requestVersion;
        container.setAttribute('aria-busy', 'true');

        try {
            const response = await fetch(url, {
                signal: controller.signal,
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'text/html' },
                credentials: 'same-origin'
            });
            if (!response.ok) throw new Error('Subscription prices could not be loaded');
            const html = await response.text();
            const doc = new DOMParser().parseFromString(html, 'text/html');
            const fresh = doc.getElementById('subscription-pricing-content');
            if (!fresh) throw new Error('Subscription pricing section missing');
            if (version !== requestVersion) return;
            container.innerHTML = fresh.innerHTML;
            if (pushHistory) history.pushState({ subscriptionInterval: true }, '', url);
        } catch (error) {
            if (error.name === 'AbortError') return;
            if (pushHistory) window.location.assign(url);
            else window.location.reload();
        } finally {
            if (version === requestVersion) container.removeAttribute('aria-busy');
        }
    }

    container.addEventListener('click', event => {
        const link = event.target.closest('.billing-toggle a');
        if (!link || event.defaultPrevented || event.button !== 0 ||
            event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
        const selected = new URL(link.href, window.location.href);
        if (selected.origin !== window.location.origin) return;
        event.preventDefault();
        if (selected.href === window.location.href) return;
        updateInterval(selected.href);
    });

    window.addEventListener('popstate', () => {
        updateInterval(window.location.href, false);
    });
})();
</script>
@endpush

@endsection