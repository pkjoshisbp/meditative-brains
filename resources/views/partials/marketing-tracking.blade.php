@php($metaPixelId = config('marketing.meta_pixel_id'))
@php($ga4Id = config('marketing.ga4_measurement_id'))
<style>
#mf-consent{position:fixed;left:18px;right:18px;bottom:18px;z-index:10000;max-width:760px;margin:auto;background:#102a2e;color:#fff;border-radius:14px;padding:16px 18px;box-shadow:0 12px 40px rgba(0,0,0,.28);display:none}
#mf-consent button{border:0;border-radius:8px;padding:8px 14px;margin-left:8px;font-weight:600}
#mf-consent .mf-accept{background:#34d399;color:#062d25}.mf-reject{background:#e5e7eb;color:#1f2937}
#mf-consent .mf-consent-copy{min-width:0}
#mf-consent .mf-consent-copy strong{font-size:14px}
#mf-consent .mf-consent-detail{font-size:12px;line-height:1.45}
#mf-consent .mf-consent-detail summary{cursor:pointer;color:#c4e3dc;font-size:12px}
#mf-consent .mf-consent-buttons{display:flex;gap:8px;flex-shrink:0}
@media(max-width:767px){
 #mf-consent{left:8px;right:8px;bottom:88px;padding:10px 12px;border-radius:10px;max-width:440px;box-shadow:0 4px 15px rgba(0,0,0,.18)}
 #mf-consent .mf-consent-layout{display:flex;align-items:center;gap:9px}
 #mf-consent .mf-consent-copy{flex:1}
 #mf-consent .mf-consent-copy strong{font-size:12px;line-height:1.2;display:block}
 #mf-consent .mf-consent-detail summary{font-size:11px}
 #mf-consent .mf-consent-buttons{gap:5px}
 #mf-consent button{padding:7px 9px;margin:0;font-size:12px;border-radius:6px}
}
</style>
<div id="mf-consent" role="region" aria-label="Optional analytics choices">
    <div class="mf-consent-layout d-md-flex align-items-center justify-content-between">
        <div class="mf-consent-copy pr-md-3">
            <strong>Optional analytics cookies</strong>
            <details class="mf-consent-detail">
                <summary>Why we ask</summary>
                <span>With your permission, Google Analytics and Meta help us measure campaigns and improve our store. Essential first-party visit attribution remains active.</span>
            </details>
        </div>
        <div class="mf-consent-buttons"><button class="mf-reject" type="button">Reject</button><button class="mf-accept" type="button">Accept</button></div>
    </div>
</div>
<script>
(function () {
    const pixelId = @json($metaPixelId);
    const ga4Id = @json($ga4Id);
    const consentKey = 'mf_marketing_consent';
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || @json(csrf_token());
    const banner = document.getElementById('mf-consent');
    let metaLoaded = false;
    let gaLoaded = false;
    function loadGA4() {
        if (!ga4Id || gaLoaded || !/^G-[A-Z0-9]+$/.test(ga4Id)) return;
        gaLoaded = true;
        window.dataLayer = window.dataLayer || [];
        window.gtag = function(){ dataLayer.push(arguments); };
        gtag('js', new Date());
        gtag('config', ga4Id, {send_page_view: true});
        const script = document.createElement('script');
        script.async = true;
        script.src = 'https://www.googletagmanager.com/gtag/js?id=' + encodeURIComponent(ga4Id);
        document.head.appendChild(script);
    }

    function eventId() {
        return self.crypto?.randomUUID ? crypto.randomUUID() : 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, c => {
            const r = Math.random() * 16 | 0; return (c === 'x' ? r : (r & 3 | 8)).toString(16);
        });
    }

    function loadMeta() {
        if (!pixelId || metaLoaded) return;
        metaLoaded = true;
        !function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};
        if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;
        t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,'script','https://connect.facebook.net/en_US/fbevents.js');
        fbq('init', pixelId);
        fbq('track', 'PageView');
    }

    window.mfTrack = function (name, data = {}) {
        const id = eventId();
        fetch(@json(route('marketing.event')), {
            method:'POST', headers:{'Content-Type':'application/json','X-CSRF-TOKEN':csrf,'Accept':'application/json'},
            credentials:'same-origin', keepalive:true, body:JSON.stringify({event_name:name,event_id:id,value:data.value,currency:data.currency,properties:data.properties || {}})
        }).catch(() => {});
        // Only send explicitly whitelisted, non-identifying storefront interactions to GA4.
        // GA4 collects page views and its own enhanced scroll metric independently.
        const gaEvents = {
            ViewContent: 'view_item', PreviewPlay: 'audio_preview_play',
            PreviewAttempt: 'audio_preview_attempt', SampleRead: 'sample_read',
            WelcomeAudioPlay: 'welcome_audio_play', WelcomeAudioQuarter: 'welcome_audio_25',
            WelcomeAudioHalf: 'welcome_audio_50', WelcomeAudioThreeQuarter: 'welcome_audio_75',
            WelcomeAudioComplete: 'welcome_audio_complete',
            AddToCart: 'add_to_cart', InitiateCheckout: 'begin_checkout',
            BuyIntent: 'buy_intent', EngagedVisit: 'mf_engaged_visit'
        };
        if (gaEvents[name] && localStorage.getItem(consentKey) === 'accepted' && ga4Id) {
            loadGA4();
            if (window.gtag) gtag('event', gaEvents[name], {
                page_path: location.pathname,
                ...(Number.isFinite(Number(data.value)) && data.value != null ? {value:Number(data.value)} : {}),
                ...(typeof data.currency === 'string' && /^[A-Z]{3}$/.test(data.currency) ? {currency:data.currency} : {})
            });
        }
        // Only send generic commerce conversion events. Do not disclose audiobook titles,
        // wellness topics, listening activity or other sensitive behavioural properties to Meta.
        if (['AddToCart', 'InitiateCheckout', 'Purchase'].includes(name) && localStorage.getItem(consentKey) === 'accepted' && pixelId) {
            loadMeta();
            const commerce = {};
            if (data.value != null && Number.isFinite(Number(data.value))) commerce.value = Number(data.value);
            if (typeof data.currency === 'string' && /^[A-Z]{3}$/.test(data.currency)) commerce.currency = data.currency;
            fbq('track', name, commerce, {eventID:id});
        }
    };

    async function choose(status) {
        localStorage.setItem(consentKey, status);
        banner.style.display = 'none';
        if (status === 'accepted') { loadMeta(); loadGA4(); }
        fetch(@json(route('marketing.consent')), {
            method:'POST', headers:{'Content-Type':'application/json','X-CSRF-TOKEN':csrf,'Accept':'application/json'},
            credentials:'same-origin', body:JSON.stringify({status})
        }).catch(() => {});
    }

    banner.querySelector('.mf-accept').addEventListener('click', () => choose('accepted'));
    banner.querySelector('.mf-reject').addEventListener('click', () => choose('rejected'));
    // Do not interrupt first-time visitors with an analytics consent overlay.
    // Optional third-party tracking remains disabled until explicitly accepted.
    // Cookie settings can be reopened from the footer at any time.
    document.addEventListener('click', (event) => {
        if (event.target.closest('[data-mf-cookie-settings]')) {
            event.preventDefault();
            banner.style.display = 'block';
        }
    });
    const choice = localStorage.getItem(consentKey);
    if (choice === 'accepted') { loadMeta(); loadGA4(); }

    // A delayed, non-blocking invitation: no overlays while the visitor is
    // listening or watching, and no repeat prompt on every page in one tab.
    const promptSeenKey = 'mf_analytics_prompt_shown_this_tab';
    const canShowPrompt = !location.pathname.startsWith('/admin')
        && !location.pathname.startsWith('/marketing')
        && !location.pathname.startsWith('/checkout')
        && !location.pathname.startsWith('/login')
        && !location.pathname.startsWith('/register');
    if (canShowPrompt && !choice && !sessionStorage.getItem(promptSeenKey)) {
        const showConsentWhenReady = () => {
            if (localStorage.getItem(consentKey) || sessionStorage.getItem(promptSeenKey)) return;
            const mediaPlaying = Array.from(document.querySelectorAll('audio,video'))
                .some(el => !el.paused && !el.ended);
            const videoModalOpen = document.querySelector('#mff-video-modal:not([hidden])');
            if (document.hidden || mediaPlaying || videoModalOpen) {
                setTimeout(showConsentWhenReady, 5000);
                return;
            }
            banner.style.display = 'block';
            sessionStorage.setItem(promptSeenKey, '1');
        };
        setTimeout(showConsentWhenReady, 15000);
    }

    // Browser diagnostics, first-party only. These events establish whether
    // JavaScript executed and whether the page reached the window load milestone.
    // They do NOT establish human identity or imply a successful ad conversion.
    // Avoid /admin so internal analytics traffic does not pollute campaigns.
    if (!location.pathname.startsWith('/admin') &&
        !location.pathname.startsWith('/marketing')) {
        const pagePath=location.pathname.slice(0,190);
        const pageDiagnostic=(name) => window.mfTrack?.(name,{
            properties:{content_name:pagePath}
        });
        // BrowserReady is already emitted in <head> before other resources load.
        // DOM ready is a separate milestone from full window load; a delayed
        // third-party widget or media resource must not look like an unreadable page.
        let domReadyReported=false, loadReported=false;
        const reportDomReady=()=>{
            if (domReadyReported) return;
            domReadyReported=true;
            pageDiagnostic('PageDomReady');
        };
        if (document.readyState==='loading') document.addEventListener('DOMContentLoaded',reportDomReady,{once:true});
        else reportDomReady();
        const reportLoaded=()=>{
            reportDomReady();
            if (loadReported) return;
            loadReported=true;
            pageDiagnostic('PageLoadComplete');
        };
        if (document.readyState==='complete') reportLoaded();
        else window.addEventListener('load',reportLoaded,{once:true});
        window.addEventListener('pageshow',()=>{
            if (document.readyState==='complete') reportLoaded();
        },{once:true});
        setTimeout(()=>{
            if (!loadReported && document.visibilityState==='visible') pageDiagnostic('PageLoadDelayed8s');
        },8000);

        // A fifth second of visible page time gives a useful intermediate signal
        // for visits that exit before our active-time flush. Hidden tabs do not count.
        let visibleMs=0, lastVisibleCheck=performance.now(), fiveSecondReported=false;
        const visibleTimer=window.setInterval(()=>{
            const now=performance.now();
            const elapsed=Math.min(1500,Math.max(0,now-lastVisibleCheck));
            lastVisibleCheck=now;
            if (document.visibilityState==='visible') visibleMs+=elapsed;
            if (!fiveSecondReported && visibleMs>=5000) {
                fiveSecondReported=true;
                pageDiagnostic('PageVisible5s');
                clearInterval(visibleTimer);
            }
        },1000);
        document.addEventListener('visibilitychange',()=>{
            lastVisibleCheck=performance.now();
        });
        window.addEventListener('pagehide',()=>clearInterval(visibleTimer),{once:true});
    }

    // Active seconds for future visits only; no IP, fingerprint or tracking cookies added.
    // Idle tabs and hidden/background pages do not accumulate time.
    (function trackVisibleTime() {
        if (location.pathname.startsWith('/admin') || location.pathname.startsWith('/marketing')) return;
        let unflushed = 0, lastTick = performance.now(), lastInteraction = performance.now();
        let lastFlush = performance.now();
        const idleMs = 120000;
        const activeAudio = () => Array.from(document.querySelectorAll('audio,video')).some(el => !el.paused && !el.ended);
        ['pointerdown','keydown','scroll','touchstart'].forEach(type =>
            document.addEventListener(type, () => { lastInteraction = performance.now(); }, {passive:true})
        );
        function flush() {
            const seconds = Math.floor(unflushed);
            if (seconds < 1) return;
            unflushed -= seconds;
            lastFlush = performance.now();
            // This is a first-party engagement metric, not sent to GA4 or Meta.
            window.mfTrack?.('ActiveTime', {value:Math.min(20,seconds)});
        }
        function tick() {
            const now = performance.now();
            const elapsed = Math.min(2,Math.max(0,(now-lastTick)/1000));
            const visible = document.visibilityState === 'visible';
            const active = now-lastInteraction < idleMs || activeAudio();
            if (visible && active) unflushed += elapsed;
            lastTick = now;
            if (unflushed >= 15) flush();
        }
        const timer = window.setInterval(tick,1000);
        document.addEventListener('visibilitychange', () => { tick(); if (document.hidden) flush(); lastTick=performance.now(); });
        window.addEventListener('pagehide', () => {tick(); flush(); clearInterval(timer);});
    })();

    const path = location.pathname;
    if (path === '/practicing-happiness' || /^\/products\/.+/.test(path) || /^\/mind-audio\/.+/.test(path)) {
        mfTrack('ViewContent', {properties:{content_name:document.title,content_type:'product'}});
    }
    // One milestone per page; events stay first-party and are never sent to Meta.
    let engaged = false, scrolled = false, maxDepth = 0;
    const meaningful = () => {
        if (engaged || document.visibilityState !== 'visible') return;
        engaged = true;
        mfTrack('EngagedVisit', {properties:{content_name: path.slice(0,190)}});
    };
    setTimeout(meaningful, 15000);
    ['click','keydown'].forEach(evt => document.addEventListener(evt, meaningful, {once:true, passive:true}));
    const scrollCheck = () => {
        const available = document.documentElement.scrollHeight - innerHeight;
        if (available <= 0) return;
        maxDepth = Math.max(maxDepth, Math.min(100, Math.round(scrollY / available * 100)));
        if (!scrolled && maxDepth >= 50) {
            scrolled = true;
            mfTrack('ScrollDepth', {properties:{content_name: path.slice(0,190)}});
        }
    };
    document.addEventListener('scroll', scrollCheck, {passive:true});
    // Page exits use sendBeacon with CSRF/header constraints; use keepalive fetch instead.
    window.addEventListener('pagehide', () => {
        if (!engaged && !scrolled) return;
        mfTrack('PageExit', {properties:{content_name: path.slice(0,190)}});
    });
    if (/checkout|payment/i.test(path)) mfTrack('InitiateCheckout');
    // AddToCart is recorded after a successful server-side cart addition.
    // Do not fire on form submit (which also includes cart/remove and cart/clear).
})();
</script>
